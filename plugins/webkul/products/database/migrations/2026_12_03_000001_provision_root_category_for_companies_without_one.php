<?php

use Illuminate\Database\Migrations\Migration;
use Webkul\Product\Services\CompanyCategoryProvisioner;
use Webkul\Support\Models\Company;

/**
 * CR-6, 2026-12-03: companies created from the company page or onboarding
 * never reached the products CompanyObserver (fixed in v1.18.36), so they
 * have no root category and the product form's required category opens
 * empty. provision() finds an existing root instead of adding one, so this
 * is safe to re-run.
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
                $provisioner->provision($company);
            });
    }

    public function down(): void
    {
        // The category may already hold products.
    }
};
