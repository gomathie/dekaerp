<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner decisions, 2026-12-09, on the modern number layout (2026-12-07):
 *
 *  - Orders, transfers, scrap and manufacturing orders used to count up
 *    forever. With the year now in the number, each company chooses whether
 *    they restart each January (the default) or keep counting
 *    ("both should work, but restart by default"). The choice is per company,
 *    in its own table: CompanyAwareSettingsRepository falls back to the
 *    default company's values and would apply one company's choice to all.
 *  - A company that is read-only when the layout upgrade runs is skipped;
 *    it is converted once it can be written to again. The skip is recorded
 *    here (layout_upgrade_pending) rather than found by running the upgrade
 *    again everywhere, which would also re-convert a sequence a company had
 *    deliberately put back to its old layout after the release.
 *
 * Named before 2026_12_07_000001 so the upgrade can record its skips here.
 *
 * sequences.follows_company_restart marks the sequences the choice governs.
 * Existing rows are found by their code (orders, scrap) or their scope (an
 * operation type's transfers); new ones are marked where they are created
 * (SequenceService::modernFormat()).
 */
return new class extends Migration
{
    protected const CODES = ['sales.order', 'purchases.order', 'manufacturing.order', 'inventories.scrap'];

    protected const OPERATION_TYPE = 'Systems365\\Inventory\\Models\\OperationType';

    public function up(): void
    {
        if (! Schema::hasTable('support_company_numbering')) {
            Schema::create('support_company_numbering', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();
                $table->boolean('orders_restart_yearly')->default(true)->comment('Orders and transfers restart at 0001 each January');
                $table->boolean('layout_upgrade_pending')->default(false)->comment('Skipped by the number layout upgrade while read-only');
                $table->timestamps();
            });
        }

        if (Schema::hasTable('sequences') && ! Schema::hasColumn('sequences', 'follows_company_restart')) {
            Schema::table('sequences', function (Blueprint $table) {
                $table->boolean('follows_company_restart')->default(false)->comment('Restart follows the company numbering choice');
            });

            DB::table('sequences')
                ->where(fn ($query) => $query
                    ->whereIn('code', self::CODES)
                    ->orWhere('scope_type', self::OPERATION_TYPE))
                ->update(['follows_company_restart' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sequences', 'follows_company_restart')) {
            Schema::table('sequences', function (Blueprint $table) {
                $table->dropColumn('follows_company_restart');
            });
        }

        Schema::dropIfExists('support_company_numbering');
    }
};
