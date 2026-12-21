<?php

use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Account\Models\Product as AccountProduct;
use Systems365\Account\Services\WalkInCustomer;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Models\Product;
use Systems365\Partner\Models\Partner;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Pages\ManageSettings;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Services\FlowSetup;

require_once __DIR__.'/../Helpers/WaterFactoryHelper.php';

/**
 * Which parts of the factory flow a company uses (plan 13 GF-1, D-GF-3).
 *
 * A company that never chose keeps plan 11's standard flow. The gate
 * preset (Blue Water's workflow) switches the gate parts on, prepares the
 * Production floor and the walk-in customer once, invoices the sachet on
 * the ordered quantity and takes the quality hold off it. Switching a part
 * off deletes nothing, and one company's choice never touches another's.
 */
beforeEach(function (): void {
    WaterFactoryHelper::install();
});

function flowCompany(): array
{
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_manage_settings']);

    return $ready;
}

it('keeps the standard flow for a company that never chose', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    $setting = CompanySetting::forCompany($company->id);

    expect($setting->uses('truck_deliveries'))->toBeTrue()
        ->and($setting->uses('gate_sales'))->toBeFalse()
        ->and($setting->uses('bagger_register'))->toBeFalse()
        ->and($setting->uses('material_check'))->toBeFalse()
        ->and($setting->uses('security_collections'))->toBeFalse()
        ->and($setting->uses('day_close'))->toBeFalse()
        ->and($setting->preset())->toBe('standard');
});

it('switches every gate part on with the gate preset and keeps the trucks', function (): void {
    $ready = flowCompany();

    $setting = app(FlowSetup::class)->applyPreset($ready['company'], 'gate');

    expect($setting->preset())->toBe('gate')
        ->and($setting->uses('gate_sales'))->toBeTrue()
        ->and($setting->uses('truck_deliveries'))->toBeTrue()
        ->and($setting->uses('day_close'))->toBeTrue();
});

it('prepares the production floor, the walk-in customer and the gate product once', function (): void {
    $ready = flowCompany();
    $company = $ready['company'];

    app(FlowSetup::class)->applyPreset($company, 'gate');
    $setting = app(FlowSetup::class)->applyPreset($company, 'gate');

    $floors = Location::withoutGlobalScopes()->where('company_id', $company->id)->where('name', FlowSetup::FLOOR_NAME)->get();

    expect($floors)->toHaveCount(1)
        ->and($setting->production_floor_location_id)->toBe($floors->first()->id)
        ->and($floors->first()->parent_id)->toBe($ready['warehouse']->view_location_id)
        ->and(Partner::withoutGlobalScopes()->where('company_id', $company->id)->where('reference', WalkInCustomer::REFERENCE)->count())->toBe(1)
        // Issue and return are internal transfers; an archived type cannot be confirmed.
        ->and(OperationType::withoutGlobalScopes()->whereKey($ready['warehouse']->internal_type_id)->whereNull('deleted_at')->exists())->toBeTrue();

    // Invoiced on the ordered quantity (A-GF-1) and no quality hold (D-GF-4).
    $sachet = $ready['sachet'];

    expect(AccountProduct::withoutGlobalScopes()->find($sachet->id)->invoice_policy)->toBe('order')
        ->and(Product::withoutGlobalScopes()->find($sachet->id)->requires_release)->toBeFalse();
});

it('puts the quality hold back when the standard preset is chosen again', function (): void {
    $ready = flowCompany();

    app(FlowSetup::class)->applyPreset($ready['company'], 'gate');
    $setting = app(FlowSetup::class)->applyPreset($ready['company'], 'standard');

    expect($setting->preset())->toBe('standard')
        ->and(Product::withoutGlobalScopes()->find($ready['sachet']->id)->requires_release)->toBeTrue()
        // Switching the material check off deletes nothing: the floor stays.
        ->and(Location::withoutGlobalScopes()->where('company_id', $ready['company']->id)->where('name', FlowSetup::FLOOR_NAME)->count())->toBe(1);
});

it('changes single parts and reads a mix as its own set-up', function (): void {
    $ready = flowCompany();

    $setting = app(FlowSetup::class)->apply($ready['company'], ['bagger_register' => true]);

    expect($setting->uses('bagger_register'))->toBeTrue()
        ->and($setting->uses('truck_deliveries'))->toBeTrue()
        ->and($setting->preset())->toBeNull();
});

it('refuses a factory with no way to sell its water', function (): void {
    $ready = flowCompany();

    expect(fn () => app(FlowSetup::class)->apply($ready['company'], ['gate_sales' => false, 'truck_deliveries' => false]))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.needs-a-sales-path'));

    expect(CompanySetting::forCompany($ready['company']->id)->uses('truck_deliveries'))->toBeTrue();
});

it('refuses security collections without gate sales', function (): void {
    $ready = flowCompany();

    expect(fn () => app(FlowSetup::class)->apply($ready['company'], ['security_collections' => true]))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.security-needs-gate'));
});

it('refuses an unknown part or preset', function (): void {
    $ready = flowCompany();

    expect(fn () => app(FlowSetup::class)->apply($ready['company'], ['is_enabled' => false]))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.unknown-part'))
        ->and(fn () => app(FlowSetup::class)->applyPreset($ready['company'], 'everything'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.unknown-preset'));
});

it('refuses the material check while the company has no warehouse', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_manage_settings']);

    expect(fn () => app(FlowSetup::class)->apply($company, ['material_check' => true]))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.floor-needs-warehouse'));

    expect(CompanySetting::forCompany($company->id)->uses('material_check'))->toBeFalse();
});

it('refuses someone without the settings permission', function (): void {
    $ready = flowCompany();

    FilamentHelper::actingAsCompanyUser($ready['company'], []);

    expect(fn () => app(FlowSetup::class)->applyPreset($ready['company'], 'gate'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-allowed'));
});

it('refuses a change to another company and leaves both as they were', function (): void {
    $ready = flowCompany();
    $theirs = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    FilamentHelper::actingAsCompanyUser($ready['company'], ['page_water_factory_manage_settings']);

    expect(fn () => app(FlowSetup::class)->applyPreset($theirs, 'gate'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.other-company'));

    app(FlowSetup::class)->applyPreset($ready['company'], 'gate');

    expect(CompanySetting::forCompany($theirs->id)->preset())->toBe('standard');
});

it('chooses the gate set-up from the settings page', function (): void {
    $ready = flowCompany();

    Livewire::test(ManageSettings::class)
        ->assertOk()
        ->assertSee(__('water-factory::filament/clusters/configurations/pages/manage-settings.flow.presets.standard'))
        ->callAction('preset', ['preset' => 'gate'])
        ->assertHasNoActionErrors();

    expect(CompanySetting::forCompany($ready['company']->id)->preset())->toBe('gate');
});
