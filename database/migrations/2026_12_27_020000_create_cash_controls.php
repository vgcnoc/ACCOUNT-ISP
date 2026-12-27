<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE cash_transfers (
                id INTEGER PRIMARY KEY, number TEXT NOT NULL UNIQUE, date TEXT NOT NULL,
                from_account_id INTEGER NOT NULL REFERENCES accounts(id), to_account_id INTEGER NOT NULL REFERENCES accounts(id),
                amount INTEGER NOT NULL CHECK(amount > 0), reference TEXT NOT NULL,
                journal_id INTEGER UNIQUE REFERENCES journals(id), void_date TEXT,
                CHECK(from_account_id<>to_account_id)
            );

            CREATE TABLE cash_reconciliations (
                id INTEGER PRIMARY KEY, number TEXT NOT NULL UNIQUE, account_id INTEGER NOT NULL REFERENCES accounts(id),
                date TEXT NOT NULL, opening_statement INTEGER NOT NULL, closing_statement INTEGER NOT NULL,
                book_balance INTEGER NOT NULL, notes TEXT NOT NULL, user_id INTEGER REFERENCES users(id),
                void_date TEXT, void_reason TEXT
            );
            CREATE UNIQUE INDEX cash_reconciliation_date ON cash_reconciliations(account_id,date) WHERE void_date IS NULL;

            CREATE TABLE cash_reconciliation_lines (
                reconciliation_id INTEGER NOT NULL REFERENCES cash_reconciliations(id),
                journal_line_id INTEGER NOT NULL REFERENCES journal_lines(id), released INTEGER NOT NULL DEFAULT 0,
                PRIMARY KEY(reconciliation_id,journal_line_id)
            );
            CREATE UNIQUE INDEX cash_reconciliation_line_active ON cash_reconciliation_lines(journal_line_id) WHERE released=0;
            SQL);
    }

    public function down(): void
    {
        if (DB::table('cash_transfers')->exists() || DB::table('cash_reconciliations')->exists()) {
            throw new RuntimeException('Transfer kas atau rekonsiliasi sudah memiliki riwayat transaksi.');
        }
        DB::getSchemaBuilder()->drop('cash_reconciliation_lines');
        DB::getSchemaBuilder()->drop('cash_reconciliations');
        DB::getSchemaBuilder()->drop('cash_transfers');
    }
};
