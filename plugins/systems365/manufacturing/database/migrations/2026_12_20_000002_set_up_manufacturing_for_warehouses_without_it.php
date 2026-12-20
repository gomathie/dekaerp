<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Systems365\Manufacturing\Models\Warehouse;
use Systems365\PluginManager\Package;

/**
 * 2026-12-20: the observer looked a new warehouse up through the company scope
 * of whoever made it, so warehouses of companies added by a Super Admin
 * working elsewhere have no manufacturing setup (4 of 10 on production).
 * `setUpManufacturing()` does nothing on a warehouse that has it. On a first
 * install the module is not installed yet and its seeder does this work.
 *
 * A read-only company refuses no-user writes (platform-billing guard,
 * protected); it is skipped and logged, never forced, in its own savepoint.
 * Its warehouse is completed the next time someone saves it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Package::isPluginInstalled('manufacturing')) {
            return;
        }

        Warehouse::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->whereNull('manu_type_id')
            ->whereIn('company_id', DB::table('companies')->whereNull('deleted_at')->select('id'))
            ->orderBy('id')
            ->get()
            ->each(function (Warehouse $warehouse): void {
                try {
                    DB::transaction(fn () => $warehouse->setUpManufacturing());
                } catch (ValidationException) {
                    Log::warning('Manufacturing not set up for a warehouse: the company refused the write.', [
                        'company_id' => $warehouse->company_id,
                    ]);
                }
            });
    }

    public function down(): void
    {
        // The types may already be used by manufacturing orders.
    }
};
