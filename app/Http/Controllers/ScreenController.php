<?php

namespace App\Http\Controllers;

use App\Accounting\Workspace;
use App\Http\ScreenData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ScreenController
{
    public const TITLES = [
        'record' => 'Kelola data',
        'dashboard' => 'Ringkasan', 'review' => 'Tutup periode', 'opening' => 'Saldo awal', 'customers' => 'Pelanggan', 'customer' => 'Pelanggan', 'customer_edit' => 'Pelanggan',
        'plans' => 'Paket layanan', 'plan_edit' => 'Paket layanan', 'invoices' => 'Tagihan pelanggan',
        'invoice' => 'Tagihan pelanggan', 'invoice_new' => 'Tagihan pelanggan', 'recurring' => 'Penagihan bulanan',
        'expenses' => 'Pengeluaran', 'expense_new' => 'Pengeluaran', 'expense' => 'Pengeluaran',
        'journals' => 'Jurnal umum', 'journal_new' => 'Jurnal umum', 'journal' => 'Jurnal umum',
        'accounts' => 'Bagan akun', 'account_new' => 'Bagan akun', 'reports' => 'Laporan keuangan', 'settings' => 'Pengaturan',
        'assets' => 'Aset tetap', 'asset' => 'Aset tetap', 'asset_new' => 'Aset tetap', 'depreciation' => 'Penyusutan aset',
        'ledger_page' => 'Buku besar', 'cash_book' => 'Kas dan bank', 'cash_transfer' => 'Kas dan bank', 'cash_transfer_detail' => 'Kas dan bank',
        'reconcile' => 'Rekonsiliasi kas', 'reconciliation' => 'Rekonsiliasi kas',
    ];

    public function __invoke(Request $request, ScreenData $data): View|RedirectResponse
    {
        $workspace = $request->attributes->get(Workspace::class);
        $screen = $request->route('screen');
        $legacy = queryText('page');
        if ($screen === 'dashboard' && in_array($legacy, [...array_keys(self::TITLES), 'login', 'setup'], true)) {
            $parameters = array_filter($request->only(['id', 'customer', 'month', 'q', 'status', 'p', 'type', 'from', 'to', 'account', 'print', 'export']), 'is_scalar');
            if (!in_array($legacy, ['record', 'invoice', 'customer', 'expense', 'journal', 'asset', 'cash_transfer_detail', 'reconciliation'], true) || (int) ($parameters['id'] ?? 0) > 0) {
                return redirect()->route($legacy, $parameters);
            }
        }
        $canWrite = $workspace->can('write-accounting');
        $id = (int) $request->route('id', 0);
        if ($screen === 'record' && queryText('kind') === 'user' && (!$workspace->can('manage-workspace') || $workspace->demo)) abort(403);
        $writable = ['record', 'opening', 'customer_edit', 'plan_edit', 'invoice_new', 'recurring', 'expense_new', 'journal_new', 'account_new', 'asset_new', 'cash_transfer', 'reconcile'];
        if (in_array($screen, $writable, true) && !$canWrite) {
            return redirect()->route('dashboard')->with('error', 'Akun ini hanya dapat melihat data dan laporan.');
        }

        return self::page($workspace, $screen, $data->for($screen, $workspace->ledger, $id) + [
            'id' => $id, 'print' => $screen === 'invoice' && $request->query('print') === '1',
        ]);
    }

    public static function page(Workspace $workspace, string $screen, array $data): View
    {
        return view('workspace', $data + [
            'ledger' => $workspace->ledger,
            'user' => $workspace->user,
            'canWrite' => $workspace->can('write-accounting'),
            'owner' => $workspace->can('manage-workspace'),
            'demo' => $workspace->demo,
            'screen' => $screen,
            'title' => self::TITLES[$screen],
            'print' => false,
        ]);
    }
}
