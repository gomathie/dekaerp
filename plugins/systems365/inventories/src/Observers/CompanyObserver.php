<?php

namespace Systems365\Inventory\Observers;

use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Systems365\Inventory\Services\CompanyLocationProvisioner;
use Systems365\Support\Models\Company;

class CompanyObserver implements ShouldHandleEventsAfterCommit
{
    public function created(Company $company): void
    {
        app(CompanyLocationProvisioner::class)->provision($company);
    }
}
