<?php

use Illuminate\Database\Migrations\Migration;
use Webkul\Account\Services\AccountingSetupService;
use Webkul\Support\Models\Company;

/**
 * CR-6, 2026-12-03: companies created from the company page or onboarding
 * never reached the accounts CompanyObserver (security's Company subclass
 * fired its events under its own class name), so they got no chart,
 * journals or taxes and could not invoice. The model is fixed in v1.18.36;
 * this sets up the companies created before it. setUp() skips a company
 * already set up, so it is safe to re-run. Same switch as the observer, so
 * test databases are left as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! config('app.accounting_auto_setup', true)) {
            return;
        }

        $service = app(AccountingSetupService::class);

        Company::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->each(function (Company $company) use ($service): void {
                $service->setUp($company);
            });
    }

    public function down(): void
    {
        // A company's chart and journals may already carry entries.
    }
};
