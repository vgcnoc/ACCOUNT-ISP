<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(file_get_contents(database_path('schema/accounting.sql')));

        foreach ([
                ['1100', 'Kas Operasional', 'asset', 'cash', 1],
                ['1110', 'Bank Operasional', 'asset', 'bank', 1],
                ['1200', 'Piutang Pelanggan', 'asset', 'receivable', 0],
                ['1300', 'Persediaan Perangkat', 'asset', null, 0],
                ['1500', 'Aset Tetap Jaringan', 'asset', null, 0],
                ['1510', 'Akumulasi Penyusutan', 'asset', null, 0],
                ['2100', 'Utang Usaha', 'liability', 'payable', 0],
                ['2200', 'Utang Pajak Keluaran', 'liability', 'tax', 0],
                ['3100', 'Modal Pemilik', 'equity', 'capital', 0],
                ['3200', 'Saldo Laba', 'equity', null, 0],
                ['4100', 'Pendapatan Layanan Internet', 'revenue', 'service', 0],
                ['4200', 'Pendapatan Lainnya', 'revenue', null, 0],
                ['5100', 'Beban Bandwidth & Upstream', 'expense', null, 0],
                ['5200', 'Beban Gaji & Honor', 'expense', null, 0],
                ['5300', 'Beban Pemeliharaan Jaringan', 'expense', null, 0],
                ['5400', 'Beban Sewa & Utilitas', 'expense', null, 0],
                ['5500', 'Beban Penyusutan', 'expense', null, 0],
                ['5900', 'Beban Administrasi & Umum', 'expense', null, 0],
            ] as [$code, $name, $type, $systemKey, $cash]) {
            DB::table('accounts')->insertOrIgnore([
                'code' => $code, 'name' => $name, 'type' => $type, 'system_key' => $systemKey, 'cash' => $cash,
            ]);
        }
    }

    public function down(): void
    {
        foreach ([
            'journal_lines', 'journals', 'expense_payments', 'expenses', 'payments', 'invoice_items',
            'invoices', 'subscriptions', 'plans', 'customers', 'accounts', 'audit_log', 'users',
            'login_limits', 'sequences', 'settings',
        ] as $table) {
            DB::getSchemaBuilder()->dropIfExists($table);
        }
    }
};
