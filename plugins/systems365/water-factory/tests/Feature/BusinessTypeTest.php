<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Logistics\Services\CompanyProvisioner as LogisticsProvisioner;
use Systems365\Manufacturing\Filament\Clusters\Settings\Pages\ManageBusinessType;
use Systems365\Manufacturing\Services\BusinessTypeChoice;
use Systems365\Manufacturing\Support\BusinessTypes;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

require_once __DIR__.'/../Helpers/WaterFactoryHelper.php';

/**
 * "What does your company make?" (plan 13 GF-13, D-GF-17).
 *
 * Choosing sachet water switches the factory on with plan 11's standard
 * flow, once. A plan without Water factory is refused, never granted.
 * Choosing something else switches nothing off.
 */
beforeEach(function (): void {
    WaterFactoryHelper::install();
});

function businessTypeCompany(array $permissions = ['page_manufacturing_manage_business_type', 'page_water_factory_manage_settings']): Systems365\Support\Models\Company
{
    $company = WaterFactoryHelper::company();
    app(LogisticsProvisioner::class)->enable($company);
    FilamentHelper::actingAsCompanyUser($company, $permissions);

    return $company;
}

it('switches the factory on with the standard flow when sachet water is chosen', function (): void {
    $company = businessTypeCompany();

    expect(BusinessTypes::currentFor($company->id))->toBe(BusinessTypes::OTHER);

    app(BusinessTypeChoice::class)->choose($company, 'sachet_water');
    app(BusinessTypeChoice::class)->choose($company, 'sachet_water');
    WaterFactoryAccess::flush();

    $setting = CompanySetting::forCompany($company->id);

    expect(WaterFactoryAccess::enabledFor($company->id))->toBeTrue()
        ->and($setting->preset())->toBe('standard')
        ->and(BusinessTypes::currentFor($company->id))->toBe('sachet_water');
});

it('switches nothing off when something else is chosen', function (): void {
    $company = businessTypeCompany();

    app(BusinessTypeChoice::class)->choose($company, 'sachet_water');
    app(BusinessTypeChoice::class)->choose($company, BusinessTypes::OTHER);
    WaterFactoryAccess::flush();

    expect(WaterFactoryAccess::enabledFor($company->id))->toBeTrue();
});

it('refuses sachet water when the plan does not include water factory, and grants nothing', function (): void {
    $company = businessTypeCompany();

    DB::table('company_plugin')
        ->where('company_id', $company->id)
        ->where('plugin_id', Plugin::query()->where('name', 'water-factory')->value('id'))
        ->delete();
    PluginAccess::flush();

    expect(fn () => app(BusinessTypeChoice::class)->choose($company, 'sachet_water'))
        ->toThrow(ValidationException::class, __('manufacturing::filament/clusters/settings/pages/manage-business-type.errors.not-in-plan'));

    PluginAccess::flush();
    WaterFactoryAccess::flush();

    expect(WaterFactoryAccess::enabledFor($company->id))->toBeFalse()
        ->and(BusinessTypes::isAvailable('sachet_water', $company->id))->toBeFalse();
});

it('refuses someone without the permission, and someone without the factory settings permission', function (): void {
    $company = businessTypeCompany([]);

    expect(fn () => app(BusinessTypeChoice::class)->choose($company, 'sachet_water'))
        ->toThrow(ValidationException::class, __('manufacturing::filament/clusters/settings/pages/manage-business-type.errors.not-allowed'));

    $other = businessTypeCompany(['page_manufacturing_manage_business_type']);

    expect(fn () => app(BusinessTypeChoice::class)->choose($other, 'sachet_water'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-allowed'));

    WaterFactoryAccess::flush();
    expect(WaterFactoryAccess::enabledFor($other->id))->toBeFalse();
});

it('refuses another company and an unknown type', function (): void {
    $company = businessTypeCompany();
    $foreign = WaterFactoryHelper::company();
    // A company created in this request counts as writable (onboarding);
    // a later request knows nothing of that.
    app()->forgetInstance(Systems365\Support\Services\CompanyContext::class);
    CompanyHelper::actingAsCompanyUser($company, ['page_manufacturing_manage_business_type', 'page_water_factory_manage_settings']);

    expect(fn () => app(BusinessTypeChoice::class)->choose($foreign, 'sachet_water'))
        ->toThrow(ValidationException::class, __('manufacturing::filament/clusters/settings/pages/manage-business-type.errors.other-company'))
        ->and(fn () => app(BusinessTypeChoice::class)->choose($company, 'cement'))
        ->toThrow(ValidationException::class, __('manufacturing::filament/clusters/settings/pages/manage-business-type.errors.unknown'));
});

it('chooses sachet water from the page, and generates its page permission', function (): void {
    $company = businessTypeCompany();
    FilamentHelper::bootAdminPanel();

    expect(collect(BezhanSalleh\FilamentShield\Facades\FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all())->toContain(BusinessTypeChoice::PERMISSION);

    Livewire::test(ManageBusinessType::class)
        ->callAction('choose', data: ['business_type' => 'sachet_water'])
        ->assertHasNoActionErrors();

    WaterFactoryAccess::flush();
    expect(WaterFactoryAccess::enabledFor($company->id))->toBeTrue();
});
