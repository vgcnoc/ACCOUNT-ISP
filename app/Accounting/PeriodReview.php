<?php
declare(strict_types=1);

namespace App\Accounting;

use DateTimeImmutable;

final class PeriodReview
{
    public function __construct(private readonly Ledger $ledger) {}

    public function inspect(string $month): array
    {
        $start = billingMonth($month).'-01';
        $end = (new DateTimeImmutable($start))->format('Y-m-t');
        if ($end > bookDate()) throw new InputError('Pilih bulan yang sudah berakhir.');
        $checks = [];
        $balances = $this->ledger->balance($end);
        $byKey = array_column($balances, null, 'system_key');
        $net = static fn (string $key) => $byKey[$key]['debit'] - $byKey[$key]['credit'];
        $bad = (int) $this->ledger->scalar('SELECT COUNT(*) FROM (SELECT j.id FROM journals j LEFT JOIN journal_lines l ON l.journal_id=j.id
            WHERE j.date<=? GROUP BY j.id HAVING COUNT(l.id)<2 OR SUM(l.debit)<>SUM(l.credit))', [$end]);
        $checks[] = ['Keseimbangan jurnal', $bad, number($bad).' jurnal tidak seimbang', 'journals', []];
        $reports = new ReportData;
        $params = ['from' => $start, 'to' => $end];
        foreach (['aging' => ['Piutang pelanggan', $net('receivable')], 'payables' => ['Utang pemasok', -$net('payable')]] as $type => [$label, $control]) {
            $rows = $reports->build($this->ledger, $type, $start, $end, 0)[2];
            $totals = end($rows);
            $difference = $control - end($totals);
            $checks[] = [$label, $difference, 'Buku besar '.rp($control).' · Selisih '.rp($difference), 'reports', ['type' => $type] + $params];
        }
        $assets = new FixedAssets($this->ledger);
        $register = $reports->build($this->ledger, 'assets', $start, $end, 0)[2];
        $total = end($register);
        $cost = $net('fixed_asset') - $total[5];
        $accumulated = -$net('accumulated_depreciation') - $total[6];
        $checks[] = ['Register aset tetap', abs($cost) + abs($accumulated), 'Selisih perolehan '.rp($cost).' · Akumulasi '.rp($accumulated), 'assets', []];
        $pending = $assets->runDepreciation($month, false);
        $checks[] = ['Penyusutan aset', count($pending), number(count($pending)).' jurnal tertunda · '.rp(array_sum(array_column($pending, 'amount'))), 'depreciation', ['month' => $month]];
        $unclassified = array_filter((new CashFlow($this->ledger))->movements('0001-01-01', $end), fn ($row) => $row['category'] === 'review');
        $checks[] = ['Klasifikasi arus kas', count($unclassified), number(count($unclassified)).' mutasi perlu klasifikasi', 'reports',
            ['type' => 'flow_detail', 'from' => $unclassified ? reset($unclassified)['date'] : $start, 'to' => $end]];
        $unmatched = (int) $this->ledger->scalar('SELECT COUNT(*) FROM journal_lines l JOIN journals j ON j.id=l.journal_id JOIN accounts a ON a.id=l.account_id
            WHERE a.cash=1 AND j.date<=? AND NOT EXISTS (SELECT 1 FROM cash_reconciliation_lines m WHERE m.journal_line_id=l.id AND m.released=0)', [$end]);
        // Outstanding bank items can legitimately remain open across periods.
        $checks[] = ['Rekonsiliasi kas dan bank', $unmatched, number($unmatched).' mutasi belum dicocokkan', 'cash_book', [], true];
        $locked = $this->ledger->setting('locked_through');
        $blockers = count(array_filter($checks, fn ($item) => $item[1] && empty($item[5])));
        return compact('start', 'end', 'month', 'checks', 'locked', 'blockers');
    }

    public function close(string $month): void
    {
        $result = $this->inspect($month);
        if ($result['blockers']) throw new InputError('Selesaikan pemeriksaan wajib sebelum mengunci periode.');
        $this->ledger->postDate($result['end']);
        $this->ledger->set('locked_through', $result['end']);
        $this->ledger->audit('Tutup periode', 'Pemeriksaan selesai dan periode dikunci sampai '.$result['end']);
    }

    public static function latest(): string
    {
        $today = new DateTimeImmutable(bookDate());
        return ($today->format('d') === $today->format('t') ? $today : $today->modify('first day of last month'))->format('Y-m');
    }
}
