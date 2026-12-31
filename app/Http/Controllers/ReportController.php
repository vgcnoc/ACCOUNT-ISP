<?php

namespace App\Http\Controllers;

use App\Accounting\InputError;
use App\Accounting\Statements;
use App\Accounting\Workspace;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ReportController
{
    public function __invoke(Request $request, Statements $reports): View|StreamedResponse
    {
        $workspace = $request->attributes->get(Workspace::class);
        $ledger = $workspace->ledger;
        $type = $request->routeIs('ledger_page') ? 'ledger' : queryText('type', 'income');
        if (!isset(reportNames()[$type])) $type = 'income';
        $periodReport = in_array($type, ['package', 'income', 'equity', 'cashflow', 'flow_detail', 'trial', 'ledger', 'cash', 'depreciation'], true);
        $to = min(day(queryText('to', bookDate())), bookDate());
        $startOfMonth = substr($to, 0, 7).'-01';
        $from = day(queryText('from', $startOfMonth));
        if (!$periodReport && ($from > $to || $type === 'balance')) $from = $startOfMonth;
        if ($from > $to) throw new InputError('Tanggal mulai laporan harus sebelum atau sama dengan tanggal akhir.');
        $account = match ($type) {
            'ledger' => whole(queryText('account', (string) $ledger->system('bank'))),
            'cash' => whole(queryText('account', '0'), 0),
            default => 0,
        };
        $comparable = $type === 'package' || in_array($type, Statements::MAIN, true);
        $compare = $comparable && in_array(queryText('compare'), ['previous', 'year'], true) ? queryText('compare') : '';
        $params = compact('type', 'from', 'to', 'account', 'compare');
        $keys = $type === 'package' ? Statements::MAIN : [$type];
        $documents = $ledger->atomic(fn () => array_map(
            fn ($key) => $reports->prepare($ledger, $key, $from, $to, $account, $compare), $keys
        ));
        $company = $ledger->setting('company', config('app.name'));
        $notes = $ledger->setting('notes.'.$from.'.'.$to);
        $accountOptions = match ($type) {
            'ledger' => fieldOptions($ledger->all("SELECT id,code || ' · ' || name name FROM accounts ORDER BY code")),
            'cash' => [0 => 'Gabungan kas dan bank'] + array_column($ledger->all('SELECT id,name FROM accounts WHERE cash=1 ORDER BY code'), 'name', 'id'),
            default => [],
        };
        $reportRoute = $type === 'ledger' ? 'ledger_page' : 'reports';
        $accountName = $accountOptions[$account] ?? '';
        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($documents, $company, $notes, $type): void {
                $stream = fopen('php://output', 'wb');
                fwrite($stream, "\xEF\xBB\xBF");
                $write = static function (array $row) use ($stream): void {
                    $cells = array_map(static function ($value) {
                        return is_string($value) && preg_match('/^[\s\x00-\x1f]*[=+\-@]/u', $value) ? "'".$value : $value;
                    }, $row);
                    fputcsv($stream, $cells, ',', '"', '');
                };
                foreach ($documents as $document) {
                    if ($type === 'package' || $document['comparison']) {
                        $write([$company, reportNames()[$document['key']], $document['period'], $document['comparison']]);
                    }
                    $write($document['labels']);
                    foreach ($document['rows'] as $row) $write(array_slice($row, 1));
                }
                if ($type === 'package' && $notes !== '') $write(['Catatan atas laporan keuangan', $notes]);
                fclose($stream);
            }, "neraca-$type-$from-$to.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
        }
        $accountsByCode = array_column($ledger->all('SELECT id,code FROM accounts'), 'id', 'code');
        return ScreenController::page($workspace, $reportRoute, compact('type', 'periodReport', 'from', 'to', 'account',
            'params', 'accountOptions', 'reportRoute', 'accountName', 'accountsByCode', 'company', 'notes',
            'documents', 'compare', 'comparable'));
    }
}
