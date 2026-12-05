<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * UF-037 (upstream #1796): a yearly sequence kept one counter, so a document
 * dated in the previous year restarted it at 1 and the next document of the
 * new year restarted it again: duplicate numbers in January. Each period that
 * is not the current one keeps its own next number here.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('sequences', 'period_numbers')) {
            return;
        }

        Schema::table('sequences', function (Blueprint $table): void {
            $table->json('period_numbers')->nullable()->after('period_key');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('sequences', 'period_numbers')) {
            return;
        }

        Schema::table('sequences', function (Blueprint $table): void {
            $table->dropColumn('period_numbers');
        });
    }
};
