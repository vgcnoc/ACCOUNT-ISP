<?php
declare(strict_types=1);

namespace App\Accounting;

final class CashFlow
{
    public const GROUPS = [
        'operating' => 'Operasi', 'investing' => 'Investasi', 'financing' => 'Pendanaan',
        'opening' => 'Penyesuaian saldo awal',
    ];

    public function __construct(private readonly Ledger $ledger) {}

    public function classify(int $id, string $group): void
    {
        if (!isset(self::GROUPS[$group])) throw new InputError('Kelompok arus kas tidak valid.');
        $entry = $this->ledger->requireRow("SELECT j.date,j.number FROM journals j
            JOIN journal_lines l ON l.journal_id=j.id JOIN accounts a ON a.id=l.account_id
            WHERE j.id=? AND j.source='manual' AND a.cash=1 GROUP BY j.id HAVING SUM(l.debit-l.credit)<>0", [$id]);
        $this->ledger->postDate($entry['date']);
        $this->ledger->set('cashflow.'.$id, $group);
        $this->ledger->audit('Arus kas', $entry['number'].' · '.self::GROUPS[$group]);
    }

    public function movements(string $from, string $to): array
    {
        // A reversal inherits the original classification. For credit purchases use
        // the account of the original bill, not the payable being settled.
        return $this->ledger->all("SELECT j.id,j.number,j.date,j.description,o.id original_id,
            SUM(l.debit-l.credit) net,
            CASE WHEN o.source='manual' THEN COALESCE(s.value,'review')
                 WHEN o.source='asset_disposal' OR ea.system_key='fixed_asset' THEN 'investing'
                 ELSE 'operating' END category
            FROM journals j JOIN journals o ON o.id=COALESCE(j.reversal_of,j.id)
            JOIN journal_lines l ON l.journal_id=j.id JOIN accounts a ON a.id=l.account_id AND a.cash=1
            LEFT JOIN expense_payments p ON o.source='expense_payment' AND p.id=o.source_id
            LEFT JOIN expenses e ON e.id=CASE WHEN o.source='expense' THEN o.source_id ELSE p.expense_id END
            LEFT JOIN accounts ea ON ea.id=e.account_id
            LEFT JOIN settings s ON s.name='cashflow.'||o.id
            WHERE j.date BETWEEN ? AND ? AND NOT EXISTS (
                SELECT 1 FROM journals r WHERE r.reversal_of=o.id AND r.date=o.date
            ) GROUP BY j.id HAVING SUM(l.debit-l.credit)<>0 ORDER BY j.date,j.id", [$from, $to]);
    }

    public function report(string $from, string $to): array
    {
        $opening = (int) $this->ledger->scalar('SELECT COALESCE(SUM(l.debit-l.credit),0) FROM journal_lines l
            JOIN journals j ON j.id=l.journal_id JOIN accounts a ON a.id=l.account_id WHERE a.cash=1 AND j.date<?', [$from]);
        $groups = ['opening' => self::GROUPS['opening']] + self::GROUPS + ['review' => 'Belum diklasifikasikan'];
        $totals = array_fill_keys(array_keys($groups), [0, 0]);
        foreach ($this->movements($from, $to) as $row) {
            $totals[$row['category']][$row['net'] < 0 ? 1 : 0] += $row['net'];
        }
        $rows = [['subtotal', '', 'Saldo kas dan bank awal', $opening]];
        $change = 0;
        foreach ($groups as $key => $label) {
            [$in, $out] = $totals[$key];
            if ($key === 'opening') {
                $rows[] = ['', '', $label, $in + $out];
                $opening += $in + $out;
                continue;
            }
            $rows[] = ['group', '', $label, null];
            $rows[] = ['', '', 'Penerimaan', $in];
            $rows[] = ['', '', 'Pengeluaran', $out];
            $rows[] = ['subtotal', '', 'Arus kas neto · '.$label, $in + $out];
            $change += $in + $out;
        }
        $rows[] = ['subtotal', '', 'Kenaikan (penurunan) neto kas', $change];
        $rows[] = ['total', '', 'Saldo kas dan bank akhir', $opening + $change];
        return [['', 'Aktivitas', 'Nominal'], [2], $rows];
    }
}
