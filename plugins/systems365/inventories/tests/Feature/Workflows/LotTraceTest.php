<?php

use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Services\LotQuality;
use Systems365\Inventory\Services\LotTrace;
use Systems365\Manufacturing\Models\Order;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\WaterFactory\Services\ShiftService;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../water-factory/tests/Helpers/WaterFactoryHelper.php';

/**
 * Lot trace (plan 13 WF-6). Backward shows the component lots of the
 * manufacturing order. Forward shows quantity that left internal stock.
 * Reads stay inside the lot's company.
 */
beforeEach(function (): void {
    WaterFactoryHelper::install();
    PluginAccess::flush();
});

it('traces a manufactured lot back to its film lot and forward after a delivery', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);
    $shift = WaterFactoryHelper::draftShift($company, $ready);
    $submitted = app(ShiftService::class)->submit($shift, 'trace-1');
    $lot = Lot::withoutGlobalScopes()->findOrFail($submitted->lot_id);

    $backward = app(LotTrace::class)->backward($lot);

    expect($backward->pluck('lot')->all())->toContain($ready['filmLot']->name);

    app(\Systems365\WaterFactory\Services\BatchReleaseService::class)->release($lot, collect(\Systems365\WaterFactory\Models\CompanySetting::DEFAULT_CHECKLIST)->mapWithKeys(fn (string $key): array => [$key => ['result' => 'ok', 'passed' => true]])->all());

    InventoryHelper::trackLots($ready['warehouse']->outType);
    $operation = InventoryHelper::delivery($ready['warehouse'], [[$ready['sachet'], 1]]);
    Inventory::confirmTransfer($operation->refresh());
    $move = $operation->refresh()->moves->first();
    $move->lines->first()?->update(['lot_id' => $lot->id, 'lot_name' => $lot->name, 'is_picked' => true, 'qty' => 1]);
    $move->update(['is_picked' => true, 'quantity' => 1]);
    Inventory::completeTransfer($operation->refresh());

    $forward = app(LotTrace::class)->forward($lot->refresh());

    expect($forward)->not->toBeEmpty()
        ->and((float) $forward->sum('quantity'))->toBeGreaterThan(0);
});

it('opens the lot trace page only with the page permission', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    FilamentHelper::actingAsCompanyUser($company, []);

    expect(\Systems365\Inventory\Filament\Clusters\Reporting\Pages\LotTrace::canAccess())->toBeFalse();

    FilamentHelper::actingAsCompanyUser($company, ['page_inventory_lot_trace']);

    expect(\Systems365\Inventory\Filament\Clusters\Reporting\Pages\LotTrace::canAccess())->toBeTrue();
});

it('generates the lot trace page permission Shield asks for', function (): void {
    FilamentHelper::bootAdminPanel();

    $pages = collect(\BezhanSalleh\FilamentShield\Facades\FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all();

    expect($pages)->toContain('page_inventory_lot_trace');
});
