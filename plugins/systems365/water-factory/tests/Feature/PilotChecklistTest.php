<?php

use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Models\Lot;
use Systems365\Security\Services\RoleTemplateProvisioner;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Pages\BatchRelease;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Pages\FactoryReports;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Pages\Setup;
use Systems365\WaterFactory\Services\BatchReleaseService;
use Systems365\WaterFactory\Services\ShiftService;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

require_once __DIR__.'/../Helpers/WaterFactoryHelper.php';

/**
 * Local WF-0 / WF-11 stand-in. Production proof at Blue Springs Water stays
 * with the owner. This pins that the factory templates can open the screens
 * their job needs, and that the operator still cannot release a lot.
 */
beforeEach(function (): void {
    WaterFactoryHelper::install();
    app(RoleTemplateProvisioner::class)->provision();
});

it('lets a production operator submit a shift and refuses a release', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);

    FilamentHelper::actingAsCompanyUser($company, [
        'page_water_factory_setup',
        'create_water_factory_shift',
        'update_water_factory_shift',
        'submit_water_factory_shift',
        'page_water_factory_batch_release',
    ]);
    WaterFactoryAccess::flush();

    expect(Setup::canAccess())->toBeTrue();

    $shift = WaterFactoryHelper::draftShift($company, $ready);
    $submitted = app(ShiftService::class)->submit($shift, 'pilot-submit-1');
    $lot = Lot::withoutGlobalScopes()->findOrFail($submitted->lot_id);

    $checks = [];
    foreach (\Systems365\WaterFactory\Models\CompanySetting::DEFAULT_CHECKLIST as $key) {
        $checks[$key] = ['result' => 'ok', 'passed' => true];
    }

    expect(fn () => app(BatchReleaseService::class)->release($lot, $checks, 'ok'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-allowed'));
});

it('lets a QC approver release a held lot', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);
    $shift = WaterFactoryHelper::draftShift($company, $ready);
    $submitted = app(ShiftService::class)->submit($shift, 'pilot-qc-1');
    $lot = Lot::withoutGlobalScopes()->findOrFail($submitted->lot_id);

    FilamentHelper::actingAsCompanyUser($company, [
        'page_water_factory_batch_release',
        'release_inventory_lot',
    ]);
    WaterFactoryAccess::flush();

    expect(BatchRelease::canAccess())->toBeTrue();

    $checks = [];
    foreach (\Systems365\WaterFactory\Models\CompanySetting::DEFAULT_CHECKLIST as $key) {
        $checks[$key] = ['result' => 'ok', 'passed' => true];
    }

    $released = app(BatchReleaseService::class)->release($lot, $checks, 'ok');

    expect($released->quality_state->value ?? (string) $released->quality_state)->toBe('released');
});

it('lets a factory manager open setup and reports, and a cashier verify Mobile Money', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    FilamentHelper::actingAsCompanyUser($company, [
        'page_water_factory_setup',
        'page_water_factory_factory_reports',
        'page_water_factory_closeout_page',
        'close_water_factory_closeout',
        'reverse_water_factory_shift',
    ]);
    WaterFactoryAccess::flush();

    expect(Setup::canAccess())->toBeTrue()
        ->and(FactoryReports::canAccess())->toBeTrue();

    FilamentHelper::actingAsCompanyUser($company, [
        'verify_mobile_money_accounts_payment',
        'create_invoice_payment',
    ]);

    expect(auth()->user()?->can('verify_mobile_money_accounts_payment'))->toBeTrue();
});
