<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Services\CompanyLocationProvisioner;
use Systems365\Support\Models\Company;

/**
 * CR-6, 2026-12-03: companies created from the company page or onboarding
 * never reached the inventories CompanyObserver (fixed in v1.18.36), so they
 * have no adjustment, production or scrap location. provision() uses
 * firstOrCreate per location, so this is safe to re-run.
 *
 * A company that refuses the write is skipped and logged, never forced: the
 * v1.18.36 deploy failed on a test company whose trial had ended, because the
 * platform-billing read-only guard refuses writes made with no user (a
 * protected decision). Each company runs in its own savepoint, so a refusal
 * leaves nothing half-written.
 */
return new class extends Migration
{
    public function up(): void
    {
        $provisioner = app(CompanyLocationProvisioner::class);

        Company::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->each(function (Company $company) use ($provisioner): void {
                try {
                    DB::transaction(fn () => $provisioner->provision($company));
                } catch (ValidationException) {
                    Log::warning('CR-6 repair skipped a company that refused the write.', [
                        'company_id' => $company->getKey(),
                        'repair'     => 'inventory locations',
                    ]);
                }
            });
    }

    public function down(): void
    {
        // The locations may already hold stock moves.
    }
};
