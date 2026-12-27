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

    $screens = [
        'dashboard' => '/',
        'invoices' => '/tagihan', 'invoice_new' => '/tagihan/baru', 'recurring' => '/tagihan/bulanan', 'invoice' => '/tagihan/{id}',
        'customers' => '/pelanggan', 'customer_edit' => '/pelanggan/ubah/{id?}', 'customer' => '/pelanggan/{id}',
        'plans' => '/paket', 'plan_edit' => '/paket/ubah/{id?}',
        'expenses' => '/pengeluaran', 'expense_new' => '/pengeluaran/baru', 'expense' => '/pengeluaran/{id}',
        'journals' => '/jurnal', 'journal_new' => '/jurnal/baru', 'journal' => '/jurnal/{id}',
        'accounts' => '/akun', 'account_new' => '/akun/baru', 'settings' => '/pengaturan',
    ];
    foreach ($screens as $name => $path) {
        Route::get($path, ScreenController::class)->whereNumber('id')->defaults('screen', $name)->name($name);
    }

    $operations = [
        'save_customer' => '/pelanggan', 'add_subscription' => '/pelanggan/{id}/langganan', 'end_subscription' => '/langganan/{id}/akhir',
        'save_plan' => '/paket', 'new_invoice' => '/tagihan', 'recurring' => '/tagihan/bulanan', 'receive' => '/tagihan/{id}/pembayaran',
        'new_expense' => '/pengeluaran', 'settle' => '/pengeluaran/{id}/pembayaran', 'void' => '/pembalikan',
        'manual_journal' => '/jurnal', 'reverse_journal' => '/jurnal/{id}/pembalikan', 'add_account' => '/akun',
        'save_company' => '/pengaturan/perusahaan', 'lock_period' => '/pengaturan/periode', 'add_user' => '/pengaturan/pengguna',
        'toggle_user' => '/pengaturan/pengguna/{id}/status', 'change_password' => '/pengaturan/kata-sandi',
    ];
    foreach ($operations as $operation => $path) {
        Route::post($path, AccountingController::class)->whereNumber('id')->defaults('operation', $operation)->name('write.'.$operation)->block();
    }
});
