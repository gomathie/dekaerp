<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * companies.print_hidden was created as `json`. PostgreSQL has no equality
 * operator for `json`, so every `select distinct companies.*` (Filament
 * relationship selects, membership joins) failed with SQLSTATE 42883 once
 * the column existed and pages such as the invitation sign-up answered 500.
 * `jsonb` compares, and the stored values are unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasColumn('companies', 'print_hidden')) {
            return;
        }

        DB::statement('ALTER TABLE companies ALTER COLUMN print_hidden TYPE jsonb USING print_hidden::jsonb');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasColumn('companies', 'print_hidden')) {
            return;
        }

        DB::statement('ALTER TABLE companies ALTER COLUMN print_hidden TYPE json USING print_hidden::json');
    }
};
