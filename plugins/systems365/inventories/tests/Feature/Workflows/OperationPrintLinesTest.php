<?php

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Models\Delivery;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\MoveLine;
use Systems365\Inventory\Services\OperationPrintLines;
use Systems365\Inventory\Settings\TraceabilitySettings;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Support\PluginAccess;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

/**
 * Pick list and delivery slip (I10). The pick list names the shelf, the lot
 * and the expiry. The delivery slip names the lot and the expiry that were
 * delivered, and never an internal location. Another company's operation
 * is refused.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    PluginAccess::flush();

    $settings = app(TraceabilitySettings::class);
    $settings->enable_lots_serial_numbers = true;
    $settings->display_on_delivery_slips = true;
    $settings->save();

    InventoryHelper::enableLocations();

    CompanyHelper::actingAsCompanyUser(InventoryHelper::company(), [
        'view_any_inventory_delivery',
        'view_inventory_delivery',
    ]);
});

it('prints the shelf, lot and expiry on the pick list and hides the shelf on the delivery slip', function (): void {
    $warehouse = InventoryHelper::warehouse();
    $shelfA = InventoryHelper::sublocation($warehouse->lotStockLocation, 'A-SHELF <script>');
    $shelfZ = InventoryHelper::sublocation($warehouse->lotStockLocation, 'Z-SHELF');

    $tracked = InventoryHelper::product([
        'name'                => 'TRACKED-MILK',
        'tracking'            => ProductTracking::LOT,
        'use_expiration_date' => true,
        'expiration_time'     => 30,
    ]);
    $plain = InventoryHelper::product([
        'name'     => 'PLAIN-SOAP',
        'tracking' => ProductTracking::QTY,
    ]);
    $waiting = InventoryHelper::product([
        'name'     => 'WAITING-FLOUR',
        'tracking' => ProductTracking::LOT,
    ]);

    $lot = InventoryHelper::lot($tracked, 'LOT <script>');
    $lot->update(['expiration_date' => '2027-03-15']);

    $operation = InventoryHelper::delivery($warehouse, [
        [$tracked, 2],
        [$plain, 1],
        [$waiting, 4],
    ]);

    $moves = Move::withoutGlobalScopes()
        ->where('operation_id', $operation->id)
        ->get()
        ->keyBy('product_id');

    $trackedLine = MoveLine::factory()->create([
        'move_id'                 => $moves[$tracked->id]->id,
        'operation_id'            => $operation->id,
        'product_id'              => $tracked->id,
        'uom_id'                  => $tracked->uom_id,
        'qty'                     => 2,
        'uom_qty'                 => 2,
        'state'                   => MoveState::DONE,
        'lot_id'                  => $lot->id,
        'source_location_id'      => $shelfA->id,
        'destination_location_id' => $operation->destination_location_id,
        'company_id'              => $operation->company_id,
    ]);

    $plainLine = MoveLine::factory()->create([
        'move_id'                 => $moves[$plain->id]->id,
        'operation_id'            => $operation->id,
        'product_id'              => $plain->id,
        'uom_id'                  => $plain->uom_id,
        'qty'                     => 1,
        'uom_qty'                 => 1,
        'state'                   => MoveState::DONE,
        'lot_id'                  => null,
        'source_location_id'      => $shelfZ->id,
        'destination_location_id' => $operation->destination_location_id,
        'company_id'              => $operation->company_id,
    ]);

    // Saving the move copies its own state onto the lines. These two were
    // delivered; set that after the move has finished saving.
    MoveLine::withoutGlobalScopes()->whereKey([$trackedLine->id, $plainLine->id])->update([
        'state' => MoveState::DONE->value,
    ]);

    $delivery = Delivery::withoutGlobalScopes()->findOrFail($operation->id);
    $rows = app(OperationPrintLines::class)->rows($delivery);

    $pick = view('inventories::filament.clusters.operations.actions.print-picking-operations', [
        'records'   => [$delivery],
        'printRows' => [$delivery->id => $rows],
    ])->render();

    $slip = view('inventories::filament.clusters.operations.actions.print-delivery-slip', [
        'records'   => [$delivery],
        'printRows' => [$delivery->id => $rows],
    ])->render();

    expect($pick)->toContain('A-SHELF &lt;script&gt;')
        ->toContain('Z-SHELF')
        ->toContain('LOT &lt;script&gt;')
        ->toContain('2027-03-15')
        ->toContain('PLAIN-SOAP')
        ->toContain('WAITING-FLOUR')
        ->toContain(__('inventories::app.documents.not-reserved'))
        ->not->toContain('<script>');

    expect(strpos($pick, 'A-SHELF'))->toBeLessThan(strpos($pick, 'Z-SHELF'));
    expect(substr_count($pick, '2027-03-15'))->toBe(1);

    expect($slip)->toContain('LOT &lt;script&gt;')
        ->toContain('2027-03-15')
        ->toContain('PLAIN-SOAP')
        ->not->toContain('A-SHELF')
        ->not->toContain('Z-SHELF')
        ->not->toContain('WAITING-FLOUR')
        ->not->toContain('<script>');

    expect(substr_count($slip, '2027-03-15'))->toBe(1);
});

it('prints the company logo on the pick list and the delivery slip', function (): void {
    $warehouse = InventoryHelper::warehouse();
    $product = InventoryHelper::product(['name' => 'LOGO-SOAP', 'tracking' => ProductTracking::QTY]);
    $operation = InventoryHelper::delivery($warehouse, [[$product, 1]]);

    $render = function () use ($operation): array {
        $delivery = Delivery::withoutGlobalScopes()->findOrFail($operation->id);
        $data = [
            'records'   => [$delivery],
            'printRows' => [$delivery->id => app(OperationPrintLines::class)->rows($delivery)],
        ];

        return [
            view('inventories::filament.clusters.operations.actions.print-picking-operations', $data)->render(),
            view('inventories::filament.clusters.operations.actions.print-delivery-slip', $data)->render(),
        ];
    };

    [$pick, $slip] = $render();
    expect($pick)->not->toContain('src="data:image/')
        ->and($slip)->not->toContain('src="data:image/');

    // A 1×1 PNG, so the logo check reads a real image type from the bytes.
    Storage::fake('public');
    Storage::disk('public')->put('company-logos/logo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
    Partner::withoutGlobalScopes()
        ->whereKey(InventoryHelper::company()->partner_id)
        ->update(['avatar' => 'company-logos/logo.png']);

    [$pick, $slip] = $render();
    expect($pick)->toContain('src="data:image/png;base64,')
        ->and($slip)->toContain('src="data:image/png;base64,');
});

it('refuses another company\'s operation by id', function (): void {
    $warehouse = InventoryHelper::warehouse();
    $operation = InventoryHelper::delivery($warehouse, [[InventoryHelper::product(), 1]]);
    $delivery = Delivery::withoutGlobalScopes()->findOrFail($operation->id);

    CompanyHelper::actingAsCompanyUser(CompanyHelper::company(), [
        'view_any_inventory_delivery',
        'view_inventory_delivery',
    ]);

    try {
        app(OperationPrintLines::class)->rows($delivery);
        $this->fail('Another company\'s operation was printed.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['operation'][0])->toBe(__('inventories::print-lines.errors.other-company'));
    }
});
