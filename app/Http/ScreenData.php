<?php
declare(strict_types=1);

namespace App\Http;

use App\Accounting\InputError;
use App\Accounting\Ledger;
use DateTimeImmutable;

final class ScreenData
{
    public function for(string $screen, Ledger $ledger, int $id = 0): array
    {
        return match ($screen) {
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
            'dashboard' => $this->dashboard($ledger),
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
        $accounts = $ledger->all("SELECT id,code || ' · ' || name name FROM accounts WHERE cash=0 AND type IN ('expense','asset') AND COALESCE(system_key,'')<>'receivable' ORDER BY code");
        return compact('accounts');
    }

    private function expenseDetail(Ledger $ledger, int $id): array
    {
        $row = $ledger->requireRow('SELECT e.*,a.name account, ca.name cash_name, CASE WHEN e.cash_account_id IS NULL THEN COALESCE((SELECT SUM(amount) FROM expense_payments p WHERE p.expense_id=e.id AND p.void_date IS NULL),0) ELSE e.amount END paid FROM expenses e JOIN accounts a ON a.id=e.account_id LEFT JOIN accounts ca ON ca.id=e.cash_account_id WHERE e.id=?', [$id]);
        $journal = $ledger->requireRow("SELECT id,number FROM journals WHERE source='expense' AND source_id=?", [$id]);
        $remaining = $row['amount'] - $row['paid'];
        $payments = $ledger->all('SELECT p.*,a.name account FROM expense_payments p JOIN accounts a ON a.id=p.cash_account_id WHERE p.expense_id=? ORDER BY p.date DESC,p.id DESC', [$id]);
        return compact('row', 'journal', 'remaining', 'payments');
    }

    private function journalsPage(Ledger $ledger): array
    {
        $rows = $ledger->all('SELECT j.*,COALESCE(SUM(l.debit),0) total FROM journals j JOIN journal_lines l ON l.journal_id=j.id GROUP BY j.id ORDER BY j.date DESC,j.id DESC');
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
        $lines = $ledger->all('SELECT l.*,a.code,a.name FROM journal_lines l JOIN accounts a ON a.id=l.account_id WHERE l.journal_id=? ORDER BY l.id', [$id]);
        $reversed = $ledger->one('SELECT id,number FROM journals WHERE reversal_of=?', [$id]);
        $related = match ($row['source']) {
            'invoice' => ['invoice', $row['source_id']], 'expense' => ['expense', $row['source_id']],
            'payment' => ['invoice', $ledger->scalar('SELECT invoice_id FROM payments WHERE id=?', [$row['source_id']])],
            'expense_payment' => ['expense', $ledger->scalar('SELECT expense_id FROM expense_payments WHERE id=?', [$row['source_id']])],
            'reversal' => ['journal', $row['reversal_of']], default => null,
        };
        return compact('row', 'lines', 'reversed', 'related');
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
            if ($invoice['issue_date'] < $month->format('Y-m-d')) continue;
            $buckets['paid'] += $invoice['paid'];
            $buckets[$state === 'late' ? 'late' : 'open'] += $remaining;
        }
        $total = array_sum($buckets);
        $latest = array_values(array_filter($invoices, static fn($row) => $row['issue_date'] >= $month->format('Y-m-d')));
        return compact('selection', 'month', 'end', 'labels', 'revenue', 'expense', 'buckets', 'receivables', 'outstanding', 'total', 'latest', 'period', 'prior');
    }

    private function periodTotals(Ledger $ledger, string $from, string $to): array
    {
        $period = ['revenue' => 0, 'expense' => 0];
        foreach ($ledger->balance($to, $from) as $row) {
            if ($row['type'] === 'revenue') $period['revenue'] += $row['credit'] - $row['debit'];
            if ($row['type'] === 'expense') $period['expense'] += $row['debit'] - $row['credit'];
        }
        $period['profit'] = $period['revenue'] - $period['expense'];
        return $period;
    }
}
