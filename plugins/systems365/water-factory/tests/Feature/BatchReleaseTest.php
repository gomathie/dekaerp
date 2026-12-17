<?php

use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\LotQualityState;
use Systems365\Inventory\Enums\ScrapState;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\Scrap;
use Systems365\Inventory\Services\LotQuality;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\QcResult;
use Systems365\WaterFactory\Services\BatchReleaseService;
use Systems365\WaterFactory\Services\ShiftService;

require_once __DIR__.'/../Helpers/WaterFactoryHelper.php';

/**
 * Batch release (plan 13 WF-5). Release needs every company QC check to
 * pass. The maker may release; the service still records who made and who
 * released. Reject scraps the remaining stock of the lot.
 */
beforeEach(function (): void {
    WaterFactoryHelper::install();
});

function passingChecks(): array
{
    $checks = [];

    foreach (CompanySetting::DEFAULT_CHECKLIST as $key) {
        $checks[$key] = ['result' => 'ok', 'passed' => true];
    }

    return $checks;
}

it('releases a held lot when every check passes, even if the maker releases it', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);
    $shift = WaterFactoryHelper::draftShift($company, $ready);
    $submitted = app(ShiftService::class)->submit($shift, 'batch-release-1');
    $lot = Lot::withoutGlobalScopes()->findOrFail($submitted->lot_id);

    $released = app(BatchReleaseService::class)->release($lot, passingChecks(), 'ok');

    expect($released->quality_state)->toBe(LotQualityState::RELEASED)
        ->and(QcResult::withoutGlobalScopes()->where('lot_id', $lot->id)->count())->toBe(count(CompanySetting::DEFAULT_CHECKLIST))
        ->and(app(BatchReleaseService::class)->releasedByMaker($released->refresh()))->toBeTrue();
});

it('refuses to release when a required check did not pass', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);
    $shift = WaterFactoryHelper::draftShift($company, $ready);
    $submitted = app(ShiftService::class)->submit($shift, 'batch-release-fail');
    $lot = Lot::withoutGlobalScopes()->findOrFail($submitted->lot_id);
    $checks = passingChecks();
    $checks['seal-test'] = ['result' => 'leak', 'passed' => false];

    expect(fn () => app(BatchReleaseService::class)->release($lot, $checks))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.checks-required'));

    expect($lot->refresh()->quality_state)->toBe(LotQualityState::HELD);
});

it('rejects a lot and scraps the remaining stock', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);
    $shift = WaterFactoryHelper::draftShift($company, $ready);
    $submitted = app(ShiftService::class)->submit($shift, 'batch-reject-1');
    $lot = Lot::withoutGlobalScopes()->findOrFail($submitted->lot_id);

    $rejected = app(BatchReleaseService::class)->reject($lot, passingChecks(), 'failed seal');

    expect($rejected->quality_state)->toBe(LotQualityState::REJECTED)
        ->and((float) ProductQuantity::withoutGlobalScopes()->where('lot_id', $lot->id)->whereHas('location', fn ($query) => $query->where('is_scrap', false)->where('type', 'internal'))->sum('quantity'))->toBe(0.0)
        ->and(Scrap::withoutGlobalScopes()->where('lot_id', $lot->id)->where('state', ScrapState::DONE)->exists())->toBeTrue();
});

it('refuses a quality decision without the release ability', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);
    $shift = WaterFactoryHelper::draftShift($company, $ready);
    $submitted = app(ShiftService::class)->submit($shift, 'batch-noperm');
    $lot = Lot::withoutGlobalScopes()->findOrFail($submitted->lot_id);

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_batch_release']);

    expect(fn () => app(BatchReleaseService::class)->release($lot, passingChecks()))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-allowed'));
});

it('refuses to hold a released lot again after some of it has left', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);
    $shift = WaterFactoryHelper::draftShift($company, $ready);
    $submitted = app(ShiftService::class)->submit($shift, 'batch-left');
    $lot = Lot::withoutGlobalScopes()->findOrFail($submitted->lot_id);

    app(BatchReleaseService::class)->release($lot, passingChecks());

    $warehouse = $ready['warehouse'];
    InventoryHelper::trackLots($warehouse->outType);
    $operation = InventoryHelper::delivery($warehouse, [[$ready['sachet'], 1]]);
    \Systems365\Inventory\Facades\Inventory::confirmTransfer($operation->refresh());
    $move = $operation->refresh()->moves->first();
    $move->lines->first()?->update(['lot_id' => $lot->id, 'lot_name' => $lot->name, 'is_picked' => true, 'qty' => 1]);
    $move->update(['is_picked' => true, 'quantity' => 1]);
    \Systems365\Inventory\Facades\Inventory::completeTransfer($operation->refresh());

    expect(fn () => app(BatchReleaseService::class)->holdAgain($lot->refresh(), 'recall'))
        ->toThrow(ValidationException::class, __('inventories::lot-quality.errors.nothing-on-hand'));
});
