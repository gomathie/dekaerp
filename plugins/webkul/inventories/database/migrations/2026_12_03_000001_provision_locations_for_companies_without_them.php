<?php

use Illuminate\Database\Migrations\Migration;
use Webkul\Inventory\Services\CompanyLocationProvisioner;
use Webkul\Support\Models\Company;

/**
 * CR-6, 2026-12-03: companies created from the company page or onboarding
 * never reached the inventories CompanyObserver (fixed in v1.18.36), so they
 * have no adjustment, production or scrap location. provision() uses
 * firstOrCreate per location, so this is safe to re-run.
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
                $provisioner->provision($company);
            });
    }

    public function down(): void
    {
        // The locations may already hold stock moves.
    }
};
