<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Systems365\Product\Services\CompanyCategoryProvisioner;
use Systems365\Support\Models\Company;

/**
 * CR-6, 2026-12-03: companies created from the company page or onboarding
 * never reached the products CompanyObserver (fixed in v1.18.36), so they
 * have no root category and the product form's required category opens
 * empty. provision() finds an existing root instead of adding one, so this
 * is safe to re-run.
 *
 * A company that refuses the write (a read-only company: the platform-billing
 * guard refuses writes with no user, a protected decision) is skipped and
 * logged, never forced. The v1.18.36 deploy failed on exactly that.
 */
return new class extends Migration
{
    public function up(): void
    {
        $provisioner = app(CompanyCategoryProvisioner::class);

        Company::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->each(function (Company $company) use ($provisioner): void {
                try {
                    DB::transaction(fn () => $provisioner->provision($company));
                } catch (ValidationException) {
                    Log::warning('CR-6 repair skipped a company that refused the write.', [
                        'company_id' => $company->getKey(),
                        'repair'     => 'root product category',
                    ]);
                }
            });
    }

    public function down(): void
    {
        // The category may already hold products.
    }
};
