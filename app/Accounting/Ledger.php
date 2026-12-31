<?php
declare(strict_types=1);

namespace App\Accounting;

use Illuminate\Database\Connection;

final class Ledger
{
    public ?int $user = null;

    public function __construct(private readonly Connection $db) {}

    public function run(string $sql, array $args = []): void
    {
        $this->db->statement($sql, array_values($args));
    }

    public function all(string $sql, array $args = []): array
    {
        return array_map(static fn (object $row): array => (array) $row, $this->db->select($sql, array_values($args)));
    }

    public function one(string $sql, array $args = []): array|false
    {
        $row = $this->db->selectOne($sql, array_values($args));
        return $row === null ? false : (array) $row;
    }

    public function scalar(string $sql, array $args = []): mixed
    {
        $row = $this->one($sql, $args);
        return $row === false ? false : reset($row);
    }

    public function insert(string $sql, array $args): int
    {
        $this->db->insert($sql, $args);
        return (int) $this->db->getPdo()->lastInsertId();
    }

    public function atomic(callable $operation): mixed
    {
        return $this->db->transaction($operation);
    }

    public function setting(string $name, string $default = ''): string
    {
        $value = $this->scalar('SELECT value FROM settings WHERE name=?', [$name]);
        return $value === false ? $default : $value;
    }

    public function set(string $name, string $value): void
    {
        $this->db->table('settings')->upsert(['name' => $name, 'value' => $value], ['name'], ['value']);
    }

    public function audit(string $action, string $description): void
    {
        $this->db->table('audit_log')->insert(['user_id' => $this->user, 'action' => $action, 'description' => $description]);
    }

    public function next(string $prefix, string $date = ''): string
    {
        $key = $date === '' ? $prefix : $prefix . '-' . str_replace('-', '', substr($date, 0, 7));
        $this->run('INSERT INTO sequences(name,value) VALUES (?,1) ON CONFLICT(name) DO UPDATE SET value=value+1', [$key]);
        return $key . '-' . str_pad((string) $this->scalar('SELECT value FROM sequences WHERE name=?', [$key]), 4, '0', STR_PAD_LEFT);
    }

    public function requireRow(string $sql, array $args): array
    {
        $row = $this->one($sql, $args);
        if (!$row) throw new InputError('Data tidak ditemukan atau sudah tidak aktif.');
        return $row;
    }

    public function system(string $key): int
    {
        return (int) $this->scalar('SELECT id FROM accounts WHERE system_key=?', [$key]);
    }

    public function postDate(mixed $value): string
    {
        $date = day($value);
        if ($date > bookDate()) throw new InputError('Tanggal pencatatan tidak boleh di masa depan.');
        $lock = $this->setting('locked_through');
        if ($lock !== '' && $date <= $lock) throw new InputError('Periode untuk tanggal tersebut sudah dikunci.');
        return $date;
    }

    public function cash(mixed $id): int
    {
        return (int) $this->requireRow('SELECT id FROM accounts WHERE id=? AND cash=1', [whole($id)])['id'];
    }

    public function journal(string $date, string $description, string $source, ?int $sourceId, array $lines, ?int $reversalOf = null): int
    {
        $this->postDate($date);
        $debit = array_sum(array_column($lines, 1));
        $credit = array_sum(array_column($lines, 2));
        if ($debit !== $credit || $debit <= 0) throw new InputError('Total debit dan kredit harus sama dan lebih dari nol.');
        $number = $this->next('JRN', $date);
        $id = $this->insert('INSERT INTO journals(number,date,description,source,source_id,reversal_of,user_id) VALUES (?,?,?,?,?,?,?)',
            [$number, $date, $description, $source, $sourceId, $reversalOf, $this->user]);
        foreach ($lines as [$account, $dr, $cr]) {
            $this->run('INSERT INTO journal_lines(journal_id,account_id,debit,credit) VALUES (?,?,?,?)', [$id, $account, $dr, $cr]);
        }
        $this->audit('Jurnal', $number . ' · ' . $description);
        return $id;
    }

    public function reverse(array $original, string $date, string $reason): int
    {
        if ($date < $original['date']) throw new InputError('Tanggal pembalikan mendahului transaksi awal.');
        if ($original['reversal_of'] || $this->one('SELECT id FROM journals WHERE reversal_of=?', [$original['id']])) {
            throw new InputError('Jurnal ini sudah dibalik atau merupakan jurnal pembalik.');
        }
        if ($this->one('SELECT 1 FROM journal_lines l JOIN cash_reconciliation_lines m ON m.journal_line_id=l.id
            WHERE l.journal_id=? AND m.released=0 LIMIT 1', [$original['id']])) {
            throw new InputError('Mutasi ini sudah dicocokkan. Buka kembali rekonsiliasi terkait sebelum mengoreksi transaksi.');
        }
        $lines = array_map(static fn(array $line): array => [(int) $line['account_id'], (int) $line['credit'], (int) $line['debit']],
            $this->all('SELECT account_id,debit,credit FROM journal_lines WHERE journal_id=? ORDER BY id', [$original['id']]));
        return $this->journal($date, 'Pembalik ' . $original['number'] . ' · ' . $reason, 'reversal', null, $lines, (int) $original['id']);
    }

    public function invoice(int $customer, string $issued, string $due, array $items, string $notes = '', ?string $month = null, bool $opening = false): int
    {
        $this->postDate($issued);
        if (day($due) < $issued || $items === []) throw new InputError('Tagihan memerlukan rincian dan jatuh tempo yang valid.');
        $client = $this->requireRow('SELECT name,address,email FROM customers WHERE id=?', [$customer]);
        $company = [];
        foreach (['company', 'address', 'email', 'phone', 'payment_info'] as $key) $company[$key] = $this->setting($key);
        $snapshot = json_encode(['client' => $client, 'company' => $company, 'rates' => array_column($items, 'rate')], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        $subtotal = 0;
        $tax = 0;
        foreach ($items as &$item) {
            $amount = $item['quantity'] * $item['price'];
            $item['tax_amount'] = intdiv($amount * $item['rate'] + 5000, 10000);
            $subtotal += $amount;
            $tax += $item['tax_amount'];
        }
        unset($item);
        $total = $subtotal + $tax;
        if ($total > 999999999999) throw new InputError('Total tagihan melebihi batas nominal.');
        if ($opening && ($tax || $month)) throw new InputError('Saldo awal tidak boleh memuat pajak baru atau langganan.');
        $number = $this->next($opening ? 'SAP' : 'INV', $issued);
        $id = $this->insert('INSERT INTO invoices(number,customer_id,issue_date,due_date,billing_month,subtotal,tax,total,notes,snapshot) VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$number, $customer, $issued, $due, $month, $subtotal, $tax, $total, $notes, $snapshot]);
        foreach ($items as $item) {
            $this->run('INSERT INTO invoice_items(invoice_id,subscription_id,billing_month,description,quantity,price,tax) VALUES (?,?,?,?,?,?,?)',
                [$id, $item['subscription'] ?? null, $month, $item['description'], $item['quantity'], $item['price'], $item['tax_amount']]);
        }
        $lines = [[$this->system('receivable'), $total, 0], [$this->system($opening ? 'opening_equity' : 'service'), 0, $subtotal]];
        if ($tax > 0) $lines[] = [$this->system('tax'), 0, $tax];
        $this->journal($issued, ($opening ? 'Saldo awal piutang ' : 'Tagihan ') . $number . ' · ' . $client['name'], 'invoice', $id, $lines);
        return $id;
    }

    public function recurring(string $month, string $issued, string $due): array
    {
        $start = $month . '-01';
        $end = date('Y-m-t', strtotime($start));
        if ($start > bookDate() || $issued < $start || $due < $issued) throw new InputError('Periksa periode, tanggal terbit, dan jatuh tempo.');
        $rows = $this->all('SELECT s.*,p.name plan FROM subscriptions s JOIN plans p ON p.id=s.plan_id
            WHERE s.start_date<=? AND (s.end_date IS NULL OR s.end_date>=?) AND NOT EXISTS
            (SELECT 1 FROM invoice_items i WHERE i.subscription_id=s.id AND i.billing_month=? AND i.released=0) ORDER BY s.customer_id,s.id', [$end, $start, $month]);
        $groups = [];
        foreach ($rows as $row) {
            if ($this->one('SELECT i.id FROM invoice_items i JOIN invoices v ON v.id=i.invoice_id WHERE i.subscription_id=? AND i.billing_month=? AND v.void_date>?', [$row['id'], $month, $issued])) {
                throw new InputError('Tanggal tagihan pengganti mendahului pembatalan tagihan sebelumnya.');
            }
            $groups[$row['customer_id']][] = [
                'description' => $row['plan'] . ($row['location'] === '' ? '' : ' · ' . $row['location']),
                'price' => (int) $row['price'], 'quantity' => 1, 'rate' => (int) $row['tax'], 'subscription' => (int) $row['id'],
            ];
        }
        $ids = [];
        foreach ($groups as $customer => $items) {
            $ids[] = $this->invoice($customer, $issued, $due, $items, '', $month);
        }
        return $ids;
    }

    public function receive(int $id, string $date, int $amount, int $cash, string $reference): int
    {
        $invoice = $this->requireRow('SELECT * FROM invoices WHERE id=? AND void_date IS NULL', [$id]);
        if ($date < $invoice['issue_date']) throw new InputError('Pembayaran mendahului tanggal tagihan.');
        $paid = $this->peakPaid('payments', 'invoice_id', $id, $date);
        if ($amount > $invoice['total'] - $paid) throw new InputError('Nominal pembayaran melebihi sisa tagihan.');
        $payment = $this->insert('INSERT INTO payments(invoice_id,date,amount,cash_account_id,reference) VALUES (?,?,?,?,?)', [$id, $date, $amount, $cash, $reference]);
        $this->journal($date, 'Penerimaan ' . $invoice['number'], 'payment', $payment, [[$cash, $amount, 0], [$this->system('receivable'), 0, $amount]]);
        return $payment;
    }

    public function expense(string $date, ?string $due, string $vendor, string $description, int $amount, int $account, ?int $cash, bool $opening = false): int
    {
        if ($due !== null && $due < $date) throw new InputError('Jatuh tempo mendahului tanggal transaksi.');
        if ($opening) {
            if ($cash !== null || $due === null || $account !== $this->system('opening_equity')) throw new InputError('Akun saldo awal utang tidak valid.');
        } else {
            $this->requireRow("SELECT id FROM accounts WHERE id=? AND cash=0 AND type IN ('expense','asset') AND COALESCE(system_key,'') NOT IN ('receivable','accumulated_depreciation')", [$account]);
        }
        $number = $this->next($opening ? 'SAU' : 'PGN', $date);
        $id = $this->insert('INSERT INTO expenses(number,date,due_date,vendor,description,amount,account_id,cash_account_id) VALUES (?,?,?,?,?,?,?,?)',
            [$number, $date, $due, $vendor, $description, $amount, $account, $cash]);
        $this->journal($date, $number . ' · ' . $description, 'expense', $id, [[$account, $amount, 0], [$cash ?? $this->system('payable'), 0, $amount]]);
        return $id;
    }

    public function settle(int $id, string $date, int $amount, int $cash, string $reference): int
    {
        $expense = $this->requireRow('SELECT * FROM expenses WHERE id=? AND cash_account_id IS NULL AND void_date IS NULL', [$id]);
        if ($date < $expense['date']) throw new InputError('Pembayaran mendahului tanggal biaya.');
        $paid = $this->peakPaid('expense_payments', 'expense_id', $id, $date);
        if ($amount > $expense['amount'] - $paid) throw new InputError('Nominal pembayaran melebihi utang yang tersisa.');
        $payment = $this->insert('INSERT INTO expense_payments(expense_id,date,amount,cash_account_id,reference) VALUES (?,?,?,?,?)', [$id, $date, $amount, $cash, $reference]);
        $this->journal($date, 'Pembayaran utang ' . $expense['number'], 'expense_payment', $payment, [[$this->system('payable'), $amount, 0], [$cash, 0, $amount]]);
        return $payment;
    }

    private function peakPaid(string $table, string $key, int $id, string $date): int
    {
        return (int) $this->scalar("WITH days(value) AS (SELECT ? UNION SELECT date FROM $table WHERE $key=? AND date>=?)
            SELECT COALESCE(MAX((SELECT SUM(amount) FROM $table WHERE $key=? AND date<=days.value AND (void_date IS NULL OR void_date>days.value))),0) FROM days",
            [$date, $id, $date, $id]);
    }

    public function voidDocument(string $source, int $id, string $date, string $reason): void
    {
        [$table, $payments, $link] = match ($source) {
            'invoice' => ['invoices', 'payments', 'invoice_id'],
            'expense' => ['expenses', 'expense_payments', 'expense_id'],
            'payment' => ['payments', null, null],
            'expense_payment' => ['expense_payments', null, null],
        };
        $this->requireRow("SELECT id FROM $table WHERE id=? AND void_date IS NULL", [$id]);
        if ($source === 'expense' && $this->one('SELECT id FROM fixed_assets WHERE expense_id=? AND void_date IS NULL', [$id])) {
            throw new InputError('Pengeluaran ini terhubung ke aset tetap. Batalkan perolehan dari detail aset.');
        }
        // A same-day reversed receipt never contributed to an end-of-day balance.
        if ($payments && $this->one("SELECT id FROM $payments WHERE $link=? AND (void_date IS NULL OR (void_date>? AND void_date<>date))", [$id, $date])) {
            throw new InputError('Balikkan pembayaran terkait terlebih dahulu, dengan tanggal yang sama atau lebih awal.');
        }
        if (in_array($source, ['payment', 'expense_payment'], true)) {
            $parentTable = $source === 'payment' ? 'invoices' : 'expenses';
            $parentKey = $source === 'payment' ? 'invoice_id' : 'expense_id';
            $this->requireRow("SELECT parent.id FROM $parentTable parent JOIN $table p ON p.$parentKey=parent.id WHERE p.id=? AND parent.void_date IS NULL", [$id]);
        }
        $original = $this->requireRow('SELECT * FROM journals WHERE source=? AND source_id=?', [$source, $id]);
        $this->reverse($original, $date, $reason);
        $this->run("UPDATE $table SET void_date=? WHERE id=?", [$date, $id]);
        if ($source === 'invoice') {
            $this->run('UPDATE invoice_items SET released=1 WHERE invoice_id=?', [$id]);
        }
    }

    public function invoices(?string $asOf = null): array
    {
        $date = $asOf ?? bookDate();
        return $this->all('SELECT i.*,c.name customer,c.code customer_code,c.email,c.phone,c.address,c.area,
            COALESCE(p.paid,0) paid FROM invoices i JOIN customers c ON c.id=i.customer_id LEFT JOIN
            (SELECT invoice_id,SUM(amount) paid FROM payments WHERE date<=? AND (void_date IS NULL OR void_date>?) GROUP BY invoice_id) p ON p.invoice_id=i.id
            WHERE i.issue_date<=? ORDER BY i.issue_date DESC,i.id DESC', [$date, $date, $date]);
    }

    public function expenses(?string $asOf = null): array
    {
        $date = $asOf ?? bookDate();
        return $this->all('SELECT e.*,a.name account, ca.name cash_name,
            CASE WHEN e.cash_account_id IS NULL THEN COALESCE(p.paid,0) ELSE e.amount END paid
            FROM expenses e JOIN accounts a ON a.id=e.account_id LEFT JOIN accounts ca ON ca.id=e.cash_account_id LEFT JOIN
            (SELECT expense_id,SUM(amount) paid FROM expense_payments WHERE date<=? AND (void_date IS NULL OR void_date>?) GROUP BY expense_id) p ON p.expense_id=e.id
            WHERE e.date<=? ORDER BY e.date DESC,e.id DESC', [$date, $date, $date]);
    }

    public function balance(string $to, ?string $from = null): array
    {
        $condition = $from === null ? 'date<=?' : 'date<=? AND date>=?';
        return $this->all("SELECT a.*,COALESCE(b.debit,0) debit,COALESCE(b.credit,0) credit FROM accounts a LEFT JOIN
            (SELECT l.account_id,SUM(l.debit) debit,SUM(l.credit) credit FROM journal_lines l JOIN journals j ON j.id=l.journal_id
            WHERE $condition GROUP BY l.account_id) b ON b.account_id=a.id ORDER BY a.code", $from === null ? [$to] : [$to, $from]);
    }
}
