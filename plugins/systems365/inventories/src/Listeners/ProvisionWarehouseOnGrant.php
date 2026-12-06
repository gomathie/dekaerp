<?php

namespace Systems365\Inventory\Listeners;

use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Services\CompanyWarehouseProvisioner;
use Systems365\Support\Models\Company;
use Throwable;

/**
 * Gives a company its "Head office" warehouse once its module grants change
 * and include Inventory (2026-12-04). Runs after the grants commit, so a
 * failure here never undoes a company or a grant: a read-only company is
 * skipped (its guard refuses no-user writes, a protected decision) and any
 * other failure is reported, never swallowed silently. The warehouse can be
 * added by hand from Inventory > Configuration > Warehouses either way.
 */
class ProvisionWarehouseOnGrant
{
    public function handle(int $companyId): void
    {
        $company = Company::withoutGlobalScopes()->find($companyId);

        if (! $company instanceof Company) {
            return;
        }

        try {
            app(CompanyWarehouseProvisioner::class)->provision($company);
        } catch (ValidationException) {
            Log::warning('Head office warehouse skipped: the company refused the write.', ['company_id' => $companyId]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
