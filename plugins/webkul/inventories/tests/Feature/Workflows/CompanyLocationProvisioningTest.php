<?php

use Webkul\Inventory\Enums\LocationType;
use Webkul\Inventory\Models\Location;
use Webkul\PluginManager\Support\PluginAccess;
use Webkul\Security\Models\Company;
use Webkul\Support\Models\Scopes\CompanyScope;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * CR-6, 2026-12-03: security's Company subclass fired its events under its
 * own name, so companies made through the company page or onboarding got
 * no adjustment, production or scrap location.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    PluginAccess::flush();
    InventoryHelper::actingAsAdmin();
});

function virtualLocationCount(int $companyId): int
{
    return Location::withoutGlobalScope(CompanyScope::class)
        ->where('company_id', $companyId)
        ->whereIn('type', [LocationType::INVENTORY, LocationType::PRODUCTION])
        ->count();
}

it('gives a company created through the company page its virtual locations, and repairs one created before the fix', function () {
    $company = Company::query()->create(['name' => 'Onboarded Stock Ltd']);

    $provisioned = virtualLocationCount($company->id);
    expect($provisioned)->toBe(3);

    Location::withoutGlobalScope(CompanyScope::class)
        ->where('company_id', $company->id)
        ->whereIn('type', [LocationType::INVENTORY, LocationType::PRODUCTION])
        ->forceDelete();
    expect(virtualLocationCount($company->id))->toBe(0);

    $migration = require __DIR__.'/../../../database/migrations/2026_12_03_000001_provision_locations_for_companies_without_them.php';
    $migration->up();
    $migration->up();

    expect(virtualLocationCount($company->id))->toBe(3);
});
