<?php

use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Manufacturing\Enums\ManufacturingOrderState;
use Systems365\Manufacturing\Enums\WorkOrderState;
use Systems365\Manufacturing\Filament\Clusters\Operations\Resources\ManufacturingOrderResource\Pages\EditManufacturingOrder;
use Systems365\Manufacturing\Filament\Clusters\Operations\Resources\ManufacturingOrderResource\Pages\ViewManufacturingOrder;
use Systems365\Manufacturing\Filament\Clusters\Operations\Resources\WorkOrderResource\Pages\ListWorkOrders;
use Systems365\Manufacturing\Models\Order;
use Systems365\Manufacturing\Models\WorkOrder;
use Systems365\Manufacturing\Settings\OperationSettings;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/ManufacturingHelper.php';

/**
 * UF-044c (upstream #1853, PR #1858): the order and work order buttons were
 * hidden by state only, so a view-only user - the Production operator
 * template holds manufacturing VIEW - could confirm, cancel, plan, start and
 * finish orders and work orders. Each button now asks the record's update
 * policy, which also refuses a crafted Livewire call.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('manufacturing');

    foreach (['inventories', 'manufacturing'] as $plugin) {
        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

function draftManufacturingOrderForPermissions(): Order
{
    ManufacturingHelper::actingAsAdmin();

    $finished = ManufacturingHelper::product();
    $bom = ManufacturingHelper::bom($finished, [[ManufacturingHelper::product(), 2]]);

    return ManufacturingHelper::order(InventoryHelper::warehouse(), $finished, $bom, 1);
}

function actingAsManufacturingOrderUser(array $abilities): void
{
    FilamentHelper::actingAs(array_map(fn (string $ability): string => $ability.'_manufacturing_manufacturing::order', $abilities));
}

function confirmedWorkOrderForPermissions(): WorkOrder
{
    $order = ManufacturingHelper::confirm(draftManufacturingOrderForPermissions());

    return ManufacturingHelper::workOrder($order, ManufacturingHelper::workCenter());
}

function actingAsWorkOrderUser(array $abilities, array $orderAbilities = []): void
{
    FilamentHelper::actingAs([
        ...array_map(fn (string $ability): string => $ability.'_manufacturing_work::order', $abilities),
        ...array_map(fn (string $ability): string => $ability.'_manufacturing_manufacturing::order', $orderAbilities),
    ]);
}

it('hides confirm and cancel from a view-only user and refuses a crafted confirm', function () {
    $order = draftManufacturingOrderForPermissions();

    actingAsManufacturingOrderUser(['view_any', 'view']);

    Livewire::test(ViewManufacturingOrder::class, ['record' => $order->id])
        ->assertActionHidden('confirm')
        ->assertActionHidden('cancel')
        ->call('mountAction', 'confirm')
        ->call('callMountedAction');

    expect($order->refresh()->state)->toBe(ManufacturingOrderState::DRAFT);
});

it('hides plan and start from a view-only user and refuses a crafted cancel on a confirmed order', function () {
    $order = ManufacturingHelper::confirm(draftManufacturingOrderForPermissions());

    actingAsManufacturingOrderUser(['view_any', 'view']);

    Livewire::test(ViewManufacturingOrder::class, ['record' => $order->id])
        ->assertActionHidden('plan')
        ->assertActionHidden('start')
        ->assertActionHidden('cancel')
        ->call('mountAction', 'cancel')
        ->call('callMountedAction');

    expect($order->refresh()->state)->toBe(ManufacturingOrderState::CONFIRMED);
});

it('hides unplan from a view-only user on a planned order', function () {
    $order = ManufacturingHelper::confirm(draftManufacturingOrderForPermissions());
    $order->update(['is_planned' => true]);

    actingAsManufacturingOrderUser(['view_any', 'view']);

    Livewire::test(ViewManufacturingOrder::class, ['record' => $order->id])
        ->assertActionHidden('unplan');
});

it('offers the manufacturing order actions to a user who may update orders', function () {
    $order = draftManufacturingOrderForPermissions();

    actingAsManufacturingOrderUser(['view_any', 'view', 'update']);

    Livewire::test(ViewManufacturingOrder::class, ['record' => $order->id])
        ->assertActionVisible('confirm')
        ->assertActionVisible('cancel')
        ->callAction('confirm');

    expect($order->refresh()->state)->toBe(ManufacturingOrderState::CONFIRMED);

    Livewire::test(EditManufacturingOrder::class, ['record' => $order->id])
        ->assertActionVisible('done')
        ->assertActionVisible('plan')
        ->assertActionVisible('start');
});

it('hides start from a view-only work order user and refuses a crafted start', function () {
    $workOrder = confirmedWorkOrderForPermissions();
    $state = $workOrder->refresh()->state;

    actingAsWorkOrderUser(['view_any', 'view']);

    Livewire::test(ListWorkOrders::class)
        ->assertActionHidden(TestAction::make('button_start')->table($workOrder))
        ->call('mountAction', 'button_start', [], ['table' => true, 'recordKey' => (string) $workOrder->id])
        ->call('callMountedAction');

    expect($workOrder->refresh()->state)->toBe($state);
});

it('hides pause and done from a view-only work order user', function () {
    $workOrder = confirmedWorkOrderForPermissions();

    actingAsWorkOrderUser(['view_any', 'view']);
    ManufacturingHelper::startWorkOrder($workOrder);

    Livewire::test(ListWorkOrders::class)
        ->assertActionHidden(TestAction::make('button_pending')->table($workOrder))
        ->assertActionHidden(TestAction::make('button_done')->table($workOrder));
});

it('offers the work order actions to a user who may update work orders', function () {
    $workOrder = confirmedWorkOrderForPermissions();

    actingAsWorkOrderUser(['view_any', 'view', 'update']);

    Livewire::test(ListWorkOrders::class)
        ->callAction(TestAction::make('button_start')->table($workOrder))
        ->assertActionVisible(TestAction::make('button_pending')->table($workOrder))
        ->assertActionVisible(TestAction::make('button_done')->table($workOrder));

    expect($workOrder->refresh()->state)->toBe(WorkOrderState::PROGRESS);
});

it('gates the work order buttons on the manufacturing order form by the work order update permission', function (array $abilities, bool $offered) {
    app(OperationSettings::class)->fill(['enable_work_orders' => true])->save();

    $workOrder = confirmedWorkOrderForPermissions();

    actingAsWorkOrderUser($abilities, ['view_any', 'view', 'update']);

    $html = Livewire::test(EditManufacturingOrder::class, ['record' => $workOrder->manufacturing_order_id])->html();

    expect(str_contains($html, 'button_start'))->toBe($offered);
})->with([
    'view only'  => [['view_any', 'view'], false],
    'may update' => [['view_any', 'view', 'update'], true],
]);
