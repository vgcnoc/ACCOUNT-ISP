<?php
declare(strict_types=1);

namespace App\Accounting;

use DateTimeImmutable;

final class FixedAssets
{
    public const CATEGORIES = [
        'network' => 'Perangkat jaringan', 'fiber' => 'Infrastruktur serat optik', 'site' => 'Peralatan POP dan daya',
        'office' => 'Peralatan kantor', 'vehicle' => 'Kendaraan', 'other' => 'Aset tetap lainnya',
    ];

    public function __construct(private readonly Ledger $ledger) {}

    public function eligibleExpenses(): array
    {
        return $this->ledger->all('SELECT e.id,e.number,e.vendor,e.description,e.date,e.amount FROM expenses e
            WHERE e.void_date IS NULL AND e.account_id=? AND NOT EXISTS
            (SELECT 1 FROM fixed_assets a WHERE a.expense_id=e.id AND a.void_date IS NULL)
            ORDER BY e.date DESC,e.id DESC', [$this->ledger->system('fixed_asset')]);
    }

    public function register(array $data): int
    {
        $method = field($data, 'method', 20);
        if (!in_array($method, ['cash', 'payable', 'existing', 'opening'], true)) {
            throw new InputError('Pilih asal perolehan aset.');
        }
        $profile = $this->profile($data);
        $name = $profile[0];
        $expenseId = null;
        if ($method === 'existing') {
            $existing = $this->ledger->requireRow('SELECT e.id,e.date,e.amount FROM expenses e WHERE e.id=? AND e.void_date IS NULL AND e.account_id=?
                AND NOT EXISTS (SELECT 1 FROM fixed_assets a WHERE a.expense_id=e.id AND a.void_date IS NULL)',
                [whole($data['expense'] ?? ''), $this->ledger->system('fixed_asset')]);
            $expenseId = (int) $existing['id'];
            $cost = (int) $existing['amount'];
            $acquired = $recognized = $existing['date'];
        } else {
            $cost = whole($data['cost'] ?? '');
            $acquired = day($data['acquired_on'] ?? '');
            $recognized = $this->ledger->postDate($method === 'opening' ? ($data['recognized_on'] ?? '') : $acquired);
        }
        $inService = day($data['in_service_on'] ?? '');
        if ($inService < $acquired || $recognized < $acquired) {
            throw new InputError('Tanggal perolehan harus mendahului atau sama dengan tanggal pencatatan dan siap digunakan.');
        }

        $residual = whole($data['residual'] ?? 0, 0, $cost);
        $accumulated = $method === 'opening' ? whole($data['opening_depreciation'] ?? 0, 0, $cost - $residual) : 0;
        if ($accumulated > 0 && $inService > $recognized) {
            throw new InputError('Akumulasi awal hanya dapat diisi untuk aset yang sudah siap digunakan pada tanggal saldo awal.');
        }
        $start = $method === 'opening' ? max($inService, $this->nextDay($recognized)) : $inService;
        $months = whole($data['useful_months'] ?? '', 1, 480);
        $code = $this->ledger->next('AST');

        if (in_array($method, ['cash', 'payable'], true)) {
            $expenseId = $this->ledger->expense($recognized, $method === 'payable' ? day($data['due_date'] ?? '') : null,
                field($data, 'vendor'), 'Perolehan '.$code.' · '.$name, $cost, $this->ledger->system('fixed_asset'),
                $method === 'cash' ? $this->ledger->cash($data['cash'] ?? '') : null);
        }

        $id = $this->ledger->insert('INSERT INTO fixed_assets(code,name,category,location,reference,acquired_on,recognized_on,in_service_on,
            depreciation_start,cost,residual,opening_depreciation,useful_months,expense_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$code, ...$profile, $acquired, $recognized, $inService, $start, $cost, $residual, $accumulated, $months, $expenseId]);

        if ($expenseId !== null) {
            $journal = (int) $this->ledger->requireRow("SELECT id FROM journals WHERE source='expense' AND source_id=?", [$expenseId])['id'];
        } else {
            $lines = [[$this->ledger->system('fixed_asset'), $cost, 0]];
            if ($accumulated > 0) $lines[] = [$this->ledger->system('accumulated_depreciation'), 0, $accumulated];
            if ($cost > $accumulated) $lines[] = [$this->ledger->system('opening_equity'), 0, $cost - $accumulated];
            $journal = $this->ledger->journal($recognized, 'Saldo awal aset '.$code.' · '.$name, 'asset_opening', $id, $lines);
        }
        $this->ledger->run('UPDATE fixed_assets SET acquisition_journal_id=? WHERE id=?', [$journal, $id]);
        $this->ledger->audit('Aset tetap', 'Register '.$code.' · '.$name);
        return $id;
    }

    public function updateProfile(int $id, array $data): void
    {
        $asset = $this->ledger->requireRow('SELECT code FROM fixed_assets WHERE id=? AND void_date IS NULL', [$id]);
        $this->ledger->run('UPDATE fixed_assets SET name=?,category=?,location=?,reference=? WHERE id=?', [...$this->profile($data), $id]);
        $this->ledger->audit('Aset tetap', 'Identitas aset '.$asset['code'].' diperbarui');
    }

    private function profile(array $data): array
    {
        $category = field($data, 'category', 20);
        if (!isset(self::CATEGORIES[$category])) throw new InputError('Kategori aset tetap tidak valid.');
        return [field($data, 'name'), $category, field($data, 'location', 120, false), field($data, 'reference', 100, false)];
    }

    public function rows(string $asOf, ?int $id = null): array
    {
        $sql = 'SELECT a.*, e.number expense_number, j.number acquisition_journal,
                d.id disposal_id,d.date disposal_date,d.proceeds,d.journal_id disposal_journal,
                a.opening_depreciation+COALESCE(p.amount,0) accumulated
            FROM fixed_assets a
            JOIN journals j ON j.id=a.acquisition_journal_id
            LEFT JOIN expenses e ON e.id=a.expense_id
            LEFT JOIN asset_disposals d ON d.asset_id=a.id AND d.date<=? AND (d.void_date IS NULL OR d.void_date>?)
            LEFT JOIN (SELECT asset_id,SUM(amount) amount FROM asset_depreciation
              WHERE date<=? AND (void_date IS NULL OR void_date>?) GROUP BY asset_id) p ON p.asset_id=a.id
            WHERE a.recognized_on<=?';
        $args = array_fill(0, 5, $asOf);
        if ($id !== null) {
            $sql .= ' AND a.id=?';
            $args[] = $id;
        }
        $rows = $this->ledger->all($sql.' ORDER BY a.recognized_on DESC,a.id DESC', $args);
        foreach ($rows as &$asset) {
            $asset['status'] = match (true) {
                $asset['void_date'] !== null && $asset['void_date'] <= $asOf => 'void',
                $asset['disposal_id'] !== null => 'disposed',
                $asset['in_service_on'] > $asOf => 'pending',
                $asset['cost'] - $asset['accumulated'] <= $asset['residual'] => 'depreciated',
                default => 'active',
            };
            $asset['book_value'] = in_array($asset['status'], ['disposed', 'void'], true) ? 0 : $asset['cost'] - $asset['accumulated'];
        }
        return $rows;
    }

    public function history(int $id): array
    {
        return $this->ledger->all("SELECT * FROM (
            SELECT 'Penyusutan' event,p.billing_month period,p.date AS date,p.amount,p.void_date,p.journal_id AS journal_id,j.number
            FROM asset_depreciation p JOIN journals j ON j.id=p.journal_id WHERE p.asset_id=?
            UNION ALL
            SELECT 'Pelepasan',NULL,d.date,d.proceeds,d.void_date,d.journal_id,j.number
            FROM asset_disposals d JOIN journals j ON j.id=d.journal_id WHERE d.asset_id=?
            ) history ORDER BY history.date DESC,history.journal_id DESC", [$id, $id]);
    }

    public function runDepreciation(string $month, bool $post): array
    {
        $end = (new DateTimeImmutable($month.'-01'))->format('Y-m-t');
        if ($end > bookDate()) {
            throw new InputError('Penyusutan bulanan diproses setelah tanggal akhir bulan.');
        }
        $assets = $this->ledger->all('SELECT a.* FROM fixed_assets a WHERE a.void_date IS NULL AND a.depreciation_start<=?
            AND NOT EXISTS (SELECT 1 FROM asset_disposals d WHERE d.asset_id=a.id AND d.void_date IS NULL) ORDER BY a.id', [$end]);
        $pending = [];
        foreach ($assets as $asset) {
            foreach ($this->pending($asset, $end) as $period => $entry) {
                $pending[] = $entry + ['asset_id' => $asset['id'], 'code' => $asset['code'], 'name' => $asset['name'], 'period' => $period];
                if ($post) $this->postDepreciation($asset, $period, $entry);
            }
        }
        return $pending;
    }

    private function pending(array $asset, string $cutoff, ?string $disposalDate = null): array
    {
        $pending = (new DepreciationSchedule)->through($asset, $cutoff);
        foreach ($this->ledger->all('SELECT billing_month FROM asset_depreciation WHERE asset_id=? AND void_date IS NULL', [$asset['id']]) as $posted) {
            unset($pending[$posted['billing_month']]);
        }
        foreach ($pending as $period => &$entry) {
            $monthEnd = (new DateTimeImmutable($period.'-01'))->format('Y-m-t');
            $entry['date'] = $disposalDate !== null && substr($disposalDate, 0, 7) === $period ? $disposalDate : $monthEnd;
        }
        return $pending;
    }

    private function postDepreciation(array $asset, string $period, array $entry, ?int $disposal = null): void
    {
        $id = $this->ledger->insert('INSERT INTO asset_depreciation(asset_id,billing_month,through_date,date,amount,disposal_id) VALUES (?,?,?,?,?,?)',
            [$asset['id'], $period, $entry['through'], $entry['date'], $entry['amount'], $disposal]);
        $journal = $this->ledger->journal($entry['date'], 'Penyusutan '.$asset['code'].' · '.$period, 'asset_depreciation', $id,
            [[$this->ledger->system('depreciation_expense'), $entry['amount'], 0], [$this->ledger->system('accumulated_depreciation'), 0, $entry['amount']]]);
        $this->ledger->run('UPDATE asset_depreciation SET journal_id=? WHERE id=?', [$journal, $id]);
    }

    public function dispose(int $id, array $data): void
    {
        $asset = $this->activeAsset($id);
        $date = $this->ledger->postDate($data['date'] ?? '');
        if ($date < $asset['recognized_on']) throw new InputError('Pelepasan tidak boleh mendahului pencatatan aset.');
        if ($this->ledger->one('SELECT id FROM asset_depreciation WHERE asset_id=? AND through_date>=? AND void_date IS NULL', [$id, $date])) {
            throw new InputError('Balikkan penyusutan yang mencakup tanggal pelepasan atau setelahnya terlebih dahulu.');
        }
        $proceeds = whole($data['proceeds'] ?? 0, 0);
        $cash = $proceeds > 0 ? $this->ledger->cash($data['cash'] ?? '') : null;
        $reason = field($data, 'reason');
        $disposal = $this->ledger->insert('INSERT INTO asset_disposals(asset_id,date,proceeds,cash_account_id,reason) VALUES (?,?,?,?,?)',
            [$id, $date, $proceeds, $cash, $reason]);
        $dayBefore = (new DateTimeImmutable($date))->modify('-1 day')->format('Y-m-d');
        foreach ($this->pending($asset, $dayBefore, $date) as $period => $entry) {
            $this->postDepreciation($asset, $period, $entry, $entry['date'] === $date ? $disposal : null);
        }
        $accumulated = $asset['opening_depreciation'] + (int) $this->ledger->scalar('SELECT COALESCE(SUM(amount),0) FROM asset_depreciation WHERE asset_id=? AND void_date IS NULL', [$id]);
        $net = $proceeds - ($asset['cost'] - $accumulated);
        $lines = [[$this->ledger->system('fixed_asset'), 0, $asset['cost']]];
        if ($accumulated > 0) $lines[] = [$this->ledger->system('accumulated_depreciation'), $accumulated, 0];
        if ($cash !== null) $lines[] = [$cash, $proceeds, 0];
        if ($net !== 0) $lines[] = [$this->ledger->system('asset_disposal'), max(0, -$net), max(0, $net)];
        $journal = $this->ledger->journal($date, 'Pelepasan '.$asset['code'].' · '.$reason, 'asset_disposal', $disposal, $lines);
        $this->ledger->run('UPDATE asset_disposals SET accumulated=?,journal_id=? WHERE id=?', [$accumulated, $journal, $disposal]);
    }

    public function reverseDepreciation(int $id, string $reason): void
    {
        $this->activeAsset($id);
        $entry = $this->ledger->requireRow('SELECT * FROM asset_depreciation WHERE asset_id=? AND void_date IS NULL ORDER BY billing_month DESC LIMIT 1', [$id]);
        $this->reverseEntry('asset_depreciation', $entry, $reason);
    }

    public function reverseDisposal(int $id, string $reason): void
    {
        $entry = $this->ledger->requireRow('SELECT * FROM asset_disposals WHERE asset_id=? AND void_date IS NULL', [$id]);
        $this->reverseEntry('asset_disposals', $entry, $reason);
        foreach ($this->ledger->all('SELECT * FROM asset_depreciation WHERE disposal_id=? AND void_date IS NULL', [$entry['id']]) as $stub) {
            $this->reverseEntry('asset_depreciation', $stub, $reason);
        }
    }

    public function cancel(int $id, string $date, string $reason): void
    {
        $asset = $this->activeAsset($id);
        $date = $this->ledger->postDate($date);
        if ($this->ledger->one('SELECT id FROM asset_depreciation WHERE asset_id=? AND void_date IS NULL', [$id])) {
            throw new InputError('Balikkan penyusutan aset terlebih dahulu.');
        }
        $this->ledger->run('UPDATE fixed_assets SET void_date=? WHERE id=?', [$date, $id]);
        if ($asset['expense_id'] !== null) {
            $this->ledger->voidDocument('expense', (int) $asset['expense_id'], $date, $reason);
        } else {
            $journal = $this->ledger->requireRow('SELECT * FROM journals WHERE id=?', [$asset['acquisition_journal_id']]);
            $this->ledger->reverse($journal, $date, $reason);
        }
    }

    private function activeAsset(int $id): array
    {
        return $this->ledger->requireRow('SELECT a.* FROM fixed_assets a WHERE a.id=? AND a.void_date IS NULL
            AND NOT EXISTS (SELECT 1 FROM asset_disposals d WHERE d.asset_id=a.id AND d.void_date IS NULL)', [$id]);
    }

    private function reverseEntry(string $table, array $entry, string $reason): void
    {
        $journal = $this->ledger->requireRow('SELECT * FROM journals WHERE id=?', [$entry['journal_id']]);
        $this->ledger->reverse($journal, $entry['date'], $reason);
        $this->ledger->run("UPDATE $table SET void_date=? WHERE id=?", [$entry['date'], $entry['id']]);
    }

    private function nextDay(string $date): string
    {
        return (new DateTimeImmutable($date))->modify('+1 day')->format('Y-m-d');
    }
}
