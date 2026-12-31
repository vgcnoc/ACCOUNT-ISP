<?php
declare(strict_types=1);

namespace App\Http;

use App\Accounting\CashBook;
use App\Accounting\FixedAssets;
use App\Accounting\InputError;
use App\Accounting\Ledger;
use App\Accounting\RecordManager;
use App\Accounting\PeriodReview;
use DateTimeImmutable;

final class ScreenData
{
    public function for(string $screen, Ledger $ledger, int $id = 0): array
    {
        return match ($screen) {
            'record' => $this->record($ledger, $id),
            'invoices' => $this->invoicesPage($ledger),
            'invoice_new' => $this->invoiceNew($ledger),
            'invoice' => $this->invoiceDetail($ledger, $id),
            'customers' => $this->customersPage($ledger),
            'customer_edit' => $this->customerEdit($ledger, $id),
            'customer' => $this->customerDetail($ledger, $id),
            'plans' => $this->plansPage($ledger),
            'plan_edit' => $this->planEdit($ledger, $id),
            'expenses' => $this->expensesPage($ledger),
            'expense_new' => $this->expenseNew($ledger),
            'expense' => $this->expenseDetail($ledger, $id),
            'journals' => $this->journalsPage($ledger),
            'journal_new' => $this->journalNew($ledger),
            'journal' => $this->journalDetail($ledger, $id),
            'accounts' => ['rows' => $ledger->balance(bookDate())],
            'assets' => $this->assets($ledger),
            'asset_new' => $this->assetNew($ledger),
            'asset' => $this->asset($ledger, $id),
            'depreciation' => $this->depreciation($ledger),
            'cash_book' => ['transfers' => (new CashBook($ledger))->transfers(), 'reconciliations' => (new CashBook($ledger))->reconciliations()],
            'cash_transfer' => ['cashAccounts' => cashOptions($ledger)],
            'cash_transfer_detail' => ['transfer' => (new CashBook($ledger))->transfers($id)[0] ?? throw new InputError('Transfer tidak ditemukan.')],
            'reconcile' => $this->reconcile($ledger),
            'reconciliation' => $this->reconciliation($ledger, $id),
            'dashboard' => $this->dashboard($ledger),
            'review' => (new PeriodReview($ledger))->inspect(queryText('month', PeriodReview::latest())),
            default => [],
        };
    }

    private function record(Ledger $ledger, int $id): array
    {
        $state = (new RecordManager($ledger))->inspect(queryText('kind'), $id, queryText('mode', 'edit'));
        if ($state['delete'] || $state['blocked']) return $state;
        $row = $state['row'];
        return $state + match ($state['kind']) {
            'invoice' => ['customers' => $ledger->all('SELECT id,name FROM customers WHERE active=1 OR id=? ORDER BY name', [$row['customer_id']])],
            'expense' => $this->expenseNew($ledger),
            'subscription' => ['plans' => $ledger->all('SELECT id,name FROM plans WHERE active=1 OR id=? ORDER BY name', [$row['plan_id']])],
            'manual' => $this->journalNew($ledger),
            'reconciliation' => ['matches' => (new CashBook($ledger))->matchedLines($id),
                'available' => (new CashBook($ledger))->reconciliationPreview($row['account_id'], $row['date'])['lines']],
            default => [],
        };
    }

    private function invoicesPage(Ledger $ledger): array
    {
        $rows = array_values(array_filter($ledger->invoices(), static function (array $row): bool {
            return matchesSearch(queryText('q'), $row['number'], $row['customer'], $row['customer_code']) && (queryText('status') === '' || status($row)[0] === queryText('status'));
        }));
        [$rows, $current, $pages, $total, $perPage] = sliceRows($rows);
        return compact('rows', 'current', 'pages', 'total', 'perPage');
    }

    private function invoiceNew(Ledger $ledger): array
    {
        $customers = $ledger->all('SELECT id,name FROM customers WHERE active=1 ORDER BY name');
        return compact('customers');
    }

    private function invoiceDetail(Ledger $ledger, int $id): array
    {
        $row = $ledger->requireRow('SELECT i.*,c.name customer,c.email,c.address,COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.invoice_id=i.id AND p.void_date IS NULL),0) paid FROM invoices i JOIN customers c ON c.id=i.customer_id WHERE i.id=?', [$id]);
        $items = $ledger->all('SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY id', [$id]);
        $journal = $ledger->requireRow("SELECT id FROM journals WHERE source='invoice' AND source_id=?", [$id]);
        $payments = $ledger->all('SELECT p.*,a.name account FROM payments p JOIN accounts a ON a.id=p.cash_account_id WHERE p.invoice_id=? ORDER BY p.date DESC,p.id DESC', [$id]);
        return compact('row', 'items', 'journal', 'payments');
    }

    private function customersPage(Ledger $ledger): array
    {
        $rows = $ledger->all('SELECT c.*,(SELECT COUNT(*) FROM subscriptions s WHERE s.customer_id=c.id AND s.start_date<=? AND (s.end_date IS NULL OR s.end_date>=?)) services FROM customers c ORDER BY c.name', [bookDate(), bookDate()]);
        $rows = array_values(array_filter($rows, static fn($row) => matchesSearch(queryText('q'), $row['name'], $row['code'], $row['phone'], $row['area']) && (queryText('status') === '' || (string) $row['active'] === queryText('status'))));
        [$rows, $current, $pages, $total, $perPage] = sliceRows($rows);
        return compact('rows', 'current', 'pages', 'total', 'perPage');
    }

    private function customerEdit(Ledger $ledger, int $id): array
    {
        $row = $id ? $ledger->requireRow('SELECT * FROM customers WHERE id=?', [$id]) : ['name' => '', 'email' => '', 'phone' => '', 'address' => '', 'area' => '', 'active' => true];
        return compact('row');
    }

    private function customerDetail(Ledger $ledger, int $id): array
    {
        $row = $ledger->requireRow('SELECT * FROM customers WHERE id=?', [$id]);
        $subscriptions = $ledger->all('SELECT s.*,p.name plan FROM subscriptions s JOIN plans p ON p.id=s.plan_id WHERE s.customer_id=? ORDER BY s.start_date DESC,s.id DESC', [$id]);
        $plans = $ledger->all('SELECT id,name || \' · Rp \' || price AS name FROM plans WHERE active=1 ORDER BY name');
        return compact('row', 'subscriptions', 'plans');
    }

    private function plansPage(Ledger $ledger): array
    {
        $rows = $ledger->all('SELECT p.*,(SELECT COUNT(*) FROM subscriptions s WHERE s.plan_id=p.id AND s.start_date<=? AND (s.end_date IS NULL OR s.end_date>=?)) services FROM plans p ORDER BY p.name', [bookDate(), bookDate()]);
        return ['rows' => $rows];
    }

    private function planEdit(Ledger $ledger, int $id): array
    {
        $row = $id ? $ledger->requireRow('SELECT * FROM plans WHERE id=?', [$id]) : ['name' => '', 'speed' => '', 'price' => '', 'tax' => 0, 'active' => true];
        return compact('row');
    }

    private function expensesPage(Ledger $ledger): array
    {
        $rows = array_values(array_filter($ledger->expenses(), static fn($row) => matchesSearch(queryText('q'), $row['number'], $row['vendor'], $row['description']) && (queryText('status') === '' || status($row)[0] === queryText('status'))));
        [$rows, $current, $pages, $total, $perPage] = sliceRows($rows);
        return compact('rows', 'current', 'pages', 'total', 'perPage');
    }

    private function expenseNew(Ledger $ledger): array
    {
        $accounts = $ledger->all("SELECT id,code || ' · ' || name name FROM accounts WHERE cash=0 AND type IN ('expense','asset') AND COALESCE(system_key,'') NOT IN ('receivable','accumulated_depreciation') ORDER BY code");
        return compact('accounts');
    }

    private function expenseDetail(Ledger $ledger, int $id): array
    {
        $row = $ledger->requireRow('SELECT e.*,a.name account, ca.name cash_name, CASE WHEN e.cash_account_id IS NULL THEN COALESCE((SELECT SUM(amount) FROM expense_payments p WHERE p.expense_id=e.id AND p.void_date IS NULL),0) ELSE e.amount END paid FROM expenses e JOIN accounts a ON a.id=e.account_id LEFT JOIN accounts ca ON ca.id=e.cash_account_id WHERE e.id=?', [$id]);
        $journal = $ledger->requireRow("SELECT id,number FROM journals WHERE source='expense' AND source_id=?", [$id]);
        $remaining = $row['amount'] - $row['paid'];
        $payments = $ledger->all('SELECT p.*,a.name account FROM expense_payments p JOIN accounts a ON a.id=p.cash_account_id WHERE p.expense_id=? ORDER BY p.date DESC,p.id DESC', [$id]);
        $asset = $ledger->one('SELECT id,code FROM fixed_assets WHERE expense_id=? AND void_date IS NULL', [$id]);
        return compact('row', 'journal', 'remaining', 'payments', 'asset');
    }

    private function journalsPage(Ledger $ledger): array
    {
        $rows = $ledger->all('SELECT j.*, (SELECT id FROM journals r WHERE r.reversal_of=j.id) reversed_id,COALESCE(SUM(l.debit),0) total FROM journals j JOIN journal_lines l ON l.journal_id=j.id GROUP BY j.id ORDER BY j.date DESC,j.id DESC');
        $rows = array_values(array_filter($rows, static fn($row) => matchesSearch(queryText('q'), $row['number'], $row['description']) && (queryText('status') === '' || $row['source'] === queryText('status'))));
        [$rows, $current, $pages, $total, $perPage] = sliceRows($rows);
        return compact('rows', 'current', 'pages', 'total', 'perPage');
    }

    private function journalNew(Ledger $ledger): array
    {
        $accountOptions = fieldOptions($ledger->all("SELECT id,code || ' · ' || name name FROM accounts WHERE COALESCE(system_key,'') NOT IN ('receivable','payable') ORDER BY code"));
        return compact('accountOptions');
    }

    private function journalDetail(Ledger $ledger, int $id): array
    {
        $row = $ledger->requireRow('SELECT j.*,u.name author FROM journals j LEFT JOIN users u ON u.id=j.user_id WHERE j.id=?', [$id]);
        $lines = $ledger->all('SELECT l.*,a.code,a.name,a.cash FROM journal_lines l JOIN accounts a ON a.id=l.account_id WHERE l.journal_id=? ORDER BY l.id', [$id]);
        $reversed = $ledger->one('SELECT id,number FROM journals WHERE reversal_of=?', [$id]);
        $related = match ($row['source']) {
            'invoice' => ['invoice', $row['source_id']], 'expense' => ['expense', $row['source_id']],
            'payment' => ['invoice', $ledger->scalar('SELECT invoice_id FROM payments WHERE id=?', [$row['source_id']])],
            'expense_payment' => ['expense', $ledger->scalar('SELECT expense_id FROM expense_payments WHERE id=?', [$row['source_id']])],
            'asset_opening' => ['asset', $row['source_id']],
            'asset_depreciation' => ['asset', $ledger->scalar('SELECT asset_id FROM asset_depreciation WHERE id=?', [$row['source_id']])],
            'asset_disposal' => ['asset', $ledger->scalar('SELECT asset_id FROM asset_disposals WHERE id=?', [$row['source_id']])],
            'cash_transfer' => ['cash_transfer_detail', $row['source_id']],
            'reversal' => ['journal', $row['reversal_of']], default => null,
        };
        return compact('row', 'lines', 'reversed', 'related');
    }

    private function assets(Ledger $ledger): array
    {
        $all = (new FixedAssets($ledger))->rows(bookDate());
        $states = ['active' => 'Aktif', 'pending' => 'Belum digunakan', 'depreciated' => 'Selesai disusutkan', 'disposed' => 'Dilepas', 'void' => 'Dibatalkan'];
        $active = array_filter($all, static fn ($row) => !in_array($row['status'], ['disposed', 'void'], true));
        $summary = ['cost' => array_sum(array_column($active, 'cost')), 'depreciation' => array_sum(array_column($active, 'accumulated')),
            'value' => array_sum(array_column($active, 'book_value')), 'count' => count($active)];
        $search = queryText('q');
        $status = queryText('status');
        $filtered = array_values(array_filter($all, static fn ($row) => ($status === '' || $row['status'] === $status)
            && matchesSearch($search, $row['code'], $row['name'], $row['location'], $row['reference'], FixedAssets::CATEGORIES[$row['category']])));
        [$rows, $current, $pages, $total, $perPage] = sliceRows($filtered);
        return compact('rows', 'current', 'pages', 'total', 'perPage', 'states', 'summary');
    }

    private function assetNew(Ledger $ledger): array
    {
        $methods = ['cash' => 'Pembelian tunai', 'payable' => 'Pembelian kredit', 'existing' => 'Dari pengeluaran', 'opening' => 'Saldo awal'];
        $method = queryText('method', 'cash');
        if (!isset($methods[$method])) $method = 'cash';
        $expenses = $method === 'existing' ? (new FixedAssets($ledger))->eligibleExpenses() : [];
        return compact('methods', 'method', 'expenses');
    }

    private function asset(Ledger $ledger, int $id): array
    {
        $assets = new FixedAssets($ledger);
        $asset = $assets->rows(bookDate(), $id)[0] ?? throw new InputError('Aset tetap tidak ditemukan.');
        $history = $assets->history($id);
        $hasDepreciation = count(array_filter($history, static fn ($row) => $row['period'] !== null && $row['void_date'] === null)) > 0;
        return compact('asset', 'history', 'hasDepreciation');
    }

    private function depreciation(Ledger $ledger): array
    {
        $lastMonth = (new DateTimeImmutable(bookDate()))->modify('last day of previous month')->format('Y-m');
        if (bookDate() === date('Y-m-t')) $lastMonth = date('Y-m');
        $month = billingMonth(queryText('month', $lastMonth));
        $pending = (new FixedAssets($ledger))->runDepreciation($month, false);
        return compact('month', 'lastMonth', 'pending');
    }

    private function reconcile(Ledger $ledger): array
    {
        $account = whole(queryText('account', (string) $ledger->system('bank')));
        $date = day(queryText('date', bookDate()));
        return (new CashBook($ledger))->reconciliationPreview($account, $date) + compact('account', 'date');
    }

    private function reconciliation(Ledger $ledger, int $id): array
    {
        $cash = new CashBook($ledger);
        $record = $cash->reconciliations($id)[0] ?? throw new InputError('Rekonsiliasi tidak ditemukan.');
        return ['record' => $record, 'matches' => $cash->matchedLines($id)];
    }

    private function dashboard(Ledger $ledger): array
    {
        $selection = queryText('month', date('Y-m'));
        try {
            $selection = billingMonth($selection);
        } catch (InputError) {
            $selection = date('Y-m');
        }
        if ($selection > date('Y-m')) $selection = date('Y-m');
        $month = new DateTimeImmutable($selection . '-01');
        $end = min($month->format('Y-m-t'), bookDate());
        $period = $this->periodTotals($ledger, $month->format('Y-m-d'), $end);
        $previous = $month->modify('-1 month');
        $prior = $this->periodTotals($ledger, $previous->format('Y-m-d'), $previous->format('Y-m-t'));
        $labels = $revenue = $expense = [];
        for ($i = 5; $i >= 0; $i--) {
            $point = $month->modify("-$i months");
            $totals = $this->periodTotals($ledger, $point->format('Y-m-d'), min($point->format('Y-m-t'), bookDate()));
            $labels[] = idDate($point->format('Y-m-d'), 'tick');
            $revenue[] = $totals['revenue'];
            $expense[] = $totals['expense'];
        }
        $invoices = $ledger->invoices($end);
        $buckets = ['paid' => 0, 'open' => 0, 'late' => 0];
        $receivables = $outstanding = 0;
        foreach ($invoices as $invoice) {
            $state = status($invoice, $end)[0];
            if ($state === 'void') continue;
            $remaining = $invoice['total'] - $invoice['paid'];
            $receivables += $remaining;
            if ($remaining > 0) $outstanding++;
            if (str_starts_with($invoice['number'], 'SAP-') || $invoice['issue_date'] < $month->format('Y-m-d')) continue;
            $buckets['paid'] += $invoice['paid'];
            $buckets[$state === 'late' ? 'late' : 'open'] += $remaining;
        }
        $from = $month->format('Y-m-d');
        $balances = array_values(array_filter($ledger->balance($end), fn ($row) => $row['cash']));
        $cashTotal = array_sum(array_column($balances, 'debit')) - array_sum(array_column($balances, 'credit'));
        $cashIn = $cashOut = array_fill(0, 6, 0);
        $chartStart = $month->modify('-5 months');
        $months = [];
        for ($i = 0; $i < 6; $i++) $months[$chartStart->modify("+$i months")->format('Y-m')] = $i;
        foreach ($ledger->all("SELECT j.date, SUM(l.debit-l.credit) net FROM journal_lines l
            JOIN accounts a ON a.id=l.account_id AND a.cash=1 JOIN journals j ON j.id=l.journal_id
            WHERE j.date BETWEEN ? AND ? AND NOT EXISTS (
                SELECT 1 FROM journals r JOIN journals o ON o.id=r.reversal_of
                WHERE o.id=COALESCE(j.reversal_of,j.id) AND r.date=o.date
            ) GROUP BY j.id", [$chartStart->format('Y-m-d'), $end]) as $entry) {
            $index = $months[substr($entry['date'], 0, 7)];
            $cashIn[$index] += max(0, $entry['net']);
            $cashOut[$index] += max(0, -$entry['net']);
        }
        $total = array_sum($buckets);
        $latest = array_values(array_filter($invoices, static fn($row) => !str_starts_with($row['number'], 'SAP-') && $row['issue_date'] >= $month->format('Y-m-d')));
        return compact('from', 'cashTotal', 'balances', 'cashIn', 'cashOut', 'selection', 'month', 'end', 'labels', 'revenue', 'expense', 'buckets', 'receivables', 'outstanding', 'total', 'latest', 'period', 'prior');
    }

    private function periodTotals(Ledger $ledger, string $from, string $to): array
    {
        $period = ['revenue' => 0, 'expense' => 0, 'other' => 0];
        foreach ($ledger->balance($to, $from) as $row) {
            if ($row['type'] === 'revenue') $period['revenue'] += $row['credit'] - $row['debit'];
            if ($row['type'] === 'expense') {
                if ($row['system_key'] === 'asset_disposal') $period['other'] += $row['credit'] - $row['debit'];
                else $period['expense'] += $row['debit'] - $row['credit'];
            }
        }
        $period['profit'] = $period['revenue'] - $period['expense'] + $period['other'];
        return $period;
    }
}
