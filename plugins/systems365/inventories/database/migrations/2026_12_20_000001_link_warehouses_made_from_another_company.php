<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Models\Warehouse;

/**
 * 2026-12-20: a company added by a Super Admin working in another company got
 * a warehouse whose transfer types, locations and rules pointed at no
 * warehouse (see `Warehouse::finalizeWarehouseCreation()`). On production
 * that was every company added since 2026-12-09. Only a warehouse whose own
 * receipt type has no warehouse is touched, so this is safe to re-run.
 *
 * A read-only company refuses no-user writes (platform-billing guard,
 * protected); it is skipped and logged, never forced, in its own savepoint.
 */
return new class extends Migration
{
    public function up(): void
    {
        Warehouse::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->whereIn('in_type_id', OperationType::withoutGlobalScopes()->whereNull('warehouse_id')->select('id'))
            ->whereIn('company_id', DB::table('companies')->whereNull('deleted_at')->select('id'))
            ->orderBy('id')
            ->get()
            ->each(function (Warehouse $warehouse): void {
                try {
                    DB::transaction(fn () => $warehouse->repairOwnRecords());
                } catch (ValidationException) {
                    Log::warning('Warehouse links not repaired: the company refused the write.', [
                        'company_id' => $warehouse->company_id,
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Links that were always meant to be there are not taken away.
    }
};
