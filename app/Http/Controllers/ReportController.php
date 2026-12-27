<?php

namespace App\Http\Controllers;

use App\Accounting\InputError;
use App\Accounting\ReportData;
use App\Accounting\Workspace;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportController
{
    public function __invoke(Request $request, ReportData $reports): View|StreamedResponse
    {
        $workspace = $request->attributes->get(Workspace::class);
        $ledger = $workspace->ledger;
        $type = queryText('type', 'income');
        if (!isset(reportNames()[$type])) $type = 'income';
        $periodReport = in_array($type, ['income', 'ledger', 'cash'], true);
        $to = min(day(queryText('to', bookDate())), bookDate());
        $startOfMonth = substr($to, 0, 7).'-01';
        $from = $periodReport ? day(queryText('from', $startOfMonth)) : $startOfMonth;
        if ($from > $to) throw new InputError('Tanggal mulai laporan harus sebelum atau sama dengan tanggal akhir.');
        $account = $type === 'ledger' ? whole(queryText('account', (string) $ledger->system('bank'))) : 0;
        [$labels, $currency, $rows] = $reports->build($ledger, $type, $from, $to, $account);
        $params = ['type' => $type, 'from' => $from, 'to' => $to, 'account' => $account];

        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($labels, $rows): void {
                $stream = fopen('php://output', 'wb');
                fwrite($stream, "\xEF\xBB\xBF");
                fputcsv($stream, $labels, ',', '"', '');
                foreach ($rows as $row) {
                    array_shift($row);
                    $cells = array_map(static function ($value) {
                        return is_string($value) && preg_match('/^[\s\x00-\x1f]*[=+\-@]/u', $value) ? "'".$value : $value;
                    }, $row);
                    fputcsv($stream, $cells, ',', '"', '');
                }
                fclose($stream);
            }, "neraca-$type-$to.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $accountOptions = $type === 'ledger'
            ? fieldOptions($ledger->all("SELECT id,code || ' · ' || name name FROM accounts ORDER BY code")) : [];
        return ScreenController::page($workspace, 'reports', compact('type', 'periodReport', 'from', 'to', 'account', 'labels', 'currency', 'rows', 'params', 'accountOptions'));
    }
}
