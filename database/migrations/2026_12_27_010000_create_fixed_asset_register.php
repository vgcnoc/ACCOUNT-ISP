<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE fixed_assets (
                id INTEGER PRIMARY KEY, code TEXT NOT NULL UNIQUE, name TEXT NOT NULL, category TEXT NOT NULL,
                location TEXT NOT NULL, reference TEXT NOT NULL, acquired_on TEXT NOT NULL, recognized_on TEXT NOT NULL,
                in_service_on TEXT NOT NULL, depreciation_start TEXT NOT NULL,
                cost INTEGER NOT NULL CHECK(cost > 0), residual INTEGER NOT NULL CHECK(residual BETWEEN 0 AND cost),
                opening_depreciation INTEGER NOT NULL CHECK(opening_depreciation BETWEEN 0 AND cost-residual),
                useful_months INTEGER NOT NULL CHECK(useful_months BETWEEN 1 AND 480),
                expense_id INTEGER REFERENCES expenses(id), acquisition_journal_id INTEGER REFERENCES journals(id),
                void_date TEXT, CHECK(recognized_on >= acquired_on), CHECK(in_service_on >= acquired_on)
            );
            CREATE UNIQUE INDEX asset_expense_active ON fixed_assets(expense_id) WHERE void_date IS NULL;
            CREATE INDEX asset_recognized_on ON fixed_assets(recognized_on, id);

            CREATE TABLE asset_disposals (
                id INTEGER PRIMARY KEY, asset_id INTEGER NOT NULL REFERENCES fixed_assets(id), date TEXT NOT NULL,
                proceeds INTEGER NOT NULL CHECK(proceeds >= 0), cash_account_id INTEGER REFERENCES accounts(id),
                accumulated INTEGER NOT NULL DEFAULT 0 CHECK(accumulated >= 0), reason TEXT NOT NULL,
                journal_id INTEGER UNIQUE REFERENCES journals(id), void_date TEXT,
                CHECK((proceeds=0 AND cash_account_id IS NULL) OR (proceeds>0 AND cash_account_id IS NOT NULL))
            );
            CREATE UNIQUE INDEX asset_disposal_active ON asset_disposals(asset_id) WHERE void_date IS NULL;
            CREATE INDEX asset_disposal_history ON asset_disposals(asset_id, date);

            CREATE TABLE asset_depreciation (
                id INTEGER PRIMARY KEY, asset_id INTEGER NOT NULL REFERENCES fixed_assets(id), billing_month TEXT NOT NULL,
                through_date TEXT NOT NULL, date TEXT NOT NULL, amount INTEGER NOT NULL CHECK(amount > 0),
                disposal_id INTEGER REFERENCES asset_disposals(id), journal_id INTEGER UNIQUE REFERENCES journals(id), void_date TEXT
            );
            CREATE UNIQUE INDEX asset_depreciation_month_active ON asset_depreciation(asset_id, billing_month) WHERE void_date IS NULL;
            CREATE INDEX asset_depreciation_history ON asset_depreciation(asset_id, date);
            SQL);

        foreach (['1500' => 'fixed_asset', '1510' => 'accumulated_depreciation', '5500' => 'depreciation_expense', '3200' => 'opening_equity'] as $code => $key) {
            DB::table('accounts')->where('code', $code)->update(['system_key' => $key]);
        }

        $code = 5600;
        while (DB::table('accounts')->where('code', (string) $code)->exists()) {
            $code++;
        }
        DB::table('accounts')->insert(['code' => (string) $code, 'name' => 'Rugi (laba) pelepasan aset tetap', 'type' => 'expense', 'system_key' => 'asset_disposal']);
    }

    public function down(): void
    {
        if (DB::table('fixed_assets')->exists()) {
            throw new RuntimeException('Register aset berisi transaksi yang terhubung ke jurnal.');
        }
        DB::getSchemaBuilder()->drop('asset_depreciation');
        DB::getSchemaBuilder()->drop('asset_disposals');
        DB::getSchemaBuilder()->drop('fixed_assets');
        DB::table('accounts')->whereIn('system_key', ['fixed_asset', 'accumulated_depreciation', 'depreciation_expense', 'opening_equity', 'asset_disposal'])->update(['system_key' => null]);
    }
};
