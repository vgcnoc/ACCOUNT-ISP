<?php
declare(strict_types=1);

namespace App\Accounting;

use DateTimeImmutable;

final class Statements
{
    public const MAIN = ['income', 'balance', 'equity', 'cashflow'];

    public function __construct(private readonly ReportData $reports) {}

    public function comparison(string $from, string $to, string $mode): array
    {
        $start = new DateTimeImmutable($from);
        $end = new DateTimeImmutable($to);
        if ($mode === 'year') {
            $lastYear = static function (DateTimeImmutable $date, bool $alignEnd = false): string {
                $month = $date->modify('first day of this month')->modify('-1 year');
                $day = $alignEnd && $date->format('d') === $date->format('t') ? $month->format('t') : min($date->format('d'), $month->format('t'));
                return $month->format('Y-m-').$day;
            };
            return [$lastYear($start), $lastYear($end, $start->format('d') === '01')];
        }
        $prior = $start->modify('-1 day');
        if ($start->format('d') === '01' && $end->format('d') === $end->format('t')) {
            $months = 12 * ((int) $end->format('Y') - (int) $start->format('Y')) + (int) $end->format('n') - (int) $start->format('n') + 1;
            $begin = $start->modify("-$months months");
        } else {
            $days = $start->diff($end)->days;
            $begin = $prior->modify("-$days days");
        }
        return [$begin->format('Y-m-d'), $prior->format('Y-m-d')];
    }

    public function prepare(Ledger $ledger, string $key, string $from, string $to, int $account, string $compare): array
    {
        $report = $this->reports->build($ledger, $key, $from, $to, $account);
        [$labels, $currency, $rows] = $report;
        $journals = $report[3] ?? [];
        $range = static fn ($a, $b) => $key === 'balance' || in_array($key, ['aging', 'payables', 'assets'], true)
            ? 'Per '.idDate($b) : idDate($a).' – '.idDate($b);
        $period = $range($from, $to);
        $comparison = '';
        if ($compare !== '' && in_array($key, self::MAIN, true)) {
            [$a, $b] = $this->comparison($from, $to, $compare);
            $comparison = $range($a, $b);
            $previous = $this->reports->build($ledger, $key, $a, $b, 0)[2];
            $labels = [$labels[0], $labels[1], 'Periode ini', 'Pembanding', 'Selisih'];
            $currency = [2, 3, 4];
            foreach ($rows as $index => &$row) {
                if (array_slice($previous[$index], 0, 3) !== array_slice($row, 0, 3)) throw new InputError('Struktur laporan berubah. Muat ulang laporan.');
                $before = $previous[$index][3];
                $row[] = $before;
                $row[] = $row[3] === null ? null : $row[3] - $before;
            }
            unset($row);
        }
        return compact('key', 'labels', 'currency', 'rows', 'journals', 'period', 'comparison');
    }
}
