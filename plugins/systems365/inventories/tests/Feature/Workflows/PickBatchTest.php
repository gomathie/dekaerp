<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\PickBatchState;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Pages\ViewPickBatch;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\PickBatch;
use Systems365\Inventory\Models\PickBatchOperation;
use Systems365\Inventory\Services\PickBatches;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Support\Services\CompanyContext;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('inventories');

    Package::$plugins = Plugin::all()->keyBy('name');

    InventoryHelper::enableLocations();

    $this->company = InventoryHelper::company();
    $this->user = FilamentHelper::actingAsCompanyUser($this->company, [
        'view_any_inventory_pick::batch',
        'view_inventory_pick::batch',
        'create_inventory_pick::batch',
        'update_inventory_pick::batch',
        'validate_inventory_pick::batch',
        'update_inventory_delivery',
    ]);

    $this->warehouse = InventoryHelper::warehouse();
    $this->product = InventoryHelper::product();
});

function assignedDelivery(?Partner $customer = null, float $stock = 5, float $demand = 5): Operation
{
    InventoryHelper::stockUp(test()->product, test()->warehouse->lotStockLocation, $stock);

    $delivery = InventoryHelper::delivery(test()->warehouse, [[test()->product, $demand]]);

    if ($customer) {
        $delivery->forceFill(['partner_id' => $customer->id])->save();
    }

    Inventory::confirmTransfer($delivery);

    return $delivery->refresh();
}

function pickBatch(Operation ...$deliveries): PickBatch
{
    $batch = PickBatch::create([
        'warehouse_id' => test()->warehouse->id,
        'note'         => 'Morning round',
    ]);

    foreach ($deliveries as $delivery) {
        $batch->operations()->attach($delivery->id);
    }

    return $batch->refresh();
}

it('keeps a delivery in one open batch', function () {
    $delivery = assignedDelivery();
    $first = pickBatch($delivery);

    $second = PickBatch::create([
        'warehouse_id' => $this->warehouse->id,
    ]);

    expect(fn () => $second->operations()->attach($delivery->id))
        ->toThrow(ValidationException::class);

    expect(PickBatchOperation::withoutGlobalScopes()->where('open_operation_id', $delivery->id)->count())->toBe(1)
        ->and($first->refresh()->state)->toBe(PickBatchState::DRAFT);
});

it('refuses a confirmed delivery that is not ready', function () {
    $delivery = assignedDelivery(stock: 0, demand: 5);

    expect($delivery->state)->toBe(OperationState::CONFIRMED);

    $batch = PickBatch::create([
        'warehouse_id' => $this->warehouse->id,
    ]);

    try {
        $batch->operations()->attach($delivery->id);
        $this->fail('A confirmed delivery joined the batch.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['operations'][0])->toBe(__('inventories::pick-batches.errors.not-eligible'));
    }
});

it('may mix customers and names each delivery on the pick list', function () {
    $north = Partner::factory()->create([
        'company_id' => $this->company->id,
        'name'       => 'North <script>',
    ]);
    $south = Partner::factory()->create([
        'company_id' => $this->company->id,
        'name'       => 'South Yard',
    ]);

    $batch = pickBatch(
        assignedDelivery($north),
        assignedDelivery($south),
    );

    $rows = app(PickBatches::class)->pickList($batch);
    $customers = collect($rows)->flatMap(fn (array $row) => collect($row['lines'])->pluck('customer'));

    expect($customers->all())->toContain('North <script>', 'South Yard')
        ->and($rows)->toHaveCount(1)
        ->and($rows->first()['quantity'])->toBe(10.0);

    $html = view('inventories::pick-list', ['batch' => $batch, 'rows' => $rows])->render();

    expect($html)->toContain('North &lt;script&gt;')
        ->and($html)->not->toContain('North <script>');
});

it('validates the batch through the delivery workflow', function () {
    $batch = pickBatch(assignedDelivery(), assignedDelivery());
    $service = app(PickBatches::class);

    $service->start($batch);

    $result = $service->validate($batch->refresh());

    expect($result['failed'])->toBe([])
        ->and($result['done'])->toHaveCount(2)
        ->and($batch->refresh()->state)->toBe(PickBatchState::DONE);

    foreach ($batch->deliveries() as $delivery) {
        expect($delivery->state)->toBe(OperationState::DONE);
    }

    expect(PickBatchOperation::withoutGlobalScopes()->where('pick_batch_id', $batch->id)->whereNotNull('open_operation_id')->count())->toBe(0);
});

it('names a delivery that cannot be validated and leaves the batch in progress', function () {
    $good = assignedDelivery();
    $blocked = assignedDelivery();
    $batch = pickBatch($good, $blocked);
    $service = app(PickBatches::class);

    $service->start($batch);

    $blocked->moves()->update(['quantity' => 0]);

    $result = $service->validate($batch->refresh());

    expect($result['failed'])->toHaveKey($blocked->name)
        ->and($result['done'])->toContain($good->name)
        ->and($batch->refresh()->state)->toBe(PickBatchState::IN_PROGRESS)
        ->and($good->refresh()->state)->toBe(OperationState::DONE)
        ->and($blocked->refresh()->state)->toBe(OperationState::ASSIGNED);
});

it('reads a batch\'s deliveries without a company selected and without a trip', function () {
    $customer = Partner::factory()->create([
        'company_id' => $this->company->id,
        'name'       => 'Harbour',
    ]);

    $batch = pickBatch(assignedDelivery($customer));
    $batchId = $batch->getKey();

    Auth::guard('web')->logout();
    session()->forget(CompanyContext::SESSION_KEY);
    app()->forgetInstance(CompanyContext::class);

    $read = PickBatch::withoutGlobalScopes()->findOrFail($batchId)->deliveries();

    expect($read)->toHaveCount(1)
        ->and($read->first()->partner->name)->toBe('Harbour')
        ->and($read->first()->moves)->not->toBeEmpty()
        ->and(Schema::hasColumn('inventories_pick_batches', 'trip_id'))->toBeFalse();
});

it('starts the batch from its page', function () {
    $batch = pickBatch(assignedDelivery());

    Livewire::test(ViewPickBatch::class, ['record' => $batch->getKey()])
        ->assertOk()
        ->callAction('start')
        ->assertHasNoActionErrors();

    expect($batch->refresh()->state)->toBe(PickBatchState::IN_PROGRESS);
});
