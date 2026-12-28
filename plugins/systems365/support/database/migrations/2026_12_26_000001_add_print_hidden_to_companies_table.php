<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Company details a company chooses to leave off its printed documents
 * (owner, 2026-12-26: "if the tax id exists, it should show on it or an
 * option of what to show"). Null means show every filled detail, so every
 * existing company prints exactly as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('companies', 'print_hidden')) {
            Schema::table('companies', function (Blueprint $table): void {
                $table->json('print_hidden')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('companies', 'print_hidden')) {
            Schema::table('companies', function (Blueprint $table): void {
                $table->dropColumn('print_hidden');
            });
        }
    }
};
