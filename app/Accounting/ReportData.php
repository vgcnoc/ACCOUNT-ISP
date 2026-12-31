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
            case 'cashflow':
                return (new CashFlow($ledger))->report($from, $to);

            case 'flow_detail':
                $entries = (new CashFlow($ledger))->movements($from, $to);
                foreach ($entries as $entry) {
                    $rows[] = ['', $entry['date'], $entry['number'], $entry['description'],
                        CashFlow::GROUPS[$entry['category']] ?? 'Perlu ditinjau', $entry['net']];
                }
                $rows[] = ['total', '', '', 'Perubahan saldo', '', array_sum(array_column($entries, 'net'))];
                return [['Tanggal', 'Jurnal', 'Keterangan', 'Klasifikasi', 'Nominal'], [4], $rows, array_column($entries, 'id', 'number')];

            case 'equity':
                $opening = $profit = $change = 0;
                $priorDate = (new DateTimeImmutable($from))->modify('-1 day')->format('Y-m-d');
                foreach ($ledger->balance($priorDate) as $line) {
                    if (in_array($line['type'], ['equity', 'revenue', 'expense'], true)) $opening += $line['credit'] - $line['debit'];
                }
                $rows[] = ['subtotal', '', 'Ekuitas awal', $opening];
                $rows[] = ['group', '', 'Mutasi akun ekuitas', null];
                foreach ($ledger->balance($to, $from) as $line) {
                    $net = $line['credit'] - $line['debit'];
                    if ($line['type'] === 'equity') {
                        $rows[] = ['', $line['code'], $line['name'], $net];
                        $change += $net;
                    }
                    if (in_array($line['type'], ['revenue', 'expense'], true)) $profit += $net;
                }
                $rows[] = ['subtotal', '', 'Total mutasi langsung', $change];
                $rows[] = ['', '', 'Laba (rugi) bersih periode berjalan', $profit];
                $rows[] = ['total', '', 'Ekuitas akhir', $opening + $change + $profit];
                return [['Kode', 'Komponen', 'Nominal'], [2], $rows];

            case 'income':
                $accounts = $ledger->balance($to, $from);
                $totals = [];
                $disposal = 0;
                foreach (['revenue' => 'Pendapatan', 'expense' => 'Beban'] as $group => $label) {
                    $sum = 0;
                    $rows[] = ['group', '', $label, null];
                    foreach ($accounts as $row) {
                        if ($row['type'] !== $group) continue;
                        if ($row['system_key'] === 'asset_disposal') {
                            $disposal = $row['credit'] - $row['debit'];
                            continue;
                        }
                        $value = $group === 'revenue' ? $row['credit'] - $row['debit'] : $row['debit'] - $row['credit'];
                        $rows[] = ['', $row['code'], $row['name'], $value];
                        $sum += $value;
                    }
                    $rows[] = ['subtotal', '', 'Total ' . strtolower($label), $sum];
                    $totals[$group] = $sum;
                }
                $rows[] = ['subtotal', '', 'Laba (rugi) pelepasan aset tetap', $disposal];
                $rows[] = ['total', '', 'Laba (rugi) bersih', $totals['revenue'] - $totals['expense'] + $disposal];
                return [['Kode', 'Akun', 'Nominal'], [2], $rows];

            case 'balance':
                $accounts = $ledger->balance($to);
                $earnings = $priorEarnings = 0;
                $yearStart = substr($to, 0, 4).'-01-01';
                $priorEnd = (new DateTimeImmutable($yearStart))->modify('-1 day')->format('Y-m-d');
                foreach ($ledger->balance($priorEnd) as $row) {
                    if (in_array($row['type'], ['revenue', 'expense'], true)) $priorEarnings += $row['credit'] - $row['debit'];
                }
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
                        $rows[] = ['', '', 'Akumulasi hasil tahun sebelumnya', $priorEarnings];
                        $rows[] = ['', '', 'Laba (rugi) tahun berjalan', $earnings - $priorEarnings];
                        $sum += $earnings;
                    }
                    $rows[] = ['subtotal', '', 'Total ' . strtolower($label), $sum];
                    $totals[$group] = $sum;
                }
                $rows[] = ['total', '', 'Total liabilitas dan ekuitas', $totals['liability'] + $totals['equity']];
                $rows[] = ['subtotal', '', 'Selisih neraca', $totals['asset'] - $totals['liability'] - $totals['equity']];
                return [['Kode', 'Akun', 'Saldo'], [2], $rows];

            case 'trial':
                $dayBefore = (new DateTimeImmutable($from))->modify('-1 day')->format('Y-m-d');
                $openings = array_column($ledger->balance($dayBefore), null, 'id');
                $totals = [0, 0, 0, 0, 0, 0];
                foreach ($ledger->balance($to, $from) as $row) {
                    $opening = $openings[$row['id']]['debit'] - $openings[$row['id']]['credit'];
                    $closing = $opening + $row['debit'] - $row['credit'];
                    $amounts = [max($opening, 0), max(-$opening, 0), $row['debit'], $row['credit'], max($closing, 0), max(-$closing, 0)];
                    $rows[] = ['', $row['code'], $row['name'], ...$amounts];
                    foreach ($amounts as $index => $amount) $totals[$index] += $amount;
                }
                $rows[] = ['total', '', 'Total', ...$totals];
                return [['Kode', 'Akun', 'Awal debit', 'Awal kredit', 'Mutasi debit', 'Mutasi kredit', 'Akhir debit', 'Akhir kredit'], [2,3,4,5,6,7], $rows];

            case 'ledger':
                $selected = $ledger->requireRow('SELECT * FROM accounts WHERE id=?', [$account]);
                $sign = in_array($selected['type'], ['asset', 'expense'], true) ? 1 : -1;
                $opening = $sign * (int) $ledger->scalar('SELECT COALESCE(SUM(l.debit-l.credit),0) FROM journal_lines l JOIN journals j ON j.id=l.journal_id WHERE l.account_id=? AND j.date<?', [$account, $from]);
                $rows[] = ['subtotal', '', '', 'Saldo awal', null, null, $opening];
                $movements = $ledger->all('SELECT j.id,j.date,j.number,j.description,l.debit,l.credit FROM journal_lines l JOIN journals j ON j.id=l.journal_id WHERE l.account_id=? AND j.date BETWEEN ? AND ? ORDER BY j.date,j.id,l.id', [$account, $from, $to]);
                $balance = $opening;
                $debits = $credits = 0;
                foreach ($movements as $row) {
                    $balance += $sign * ($row['debit'] - $row['credit']);
                    $debits += $row['debit'];
                    $credits += $row['credit'];
                    $rows[] = ['', $row['date'], $row['number'], $row['description'], $row['debit'], $row['credit'], $balance];
                }
                $rows[] = ['total', '', '', 'Saldo akhir', $debits, $credits, $balance];
                return [['Tanggal', 'Jurnal', 'Keterangan', 'Debit', 'Kredit', 'Saldo'], [3,4,5], $rows, array_column($movements, 'id', 'number')];

            case 'cash':
                if ($account > 0) $ledger->cash($account);
                $conditions = $account > 0 ? 'a.cash=1 AND a.id=?' : 'a.cash=1';
                $args = $account > 0 ? [$account] : [];
                $opening = (int) $ledger->scalar("SELECT COALESCE(SUM(l.debit-l.credit),0) FROM journal_lines l JOIN accounts a ON a.id=l.account_id JOIN journals j ON j.id=l.journal_id WHERE $conditions AND j.date<?", [...$args, $from]);
                $rows[] = ['subtotal', '', '', 'Saldo awal kas dan bank', null, null, $opening];
                $movements = $ledger->all("SELECT j.id,j.date,j.number,j.description,SUM(l.debit-l.credit) net FROM journal_lines l JOIN accounts a ON a.id=l.account_id JOIN journals j ON j.id=l.journal_id WHERE $conditions AND j.date BETWEEN ? AND ? GROUP BY j.id HAVING SUM(l.debit-l.credit)<>0 ORDER BY j.date,j.id", [...$args, $from, $to]);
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
                return [['Tanggal', 'Jurnal', 'Keterangan', 'Kas masuk', 'Kas keluar', 'Saldo'], [3,4,5], $rows, array_column($movements, 'id', 'number')];

            case 'assets':
                $totals = [0, 0, 0];
                foreach ((new FixedAssets($ledger))->rows($to) as $asset) {
                    if (in_array($asset['status'], ['disposed', 'void'], true)) continue;
                    $amounts = [$asset['cost'], $asset['accumulated'], $asset['book_value']];
                    $rows[] = ['', $asset['code'], $asset['name'], FixedAssets::CATEGORIES[$asset['category']], $asset['acquired_on'], ...$amounts];
                    foreach ($amounts as $index => $amount) $totals[$index] += $amount;
                }
                $rows[] = ['total', '', 'Total aset dalam register', '', '', ...$totals];
                return [['Kode', 'Aset', 'Kategori', 'Diperoleh', 'Harga perolehan', 'Akumulasi penyusutan', 'Nilai buku'], [4,5,6], $rows];

            case 'depreciation':
                $movements = $ledger->all("SELECT j.id,j.date,j.number,a.code,a.name,p.amount,
                    CASE WHEN j.reversal_of IS NULL THEN p.amount ELSE -p.amount END net
                    FROM asset_depreciation p JOIN fixed_assets a ON a.id=p.asset_id
                    JOIN journals j ON j.id=p.journal_id OR j.reversal_of=p.journal_id
                    WHERE j.date BETWEEN ? AND ? ORDER BY j.date,j.id", [$from, $to]);
                foreach ($movements as $row) {
                    $rows[] = ['', $row['date'], $row['number'], $row['code'], $row['name'], $row['net']];
                }
                $rows[] = ['total', '', '', '', 'Penyusutan bersih', array_sum(array_column($movements, 'net'))];
                return [['Tanggal', 'Jurnal', 'Kode aset', 'Nama aset', 'Nominal'], [4], $rows, array_column($movements, 'id', 'number')];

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
