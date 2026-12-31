<?php
declare(strict_types=1);

namespace App\Accounting;

final class CashBook
{
    public function __construct(private readonly Ledger $ledger) {}

    public function transfer(array $data): int
    {
        $date = $this->ledger->postDate($data['date'] ?? '');
        $from = $this->ledger->cash($data['from'] ?? '');
        $to = $this->ledger->cash($data['to'] ?? '');
        if ($from === $to) throw new InputError('Akun asal dan tujuan harus berbeda.');
        $amount = whole($data['amount'] ?? '');
        $reference = field($data, 'reference', 120, false);
        $number = $this->ledger->next('TRF', $date);
        $id = $this->ledger->insert('INSERT INTO cash_transfers(number,date,from_account_id,to_account_id,amount,reference) VALUES (?,?,?,?,?,?)',
            [$number, $date, $from, $to, $amount, $reference]);
        $journal = $this->ledger->journal($date, 'Transfer kas '.$number.($reference === '' ? '' : ' · '.$reference), 'cash_transfer', $id,
            [[$to, $amount, 0], [$from, 0, $amount]]);
        $this->ledger->run('UPDATE cash_transfers SET journal_id=? WHERE id=?', [$journal, $id]);
        return $id;
    }

    public function reverseTransfer(int $id, string $date, string $reason): void
    {
        $transfer = $this->ledger->requireRow('SELECT * FROM cash_transfers WHERE id=? AND void_date IS NULL', [$id]);
        $journal = $this->ledger->requireRow('SELECT * FROM journals WHERE id=?', [$transfer['journal_id']]);
        $this->ledger->reverse($journal, $date, $reason);
        $this->ledger->run('UPDATE cash_transfers SET void_date=? WHERE id=?', [$date, $id]);
    }

    public function transfers(?int $id = null): array
    {
        $sql = 'SELECT t.*,f.name from_account,a.name to_account,j.number journal_number FROM cash_transfers t
            JOIN accounts f ON f.id=t.from_account_id JOIN accounts a ON a.id=t.to_account_id JOIN journals j ON j.id=t.journal_id';
        return $id === null ? $this->ledger->all($sql.' ORDER BY t.date DESC,t.id DESC') : $this->ledger->all($sql.' WHERE t.id=?', [$id]);
    }

    public function reconciliationPreview(int $account, string $date): array
    {
        $this->ledger->cash($account);
        if ($date > bookDate()) throw new InputError('Tanggal rekening koran tidak boleh di masa depan.');
        $previous = $this->ledger->one('SELECT id,date,closing_statement FROM cash_reconciliations
            WHERE account_id=? AND void_date IS NULL ORDER BY date DESC LIMIT 1', [$account]);
        $opening = (int) ($previous['closing_statement'] ?? 0);
        $book = (int) $this->ledger->scalar('SELECT COALESCE(SUM(l.debit-l.credit),0) FROM journal_lines l JOIN journals j ON j.id=l.journal_id
            WHERE l.account_id=? AND j.date<=?', [$account, $date]);
        $lines = $this->ledger->all('SELECT l.id,l.debit,l.credit,j.id journal_id,j.number,j.date,j.description FROM journal_lines l
            JOIN journals j ON j.id=l.journal_id WHERE l.account_id=? AND j.date<=? AND NOT EXISTS
            (SELECT 1 FROM cash_reconciliation_lines m WHERE m.journal_line_id=l.id AND m.released=0)
            ORDER BY j.date,j.id,l.id', [$account, $date]);
        $eligible = !$previous || $previous['date'] < $date;
        return compact('previous', 'opening', 'book', 'lines', 'eligible');
    }

    public function reconcile(array $data): int
    {
        $account = $this->ledger->cash($data['account'] ?? '');
        $date = day($data['date'] ?? '');
        $preview = $this->reconciliationPreview($account, $date);
        if (!$preview['eligible']) throw new InputError('Tanggal harus setelah rekonsiliasi terakhir untuk akun ini.');
        $statement = field($data, 'statement', 13);
        if (!preg_match('/^-?\d{1,12}$/D', $statement)) throw new InputError('Masukkan saldo rekening koran dalam rupiah bulat.');
        $statement = (int) $statement;
        $selected = $data['lines'] ?? [];
        if (!is_array($selected) || count($selected) > 500) throw new InputError('Pilih maksimal 500 mutasi per rekonsiliasi.');
        $eligible = array_column($preview['lines'], null, 'id');
        $balance = $preview['opening'];
        $ids = [];
        foreach ($selected as $value) {
            $id = whole($value);
            if (!isset($eligible[$id]) || isset($ids[$id])) throw new InputError('Daftar mutasi telah berubah. Muat ulang dan cocokkan kembali.');
            $ids[$id] = $id;
            $balance += $eligible[$id]['debit'] - $eligible[$id]['credit'];
        }
        if ($balance !== $statement) {
            throw new InputError('Saldo mutasi yang dipilih belum sama dengan saldo rekening koran. Selisih '.rp($statement - $balance).'.');
        }
        $number = $this->ledger->next('RKN', $date);
        $id = $this->ledger->insert('INSERT INTO cash_reconciliations(number,account_id,date,opening_statement,closing_statement,book_balance,notes,user_id)
            VALUES (?,?,?,?,?,?,?,?)', [$number, $account, $date, $preview['opening'], $statement, $preview['book'],
                field($data, 'notes', 500, false), $this->ledger->user]);
        foreach ($ids as $line) {
            $this->ledger->run('INSERT INTO cash_reconciliation_lines(reconciliation_id,journal_line_id) VALUES (?,?)', [$id, $line]);
        }
        $this->ledger->audit('Rekonsiliasi kas', 'Rekonsiliasi '.$number.' disimpan');
        return $id;
    }

    public function reconciliations(?int $id = null): array
    {
        $sql = 'SELECT r.*,a.name account,(SELECT COUNT(*) FROM cash_reconciliation_lines m WHERE m.reconciliation_id=r.id) matched,
            (SELECT id FROM cash_reconciliations n WHERE n.account_id=r.account_id AND n.void_date IS NULL ORDER BY n.date DESC LIMIT 1) latest_id
            FROM cash_reconciliations r JOIN accounts a ON a.id=r.account_id';
        return $id === null ? $this->ledger->all($sql.' ORDER BY r.date DESC,r.id DESC') : $this->ledger->all($sql.' WHERE r.id=?', [$id]);
    }

    public function matchedLines(int $id): array
    {
        return $this->ledger->all('SELECT l.id,l.debit,l.credit,j.id journal_id,j.number,j.date,j.description FROM cash_reconciliation_lines m
            JOIN journal_lines l ON l.id=m.journal_line_id JOIN journals j ON j.id=l.journal_id WHERE m.reconciliation_id=?
            ORDER BY j.date,j.id,l.id', [$id]);
    }

    public function reopen(int $id, string $reason): void
    {
        $row = $this->reconciliations($id)[0] ?? throw new InputError('Rekonsiliasi tidak ditemukan.');
        if ($row['void_date'] !== null || (int) $row['latest_id'] !== $id) {
            throw new InputError('Hanya rekonsiliasi aktif terakhir untuk akun ini yang dapat dibuka kembali.');
        }
        $this->ledger->run('UPDATE cash_reconciliations SET void_date=?,void_reason=? WHERE id=?', [bookDate(), $reason, $id]);
        $this->ledger->run('UPDATE cash_reconciliation_lines SET released=1 WHERE reconciliation_id=?', [$id]);
        $this->ledger->audit('Rekonsiliasi kas', 'Rekonsiliasi '.$row['number'].' dibuka kembali');
    }
}
