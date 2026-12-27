<?php
declare(strict_types=1);

namespace App\Accounting;

use DateTimeImmutable;

final class DepreciationSchedule
{
    /** @return array<string,array{through:string,amount:int}> */
    public function through(array $asset, string $cutoff): array
    {
        $base = $asset['cost'] - $asset['residual'] - $asset['opening_depreciation'];
        if ($base === 0 || $cutoff < $asset['depreciation_start']) {
            return [];
        }

        $start = new DateTimeImmutable($asset['depreciation_start']);
        $month = $start->modify('first day of this month');
        $endMonth = $month->modify('+'.$asset['useful_months'].' months');
        $end = $endMonth->modify('+'.(min((int) $start->format('j'), (int) $endMonth->format('t')) - 1).' days');
        $usefulDays = $start->diff($end)->days;
        $lastDay = min(new DateTimeImmutable($cutoff), $end->modify('-1 day'));
        $scheduled = [];
        $previous = 0;

        for (; $month <= $lastDay; $month = $month->modify('first day of next month')) {
            $through = min($month->modify('last day of this month'), $lastDay);
            $elapsed = $start->diff($through->modify('+1 day'))->days;
            $target = intdiv($base * $elapsed + intdiv($usefulDays, 2), $usefulDays);
            if ($target > $previous) {
                $scheduled[$month->format('Y-m')] = ['through' => $through->format('Y-m-d'), 'amount' => $target - $previous];
            }
            $previous = $target;
        }
        return $scheduled;
    }
}
