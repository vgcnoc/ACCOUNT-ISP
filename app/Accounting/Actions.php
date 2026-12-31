<?php
declare(strict_types=1);

namespace App\Accounting;

use Illuminate\Support\Facades\Hash;

final class Actions
{
    public static function userFields(array $data): array
    {
        $name = field($data, 'name', 80);
        $username = field($data, 'username', 50);
        $password = field($data, 'password', 72);
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/D', $username)) throw new InputError('Gunakan 3–50 huruf, angka, titik, garis bawah, atau tanda hubung untuk nama pengguna.');
        if (strlen($password) < 10 || strlen($password) > 72) throw new InputError('Kata sandi harus terdiri dari 10–72 byte.');
        return [$name, strtolower($username), Hash::make($password)];
    }

    public static function invoiceItems(array $data, array $recurring = []): array
    {
        $descriptions = $data['item_description'] ?? [];
        if (!is_array($descriptions) || !array_is_list($descriptions) || count($descriptions) > max(30, count($recurring))) {
            throw new InputError('Periksa jumlah baris tagihan.');
        }
        if ($recurring && count($descriptions) !== count($recurring)) throw new InputError('Jumlah baris langganan tidak boleh berubah.');
        $items = [];
        foreach ($descriptions as $i => $description) {
            if (!$recurring && ($description === null || $description === '') && empty($data['price'][$i])) continue;
            $items[] = [
                'description' => field(['line' => $description], 'line'),
                'quantity' => whole($data['quantity'][$i] ?? '', 1, 999),
                'price' => whole($data['price'][$i] ?? '', 1, 999999999),
                'rate' => taxRate($data['rate'][$i] ?? '0'),
                'subscription' => $recurring[$i]['subscription_id'] ?? null,
            ];
        }
        return $items;
    }

    public function perform(Ledger $ledger, string $action, array $data): array
    {
        return $ledger->atomic(function () use ($ledger, $action, $data): array {
            switch ($action) {
                case 'manage_record':
                    return (new RecordManager($ledger))->apply($data);

                case 'opening_document':
                    $kind = field($data, 'kind', 16);
                    $issued = $ledger->postDate($data['date'] ?? '');
                    $due = day($data['due_date'] ?? '');
                    $reference = field($data, 'reference', 100);
                    $amount = whole($data['amount'] ?? '');
                    if ($kind === 'receivable') {
                        $customer = whole($data['customer'] ?? '');
                        $item = ['description' => 'Saldo awal piutang · '.$reference, 'quantity' => 1, 'price' => $amount, 'rate' => 0];
                        if ($ledger->one("SELECT id FROM invoices WHERE number LIKE 'SAP-%' AND customer_id=? AND notes=? AND void_date IS NULL", [$customer, $reference])) {
                            throw new InputError('Referensi piutang ini sudah dicatat untuk pelanggan tersebut.');
                        }
                        $id = $ledger->invoice($customer, $issued, $due, [$item], $reference, opening: true);
                        return ['invoice', 'Saldo awal piutang dicatat.', $id];
                    }
                    if ($kind !== 'payable') throw new InputError('Pilih jenis saldo awal.');
                    $vendor = field($data, 'vendor');
                    $description = 'Saldo awal utang · '.$reference;
                    if ($ledger->one("SELECT id FROM expenses WHERE number LIKE 'SAU-%' AND vendor=? AND description=? AND void_date IS NULL", [$vendor, $description])) {
                        throw new InputError('Referensi utang ini sudah dicatat untuk pemasok tersebut.');
                    }
                    $id = $ledger->expense($issued, $due, $vendor, $description, $amount, $ledger->system('opening_equity'), null, true);
                    return ['expense', 'Saldo awal utang dicatat.', $id];

                case 'classify_flow':
                    $id = whole($data['id'] ?? '');
                    (new CashFlow($ledger))->classify($id, field($data, 'category', 16));
                    return ['journal', 'Klasifikasi arus kas disimpan.', $id];

                case 'save_notes':
                    $from = day($data['from'] ?? '');
                    $to = $ledger->postDate($data['to'] ?? '');
                    if ($from > $to) throw new InputError('Periode catatan tidak valid.');
                    $ledger->set('notes.'.$from.'.'.$to, field($data, 'notes', 12000, false));
                    $ledger->audit('Catatan laporan', 'Catatan diperbarui untuk '.$from.' – '.$to);
                    return ['reports', 'Catatan laporan disimpan.'];

                case 'close_month':
                    (new PeriodReview($ledger))->close(billingMonth($data['month'] ?? ''));
                    return ['review', 'Periode berhasil dikunci.'];

                case 'register_asset':
                    return ['asset', 'Aset dan jurnal perolehannya tersimpan.', (new FixedAssets($ledger))->register($data)];

                case 'update_asset_profile':
                    $id = whole($data['id'] ?? '');
                    (new FixedAssets($ledger))->updateProfile($id, $data);
                    return ['asset', 'Identitas aset disimpan.', $id];

                case 'post_depreciation':
                    $entries = (new FixedAssets($ledger))->runDepreciation(billingMonth($data['month'] ?? ''), true);
                    return ['depreciation', $entries ? count($entries).' jurnal penyusutan diposting.' : 'Tidak ada penyusutan yang perlu diposting untuk periode ini.'];

                case 'dispose_asset':
                    $id = whole($data['id'] ?? '');
                    (new FixedAssets($ledger))->dispose($id, $data);
                    return ['asset', 'Pelepasan dan jurnal terkait sudah diposting.', $id];

                case 'reverse_depreciation':
                case 'reverse_disposal':
                case 'cancel_asset':
                    $id = whole($data['id'] ?? '');
                    $assets = new FixedAssets($ledger);
                    $reason = field($data, 'reason');
                    match ($action) {
                        'reverse_depreciation' => $assets->reverseDepreciation($id, $reason),
                        'reverse_disposal' => $assets->reverseDisposal($id, $reason),
                        'cancel_asset' => $assets->cancel($id, day($data['date'] ?? ''), $reason),
                    };
                    return ['asset', 'Koreksi aset dicatat dengan jurnal pembalik.', $id];

                case 'cash_transfer':
                    return ['cash_transfer_detail', 'Transfer kas dan jurnal tersimpan.', (new CashBook($ledger))->transfer($data)];

                case 'reverse_cash_transfer':
                    $id = whole($data['id'] ?? '');
                    (new CashBook($ledger))->reverseTransfer($id, day($data['date'] ?? ''), field($data, 'reason'));
                    return ['cash_transfer_detail', 'Jurnal pembalik transfer diposting.', $id];

                case 'reconcile_cash':
                    return ['reconciliation', 'Rekonsiliasi kas atau bank tersimpan.', (new CashBook($ledger))->reconcile($data)];

                case 'reopen_reconciliation':
                    $id = whole($data['id'] ?? '');
                    (new CashBook($ledger))->reopen($id, field($data, 'reason'));
                    return ['reconciliation', 'Rekonsiliasi dibuka kembali dan pencocokan dapat diulang.', $id];

                case 'save_customer':
                    $id = whole($data['id'] ?? 0, 0);
                    $email = field($data, 'email', 160, false);
                    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InputError('Alamat email tidak valid.');
                    $values = [field($data, 'name'), $email, field($data, 'phone', 40, false), field($data, 'address', 500, false), field($data, 'area', 100, false)];
                    $active = isset($data['active']) ? 1 : 0;
                    if ($id) {
                        $ledger->requireRow('SELECT id FROM customers WHERE id=?', [$id]);
                        if (!$active && $ledger->one('SELECT id FROM subscriptions WHERE customer_id=? AND (end_date IS NULL OR end_date>=?)', [$id, bookDate()])) {
                            throw new InputError('Akhiri langganan yang masih berjalan sebelum mengarsipkan pelanggan.');
                        }
                        $ledger->run('UPDATE customers SET name=?,email=?,phone=?,address=?,area=?,active=? WHERE id=?', [...$values, $active, $id]);
                    } else {
                        $id = $ledger->insert('INSERT INTO customers(name,email,phone,address,area,active,code) VALUES (?,?,?,?,?,?,?)', [...$values, $active, $ledger->next('PLG')]);
                    }
                    $ledger->audit('Pelanggan', $values[0]);
                    return ['customer', 'Data pelanggan disimpan.', $id];

                case 'save_plan':
                    $id = whole($data['id'] ?? 0, 0);
                    $values = [field($data, 'name'), field($data, 'speed', 40, false), whole($data['price'] ?? '', 1, 999999999), taxRate($data['tax'] ?? '0'), isset($data['active']) ? 1 : 0];
                    if ($id) {
                        $ledger->requireRow('SELECT id FROM plans WHERE id=?', [$id]);
                        $ledger->run('UPDATE plans SET name=?,speed=?,price=?,tax=?,active=? WHERE id=?', [...$values, $id]);
                    } else {
                        $ledger->insert('INSERT INTO plans(name,speed,price,tax,active) VALUES (?,?,?,?,?)', $values);
                    }
                    $ledger->audit('Paket layanan', $values[0]);
                    return ['plans', 'Paket layanan disimpan.'];

                case 'add_subscription':
                    $customer = whole($data['customer'] ?? '');
                    $ledger->requireRow('SELECT id FROM customers WHERE id=? AND active=1', [$customer]);
                    $plan = $ledger->requireRow('SELECT * FROM plans WHERE id=? AND active=1', [whole($data['plan'] ?? '')]);
                    $location = field($data, 'location', 150, false);
                    $start = day($data['start_date'] ?? '');
                    $ledger->insert('INSERT INTO subscriptions(customer_id,plan_id,location,price,tax,start_date) VALUES (?,?,?,?,?,?)',
                        [$customer, $plan['id'], $location, $plan['price'], $plan['tax'], $start]);
                    $ledger->audit('Langganan', 'Langganan ditambahkan untuk pelanggan #' . $customer);
                    return ['customer', 'Langganan dibuat.', $customer];

                case 'end_subscription':
                    $subscription = $ledger->requireRow('SELECT * FROM subscriptions WHERE id=?', [whole($data['id'] ?? '')]);
                    $end = day($data['end_date'] ?? '');
                    if ($end < $subscription['start_date']) throw new InputError('Tanggal berakhir mendahului tanggal mulai.');
                    $ledger->run('UPDATE subscriptions SET end_date=? WHERE id=?', [$end, $subscription['id']]);
                    $ledger->audit('Langganan', 'Tanggal berakhir diubah untuk langganan #' . $subscription['id']);
                    return ['customer', 'Tanggal berakhir disimpan.', $subscription['customer_id']];

                case 'new_invoice':
                    $customer = whole($data['customer'] ?? '');
                    $ledger->requireRow('SELECT id FROM customers WHERE id=? AND active=1', [$customer]);
                    $items = self::invoiceItems($data);
                    $id = $ledger->invoice($customer, day($data['date'] ?? ''), day($data['due_date'] ?? ''), $items, field($data, 'notes', 1500, false));
                    return ['invoice', 'Tagihan diterbitkan dan jurnal diposting.', $id];

                case 'recurring':
                    $date = $ledger->postDate(day($data['date'] ?? ''));
                    $ids = $ledger->recurring(billingMonth($data['month'] ?? ''), $date, day($data['due_date'] ?? ''));
                    return ['invoices', $ids ? count($ids) . ' tagihan bulanan diterbitkan.' : 'Semua langganan yang memenuhi syarat sudah ditagih untuk periode ini.'];

                case 'receive':
                case 'settle':
                    $id = whole($data['id'] ?? '');
                    $arguments = [$id, $ledger->postDate(day($data['date'] ?? '')), whole($data['amount'] ?? ''), $ledger->cash($data['cash'] ?? ''), field($data, 'reference', 120, false)];
                    if ($action === 'receive') $ledger->receive(...$arguments);
                    else $ledger->settle(...$arguments);
                    return [$action === 'receive' ? 'invoice' : 'expense', 'Pembayaran dicatat dan jurnal diposting.', $id];

                case 'new_expense':
                    $date = $ledger->postDate(day($data['date'] ?? ''));
                    $deferred = ($data['method'] ?? '') === 'payable';
                    $id = $ledger->expense($date, $deferred ? day($data['due_date'] ?? '') : null, field($data, 'vendor'), field($data, 'description'),
                        whole($data['amount'] ?? ''), whole($data['account'] ?? ''), $deferred ? null : $ledger->cash($data['cash'] ?? ''));
                    return ['expense', 'Pengeluaran dicatat dan jurnal diposting.', $id];

                case 'void':
                    $source = field($data, 'source', 30);
                    $id = whole($data['id'] ?? '');
                    $return = match ($source) {
                        'invoice', 'expense' => [$source, $id],
                        'payment' => ['invoice', $ledger->requireRow('SELECT invoice_id FROM payments WHERE id=?', [$id])['invoice_id']],
                        'expense_payment' => ['expense', $ledger->requireRow('SELECT expense_id FROM expense_payments WHERE id=?', [$id])['expense_id']],
                        default => throw new InputError('Jenis transaksi tidak valid.'),
                    };
                    $ledger->voidDocument($source, $id, $ledger->postDate(day($data['date'] ?? '')), field($data, 'reason', 180));
                    return [$return[0], 'Transaksi dibalik melalui jurnal pembalik.', $return[1]];

                case 'manual_journal':
                    $accounts = $data['account'] ?? [];
                    if (!is_array($accounts) || count($accounts) > 40) throw new InputError('Gunakan maksimal 40 baris jurnal.');
                    $lines = [];
                    foreach ($accounts as $i => $account) {
                        $debit = whole(($data['debit'][$i] ?? '') ?: 0, 0);
                        $credit = whole(($data['credit'][$i] ?? '') ?: 0, 0);
                        if (($account === null || $account === '') && !$debit && !$credit) continue;
                        $row = $ledger->requireRow("SELECT id FROM accounts WHERE id=? AND COALESCE(system_key,'') NOT IN ('receivable','payable')", [whole($account)]);
                        if (($debit > 0) === ($credit > 0)) throw new InputError('Setiap baris memerlukan nominal pada debit atau kredit saja.');
                        $lines[] = [(int) $row['id'], $debit, $credit];
                    }
                    $id = $ledger->journal(day($data['date'] ?? ''), field($data, 'description'), 'manual', null, $lines);
                    $category = field($data, 'category', 16, false);
                    if ($category !== '') (new CashFlow($ledger))->classify($id, $category);
                    return ['journal', 'Jurnal umum diposting.', $id];

                case 'reverse_journal':
                    $id = whole($data['id'] ?? '');
                    $journal = $ledger->requireRow("SELECT * FROM journals WHERE id=? AND source='manual'", [$id]);
                    $reversal = $ledger->reverse($journal, day($data['date'] ?? ''), field($data, 'reason', 180));
                    return ['journal', 'Jurnal pembalik diposting.', $reversal];

                case 'add_account':
                    $type = field($data, 'type', 20);
                    $code = field($data, 'code', 12);
                    if (!isset(accountTypes()[$type]) || !preg_match('/^\d{3,12}$/D', $code)) throw new InputError('Masukkan jenis akun dan kode numerik yang valid.');
                    $name = field($data, 'name');
                    $ledger->insert('INSERT INTO accounts(code,name,type,cash) VALUES (?,?,?,?)', [$code, $name, $type, $type === 'asset' && isset($data['cash']) ? 1 : 0]);
                    $ledger->audit('Bagan akun', $code . ' · ' . $name);
                    return ['accounts', 'Akun baru ditambahkan.'];

                case 'save_company':
                    $email = field($data, 'email', 160, false);
                    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InputError('Alamat email tidak valid.');
                    foreach (['company' => field($data, 'company'), 'email' => $email, 'phone' => field($data, 'phone', 35, false),
                        'address' => field($data, 'address', 400, false), 'payment_info' => field($data, 'payment_info', 600, false),
                        'terms' => (string) whole($data['terms'] ?? '', 0, 120)] as $key => $value) {
                        $ledger->set($key, $value);
                    }
                    $ledger->audit('Pengaturan', 'Profil perusahaan diperbarui');
                    return ['settings', 'Profil perusahaan disimpan.'];

                case 'lock_period':
                    $date = field($data, 'locked', 10, false);
                    if ($date !== '' && day($date) > bookDate()) throw new InputError('Tanggal kunci tidak boleh di masa depan.');
                    $ledger->set('locked_through', $date);
                    $ledger->audit('Pengaturan', $date === '' ? 'Kunci periode dilepas' : 'Periode dikunci sampai ' . $date);
                    return ['settings', 'Pengaturan periode disimpan.'];

                case 'add_user':
                    $role = field($data, 'role', 20);
                    if (!in_array($role, ['accountant', 'viewer'], true)) throw new InputError('Peran tidak valid.');
                    [$name, $username, $hash] = self::userFields($data);
                    $ledger->insert('INSERT INTO users(name,username,password,role) VALUES (?,?,?,?)', [$name, $username, $hash, $role]);
                    $ledger->audit('Pengguna', 'Akun ' . $username . ' dibuat');
                    return ['settings', 'Pengguna baru ditambahkan.'];

                case 'toggle_user':
                    $row = $ledger->requireRow("SELECT * FROM users WHERE id=? AND role<>'owner'", [whole($data['id'] ?? '')]);
                    $ledger->run('UPDATE users SET active=? WHERE id=?', [$row['active'] ? 0 : 1, $row['id']]);
                    $ledger->audit('Pengguna', 'Status akun ' . $row['username'] . ' diubah');
                    return ['settings', 'Status pengguna diperbarui.'];

                case 'change_password':
                    $user = $ledger->requireRow('SELECT * FROM users WHERE id=? AND active=1', [$ledger->user]);
                    $current = field($data, 'current_password', 72);
                    $new = field($data, 'password', 72);
                    if (!Hash::check($current, $user['password'])) throw new InputError('Kata sandi saat ini salah.');
                    if (strlen($new) < 10 || strlen($new) > 72) throw new InputError('Kata sandi baru harus terdiri dari 10–72 byte.');
                    $ledger->run('UPDATE users SET password=? WHERE id=?', [Hash::make($new), $user['id']]);
                    $ledger->audit('Pengguna', 'Kata sandi diperbarui');
                    return ['settings', 'Kata sandi diperbarui.'];
            }
            throw new InputError('Tindakan tidak dikenal.');
        });
    }
}
