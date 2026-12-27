<?php
declare(strict_types=1);

namespace App\Accounting;

use DateTimeImmutable;

final class ReportData
{
    public function build(Ledger $ledger, string $type, string $from, string $to, int $account): array
    {
        $rows = [];
        switch ($type) {
            case 'income':
                $accounts = $ledger->balance($to, $from);
                $totals = [];
                foreach (['revenue' => 'Pendapatan', 'expense' => 'Beban'] as $group => $label) {
                    $sum = 0;
                    $rows[] = ['group', '', $label, null];
                    foreach ($accounts as $row) {
                        if ($row['type'] !== $group) continue;
                        $value = $group === 'revenue' ? $row['credit'] - $row['debit'] : $row['debit'] - $row['credit'];
                        $rows[] = ['', $row['code'], $row['name'], $value];
                        $sum += $value;
                    }
                    $rows[] = ['subtotal', '', 'Total ' . strtolower($label), $sum];
                    $totals[$group] = $sum;
                }
                $rows[] = ['total', '', 'Laba (rugi) bersih', $totals['revenue'] - $totals['expense']];
                return [['Kode', 'Akun', 'Nominal'], [2], $rows];

            case 'balance':
                $accounts = $ledger->balance($to);
                $earnings = 0;
                foreach ($accounts as $row) {
                    if (in_array($row['type'], ['revenue', 'expense'], true)) $earnings += $row['credit'] - $row['debit'];
                }
                $totals = [];
                foreach (['asset' => 'Aset', 'liability' => 'Liabilitas', 'equity' => 'Ekuitas'] as $group => $label) {
                    $sum = 0;
                    $rows[] = ['group', '', $label, null];
                    foreach ($accounts as $row) {
                        if ($row['type'] !== $group) continue;
                        $value = $group === 'asset' ? $row['debit'] - $row['credit'] : $row['credit'] - $row['debit'];
                        $rows[] = ['', $row['code'], $row['name'], $value];
                        $sum += $value;
                    }
                    if ($group === 'equity') {
                        $rows[] = ['', '', 'Laba (rugi) kumulatif belum ditutup', $earnings];
                        $sum += $earnings;
                    }
                    $rows[] = ['subtotal', '', 'Total ' . strtolower($label), $sum];
                    $totals[$group] = $sum;
                }
                $rows[] = ['total', '', 'Total liabilitas dan ekuitas', $totals['liability'] + $totals['equity']];
                $rows[] = ['subtotal', '', 'Selisih neraca', $totals['asset'] - $totals['liability'] - $totals['equity']];
                return [['Kode', 'Akun', 'Saldo'], [2], $rows];

            case 'trial':
                $debits = $credits = 0;
                foreach ($ledger->balance($to) as $row) {
                    $net = $row['debit'] - $row['credit'];
                    $rows[] = ['', $row['code'], $row['name'], max($net, 0), max(-$net, 0)];
                    $debits += max($net, 0);
                    $credits += max(-$net, 0);
                }
                $rows[] = ['total', '', 'Total', $debits, $credits];
                return [['Kode', 'Akun', 'Saldo debit', 'Saldo kredit'], [2,3], $rows];

            case 'ledger':
                $selected = $ledger->requireRow('SELECT * FROM accounts WHERE id=?', [$account]);
                $sign = in_array($selected['type'], ['asset', 'expense'], true) ? 1 : -1;
                $opening = $sign * (int) $ledger->scalar('SELECT COALESCE(SUM(l.debit-l.credit),0) FROM journal_lines l JOIN journals j ON j.id=l.journal_id WHERE l.account_id=? AND j.date<?', [$account, $from]);
                $rows[] = ['subtotal', '', '', 'Saldo awal', null, null, $opening];
                $movements = $ledger->all('SELECT j.date,j.number,j.description,l.debit,l.credit FROM journal_lines l JOIN journals j ON j.id=l.journal_id WHERE l.account_id=? AND j.date BETWEEN ? AND ? ORDER BY j.date,j.id,l.id', [$account, $from, $to]);
                $balance = $opening;
                $debits = $credits = 0;
                foreach ($movements as $row) {
                    $balance += $sign * ($row['debit'] - $row['credit']);
                    $debits += $row['debit'];
                    $credits += $row['credit'];
                    $rows[] = ['', $row['date'], $row['number'], $row['description'], $row['debit'], $row['credit'], $balance];
                }
                $rows[] = ['total', '', '', 'Saldo akhir', $debits, $credits, $balance];
                return [['Tanggal', 'Jurnal', 'Keterangan', 'Debit', 'Kredit', 'Saldo'], [3,4,5], $rows];

            case 'cash':
                $opening = (int) $ledger->scalar('SELECT COALESCE(SUM(l.debit-l.credit),0) FROM journal_lines l JOIN accounts a ON a.id=l.account_id JOIN journals j ON j.id=l.journal_id WHERE a.cash=1 AND j.date<?', [$from]);
                $rows[] = ['subtotal', '', '', 'Saldo awal kas dan bank', null, null, $opening];
                $movements = $ledger->all('SELECT j.date,j.number,j.description,SUM(l.debit-l.credit) net FROM journal_lines l JOIN accounts a ON a.id=l.account_id JOIN journals j ON j.id=l.journal_id WHERE a.cash=1 AND j.date BETWEEN ? AND ? GROUP BY j.id HAVING SUM(l.debit-l.credit)<>0 ORDER BY j.date,j.id', [$from, $to]);
                $balance = $opening;
                $ins = $outs = 0;
                foreach ($movements as $row) {
                    $in = max($row['net'], 0);
                    $out = max(-$row['net'], 0);
                    $balance += $row['net'];
                    $ins += $in;
                    $outs += $out;
                    $rows[] = ['', $row['date'], $row['number'], $row['description'], $in, $out, $balance];
                }
                $rows[] = ['total', '', '', 'Saldo akhir kas dan bank', $ins, $outs, $balance];
                return [['Tanggal', 'Jurnal', 'Keterangan', 'Kas masuk', 'Kas keluar', 'Saldo'], [3,4,5], $rows];

            case 'aging':
            case 'payables':
                $receivable = $type === 'aging';
                $documents = $receivable ? $ledger->invoices($to) : $ledger->expenses($to);
                $sum = [0, 0, 0, 0, 0, 0];
                foreach ($documents as $row) {
                    $amount = ($row['total'] ?? $row['amount']) - $row['paid'];
                    if (!$amount || ($row['void_date'] !== null && $row['void_date'] <= $to)) continue;
                    $days = (int) (new DateTimeImmutable($row['due_date']))->diff(new DateTimeImmutable($to))->format('%r%a');
                    $bucket = match (true) { $days <= 0 => 0, $days <= 30 => 1, $days <= 60 => 2, $days <= 90 => 3, default => 4 };
                    $values = [0,0,0,0,0,$amount];
                    $values[$bucket] = $amount;
                    $sum[$bucket] += $amount;
                    $sum[5] += $amount;
                    $rows[] = ['', $row['number'], $receivable ? $row['customer'] : $row['vendor'], $row['due_date'], ...$values];
                }
                $rows[] = ['total', '', 'Total', '', ...$sum];
                return [['Referensi', $receivable ? 'Pelanggan' : 'Pemasok', 'Jatuh tempo', 'Berjalan', '1–30 hari', '31–60 hari', '61–90 hari', '> 90 hari', 'Total'], [3,4,5,6,7,8], $rows];
        }
        throw new InputError('Laporan tidak ditemukan.');
    }
}
