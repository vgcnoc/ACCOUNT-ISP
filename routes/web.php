<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScreenController;
use Illuminate\Support\Facades\Route;

Route::get('/masuk', [AuthController::class, 'login'])->name('login');
Route::post('/masuk', [AuthController::class, 'authenticate'])->name('login.store')->block();
Route::get('/mulai', [AuthController::class, 'setup'])->name('setup');
Route::post('/mulai', [AuthController::class, 'registerOwner'])->name('setup.store')->block();
Route::post('/keluar', [AuthController::class, 'logout'])->name('logout')->block();

Route::middleware('auth.session')->group(function (): void {
    Route::get('/laporan', ReportController::class)->name('reports');
    Route::get('/buku-besar', ReportController::class)->name('ledger_page');

    $screens = [
        'record' => '/kelola/{id}',
        'dashboard' => '/', 'review' => '/tutup-periode', 'opening' => '/saldo-awal',
        'invoices' => '/tagihan', 'invoice_new' => '/tagihan/baru', 'recurring' => '/tagihan/bulanan', 'invoice' => '/tagihan/{id}',
        'customers' => '/pelanggan', 'customer_edit' => '/pelanggan/ubah/{id?}', 'customer' => '/pelanggan/{id}',
        'plans' => '/paket', 'plan_edit' => '/paket/ubah/{id?}',
        'expenses' => '/pengeluaran', 'expense_new' => '/pengeluaran/baru', 'expense' => '/pengeluaran/{id}',
        'journals' => '/jurnal', 'journal_new' => '/jurnal/baru', 'journal' => '/jurnal/{id}',
        'accounts' => '/akun', 'account_new' => '/akun/baru', 'settings' => '/pengaturan',
        'assets' => '/aset', 'asset_new' => '/aset/baru', 'depreciation' => '/aset/penyusutan', 'asset' => '/aset/{id}',
        'cash_book' => '/kas-bank', 'cash_transfer' => '/kas-bank/transfer', 'cash_transfer_detail' => '/kas-bank/transfer/{id}',
        'reconcile' => '/kas-bank/rekonsiliasi', 'reconciliation' => '/kas-bank/rekonsiliasi/{id}',
    ];
    foreach ($screens as $name => $path) {
        Route::get($path, ScreenController::class)->whereNumber('id')->defaults('screen', $name)->name($name);
    }

    $operations = [
        'manage_record' => '/kelola/{id}',
        'classify_flow' => '/jurnal/{id}/arus-kas', 'close_month' => '/tutup-periode', 'opening_document' => '/saldo-awal', 'save_notes' => '/laporan/catatan',
        'save_customer' => '/pelanggan', 'add_subscription' => '/pelanggan/{id}/langganan', 'end_subscription' => '/langganan/{id}/akhir',
        'save_plan' => '/paket', 'new_invoice' => '/tagihan', 'recurring' => '/tagihan/bulanan', 'receive' => '/tagihan/{id}/pembayaran',
        'new_expense' => '/pengeluaran', 'settle' => '/pengeluaran/{id}/pembayaran', 'void' => '/pembalikan',
        'manual_journal' => '/jurnal', 'reverse_journal' => '/jurnal/{id}/pembalikan', 'add_account' => '/akun',
        'save_company' => '/pengaturan/perusahaan', 'lock_period' => '/pengaturan/periode', 'add_user' => '/pengaturan/pengguna',
        'toggle_user' => '/pengaturan/pengguna/{id}/status', 'change_password' => '/pengaturan/kata-sandi',
        'register_asset' => '/aset', 'update_asset_profile' => '/aset/{id}/identitas',
        'post_depreciation' => '/aset/penyusutan', 'dispose_asset' => '/aset/{id}/pelepasan',
        'reverse_depreciation' => '/aset/{id}/pembalik-penyusutan', 'reverse_disposal' => '/aset/{id}/pembalik-pelepasan',
        'cancel_asset' => '/aset/{id}/pembatalan', 'cash_transfer' => '/kas-bank/transfer',
        'reverse_cash_transfer' => '/kas-bank/transfer/{id}/pembalikan', 'reconcile_cash' => '/kas-bank/rekonsiliasi',
        'reopen_reconciliation' => '/kas-bank/rekonsiliasi/{id}/buka-kembali',
    ];
    foreach ($operations as $operation => $path) {
        Route::post($path, AccountingController::class)->whereNumber('id')->defaults('operation', $operation)->name('write.'.$operation)->block();
    }
});
