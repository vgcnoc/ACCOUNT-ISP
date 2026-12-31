<?php
declare(strict_types=1);

namespace App\Accounting;

final class RecordManager
{
    private const TYPES = [
        'customer' => ['customers', 'pelanggan', 'customers'],
        'plan' => ['plans', 'paket layanan', 'plans'],
        'subscription' => ['subscriptions', 'langganan', 'customer'],
        'account' => ['accounts', 'akun', 'accounts'],
        'user' => ['users', 'pengguna', 'settings'],
        'asset' => ['fixed_assets', 'aset tetap', 'asset'],
        'invoice' => ['invoices', 'tagihan', 'invoice'],
        'expense' => ['expenses', 'pengeluaran', 'expense'],
        'payment' => ['payments', 'penerimaan', 'invoice'],
        'expense_payment' => ['expense_payments', 'pembayaran utang', 'expense'],
        'manual' => ['journals', 'jurnal umum', 'journal'],
        'cash_transfer' => ['cash_transfers', 'transfer', 'cash_transfer_detail'],
        'reconciliation' => ['cash_reconciliations', 'rekonsiliasi', 'reconciliation'],
    ];

    public function __construct(private readonly Ledger $ledger) {}

    public function inspect(string $kind, int $id, string $mode): array
    {
        if (!isset(self::TYPES[$kind]) || !in_array($mode, ['edit', 'delete'], true)) throw new InputError('Tindakan tidak tersedia.');
        [$table, $label, $back] = self::TYPES[$kind];
        $delete = $mode === 'delete';
        $fields = $kind === 'user' ? 'id,name,username,role,active' : '*';
        $row = $this->ledger->requireRow("SELECT $fields FROM $table WHERE id=?", [$id]);
        $backId = match ($kind) {
            'customer','plan','account','user' => 0,
            'subscription' => $row['customer_id'],
            'payment' => $row['invoice_id'],
            'expense_payment' => $row['expense_id'],
            default => $id,
        };
        $reference = $row['number'] ?? $row['name'] ?? $row['reference'] ?? '';
        if ($kind === 'subscription') {
            $reference = $this->ledger->scalar("SELECT c.name || ' · ' || p.name FROM plans p JOIN customers c ON c.id=? WHERE p.id=?", [$backId, $row['plan_id']]);
        }
        if ($kind === 'account') $reference = $row['code'].' · '.$row['name'];
        if (in_array($kind, ['payment','expense_payment'], true)) {
            $parent = $kind === 'payment' ? 'invoices' : 'expenses';
            $number = $this->ledger->scalar("SELECT number FROM $parent WHERE id=?", [$backId]);
            $reference = $number.' · '.idDate($row['date']).' · '.$reference;
        }
        if (isset($row['amount'])) $reference = trim($reference.'  '.rp($row['amount']));
        if (isset($row['total'])) $reference .= ' · '.rp($row['total']);
        $archive = $used = $opening = false;
        $blocked = '';
        $linkedAsset = null;
        $items = $payments = [];
        $posted = in_array($kind, ['invoice','expense','manual','payment','expense_payment','cash_transfer'], true);
        $originalDate = $row['issue_date'] ?? $row['recognized_on'] ?? $row['date'] ?? '';
        $lock = $this->ledger->setting('locked_through');

        if ($kind === 'manual') {
            if ($row['source'] !== 'manual') throw new InputError('Koreksi jurnal otomatis melalui transaksi sumbernya.');
            if ($this->ledger->one('SELECT id FROM journals WHERE reversal_of=?', [$id])) $blocked = 'Jurnal ini sudah dibalik.';
            $items = $this->ledger->all('SELECT * FROM journal_lines WHERE journal_id=? ORDER BY id', [$id]);
            $row['category'] = $this->ledger->setting('cashflow.'.$id);
        }
        if ($kind === 'invoice' || $kind === 'expense') {
            $invoice = $kind === 'invoice';
            $opening = str_starts_with($row['number'], $invoice ? 'SAP-' : 'SAU-');
            $paymentTable = $invoice ? 'payments' : 'expense_payments';
            $payments = $this->ledger->all("SELECT * FROM $paymentTable WHERE {$kind}_id=? AND void_date IS NULL ORDER BY date,id", [$id]);
            if ($delete && $payments) $blocked = 'Balikkan pembayaran aktif dari riwayat pembayaran terlebih dahulu.';
            if ($invoice) {
                $items = $this->ledger->all('SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY id', [$id]);
            } else {
                $linkedAsset = $this->ledger->scalar('SELECT id FROM fixed_assets WHERE expense_id=? AND void_date IS NULL', [$id]);
                if ($linkedAsset) $blocked = 'Pengeluaran ini bagian dari perolehan aset. Kelola melalui detail aset terkait.';
            }
        }
        if ($kind === 'account') {
            $used = (bool) $this->ledger->scalar('SELECT 1 FROM journal_lines WHERE account_id=? UNION ALL SELECT 1 FROM cash_reconciliations WHERE account_id=? LIMIT 1', [$id,$id]);
            if ($delete && ($used || $row['system_key'])) $blocked = 'Akun sistem atau akun dengan riwayat transaksi dan rekonsiliasi harus dipertahankan.';
        }
        if ($kind === 'subscription') {
            $used = (bool) $this->ledger->scalar('SELECT 1 FROM invoice_items WHERE subscription_id=? LIMIT 1', [$id]);
            if ($delete && $used) $blocked = 'Langganan sudah memiliki riwayat tagihan. Isi tanggal berakhir melalui Edit untuk menghentikan penagihan.';
        }
        if ($kind === 'customer' && $delete) {
            $archive = (bool) $this->ledger->scalar('SELECT 1 FROM subscriptions WHERE customer_id=? UNION ALL SELECT 1 FROM invoices WHERE customer_id=? LIMIT 1', [$id,$id]);
            if ($this->ledger->one('SELECT id FROM subscriptions WHERE customer_id=? AND (end_date IS NULL OR end_date>=?)', [$id,bookDate()])) {
                $blocked = 'Akhiri langganan yang masih aktif atau terjadwal sebelum mengarsipkan pelanggan.';
                $back = 'customer';
                $backId = $id;
            }
        }
        if ($kind === 'plan' && $delete) $archive = (bool) $this->ledger->scalar('SELECT 1 FROM subscriptions WHERE plan_id=? LIMIT 1', [$id]);
        if ($kind === 'user') {
            if ($row['role'] === 'owner' && $delete) $blocked = 'Akun pemilik tidak dapat dihapus.';
            $archive = $delete;
        }
        if ($archive && !$row['active']) $blocked = 'Data ini sudah dinonaktifkan. Riwayat yang terhubung tetap disimpan.';
        if ($kind === 'asset' && $delete) {
            if ($this->ledger->one('SELECT id FROM asset_depreciation WHERE asset_id=? AND void_date IS NULL', [$id])) $blocked = 'Balikkan penyusutan dari yang paling baru sebelum membatalkan perolehan.';
            if ($this->ledger->one('SELECT id FROM asset_disposals WHERE asset_id=? AND void_date IS NULL', [$id])) $blocked = 'Balikkan pelepasan terlebih dahulu melalui detail aset.';
        }
        if ($kind === 'reconciliation') {
            $latest = $this->ledger->scalar('SELECT id FROM cash_reconciliations WHERE account_id=? AND void_date IS NULL ORDER BY date DESC LIMIT 1', [$row['account_id']]);
            if ($latest !== $id) $blocked = 'Hanya rekonsiliasi aktif terakhir pada akun ini yang dapat diubah.';
        }
        if (($posted && !$delete || $kind === 'reconciliation') && $originalDate <= $lock) $blocked = 'Periode ini sudah dikunci. Hubungi pemilik untuk meninjau kunci periode.';
        if (isset($row['void_date'])) $blocked = 'Transaksi ini sudah dibatalkan.';
        $version = hash('sha256', serialize([$kind, $mode, $row, $items, $payments, $used, $archive]));
        return compact('kind','mode','delete','label','row','back','backId','reference','archive','used','opening','blocked',
            'linkedAsset','items','payments','posted','originalDate','version');
    }

    // Called inside the same transaction as the replacement and its journals.
    public function apply(array $data): array
    {
        $id = whole($data['id'] ?? '');
        $kind = field($data, 'kind', 20);
        $state = $this->inspect($kind, $id, field($data, 'mode', 10));
        if ($state['blocked']) throw new InputError($state['blocked']);
        if (!hash_equals($state['version'], field($data, 'version', 64))) throw new InputError('Data telah berubah. Periksa kembali sebelum menyimpan.');
        $row = $state['row'];
        $delete = $state['delete'];
        $reason = field($data, 'reason', 160, $delete || $state['posted'] || $kind === 'reconciliation');
        if ($delete && ($data['confirm'] ?? '') !== 'yes') throw new InputError('Centang konfirmasi terlebih dahulu.');
        $back = $state['back'];
        $backId = $state['backId'];
        $message = $delete ? 'Data dihapus.' : 'Perubahan disimpan.';
        if ($state['posted']) {
            [$back, $backId] = (new TransactionCorrection($this->ledger))->save($state, $data, $reason);
            $message = $delete ? 'Transaksi dibatalkan melalui jurnal pembalik.' : 'Transaksi lama dibalik dan pengganti berhasil diposting.';
        } elseif ($kind === 'asset') {
            $assets = new FixedAssets($this->ledger);
            if ($delete) {
                $assets->cancel($id, day($data['date'] ?? ''), $reason);
                $message = 'Perolehan aset dibatalkan melalui jurnal pembalik.';
            } else $assets->updateProfile($id, $data);
        } elseif ($kind === 'reconciliation') {
            $cash = new CashBook($this->ledger);
            $cash->reopen($id, $reason);
            if ($delete) $message = 'Pencocokan dibatalkan. Mutasi tersedia untuk rekonsiliasi ulang.';
            else $backId = $cash->reconcile(['date' => $row['date'], 'account' => $row['account_id']] + $data);
        } elseif ($delete) {
            $table = self::TYPES[$kind][0];
            if ($state['archive']) {
                $this->ledger->run("UPDATE $table SET active=0 WHERE id=?", [$id]);
                $message = 'Data dinonaktifkan. Riwayat tetap tersimpan.';
            } else {
                $this->ledger->run("DELETE FROM $table WHERE id=?", [$id]);
            }
        } else {
            match ($kind) {
                'account' => $this->editAccount($row, $data, $state['used']),
                'subscription' => $this->editSubscription($row, $data, $state['used']),
                'user' => $this->editUser($row, $data),
                default => throw new InputError('Gunakan formulir edit yang sesuai.'),
            };
        }
        $verb = $state['archive'] ? 'Nonaktifkan' : ($delete ? 'Hapus' : 'Edit');
        $this->ledger->audit($verb.' '.$state['label'], '#'.$id.' · '.$state['reference'].' · '.$reason.' · '.$back.' #'.$backId);
        return [$back, $message, $backId];
    }

    private function editAccount(array $row, array $data, bool $used): void
    {
        $code = $row['code'];
        $type = $row['type'];
        $cash = $row['cash'];
        if (!$row['system_key'] && !$used) {
            $code = field($data, 'code', 12);
            $type = field($data, 'type', 20);
            if (!preg_match('/^\d{3,12}$/D', $code) || !isset(accountTypes()[$type])) throw new InputError('Kode atau jenis akun tidak valid.');
            $cash = (int) ($type === 'asset' && isset($data['cash']));
        }
        $this->ledger->run('UPDATE accounts SET code=?,name=?,type=?,cash=? WHERE id=?', [$code,field($data,'name'),$type,$cash,$row['id']]);
    }

    private function editUser(array $row, array $data): void
    {
        $username = strtolower(field($data, 'username', 50));
        $role = $row['role'] === 'owner' ? 'owner' : field($data, 'role', 20);
        if (!preg_match('/^[a-z0-9_.-]{3,50}$/D', $username) || ($row['role'] !== 'owner' && !in_array($role, ['accountant','viewer'], true))) {
            throw new InputError('Periksa nama pengguna dan peran.');
        }
        $this->ledger->run('UPDATE users SET name=?,username=?,role=? WHERE id=?', [field($data,'name',80),$username,$role,$row['id']]);
    }

    private function editSubscription(array $row, array $data, bool $used): void
    {
        $start = $used ? $row['start_date'] : day($data['start_date'] ?? '');
        $end = field($data, 'end_date', 10, false);
        if ($end !== '' && day($end) < $start) throw new InputError('Tanggal akhir mendahului tanggal mulai.');
        $this->ledger->requireRow('SELECT id FROM customers WHERE id=? AND active=1', [$row['customer_id']]);
        $plan = whole($data['plan'] ?? '');
        $this->ledger->requireRow('SELECT id FROM plans WHERE id=? AND (active=1 OR id=?)', [$plan,$row['plan_id']]);
        $this->ledger->run('UPDATE subscriptions SET plan_id=?,location=?,price=?,tax=?,start_date=?,end_date=? WHERE id=?',
            [$plan, field($data,'location',150,false), whole($data['price'] ?? '',1,999999999), taxRate($data['tax'] ?? ''), $start, $end ?: null, $row['id']]);
    }
}
