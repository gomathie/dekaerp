<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Services\CompanyWarehouseProvisioner;
use Systems365\Support\Models\Company;

/**
 * 2026-12-04 (user, option C): every company that has Inventory and no
 * warehouse gets "Head office" (HQ). On production that was HiTrace and
 * companies 3, 4 and 6: they had the module but no Receipts or Deliveries.
 * The provisioner skips a company with Inventory revoked or with any
 * warehouse, deleted ones included, so this is safe to re-run.
 *
 * A read-only company refuses no-user writes (platform-billing guard,
 * protected); it is skipped and logged, never forced, in its own savepoint.
 */
return new class extends Migration
{
    public function up(): void
    {
        $provisioner = app(CompanyWarehouseProvisioner::class);

        Company::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->each(function (Company $company) use ($provisioner): void {
                try {
                    DB::transaction(fn () => $provisioner->provision($company));
                } catch (ValidationException) {
                    Log::warning('Head office warehouse skipped: the company refused the write.', [
                        'company_id' => $company->getKey(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        // The warehouse may already hold stock and operations.
    }
};
