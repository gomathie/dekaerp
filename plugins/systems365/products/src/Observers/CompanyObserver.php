<?php

namespace Systems365\Product\Observers;

use Systems365\Product\Services\CompanyCategoryProvisioner;
use Systems365\Support\Models\Company;

/**
 * Contributes the products plugin's part of provisioning a new company, the way
 * inventories contributes its virtual locations. Hooked here rather than in
 * `Systems365\Support\Models\Company` because `support` is the base plugin and must
 * not know about products (docs/completed/company-admin-role-plan.md §4k).
 */
class CompanyObserver
{
    public function created(Company $company): void
    {
        app(CompanyCategoryProvisioner::class)->provision($company);
    }
}
