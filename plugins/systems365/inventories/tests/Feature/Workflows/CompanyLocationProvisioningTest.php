<?php

use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Models\Location;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Models\Company;
use Systems365\Support\Models\Scopes\CompanyScope;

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

it('skips a company that refuses the write and repairs the others', function () {
    // The v1.18.36 deploy failed because a read-only company (trial ended)
    // refused the repair's writes. Stand in for the platform-billing guard,
    // which throws the same ValidationException from a saving hook.
    $readOnly = Company::query()->create(['name' => 'Read-only Ltd']);
    $writable = Company::query()->create(['name' => 'Writable Ltd']);

    Location::withoutGlobalScope(CompanyScope::class)
        ->whereIn('company_id', [$readOnly->id, $writable->id])
        ->whereIn('type', [LocationType::INVENTORY, LocationType::PRODUCTION])
        ->forceDelete();

    Location::saving(function (Location $location) use ($readOnly): void {
        if ((int) $location->company_id === $readOnly->id) {
            throw ValidationException::withMessages(['company_id' => 'read-only']);
        }
    });

    $migration = require __DIR__.'/../../../database/migrations/2026_12_03_000001_provision_locations_for_companies_without_them.php';
    $migration->up();

    expect(virtualLocationCount($readOnly->id))->toBe(0)
        ->and(virtualLocationCount($writable->id))->toBe(3);
});
