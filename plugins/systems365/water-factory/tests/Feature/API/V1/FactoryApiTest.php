<?php

use Illuminate\Testing\TestResponse;
use Systems365\Inventory\Enums\LotQualityState;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Manufacturing\Models\Order;
use Systems365\Support\Models\Company;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\QcResult;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\ShiftService;

require_once __DIR__.'/../../../Helpers/WaterFactoryHelper.php';

/**
 * Shift entry and batch check from the mobile app (2026-12-19), through
 * ShiftService, BatchReleaseService and LotQuality.
 */
beforeEach(function (): void {
    WaterFactoryHelper::install();
    $this->company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $this->ready = WaterFactoryHelper::factory($this->company);
});

/** The app's sign-in: a real token and nobody on the web guard. */
function factoryToken(array $permissions, array $abilities = ['read', 'write']): string
{
    $user = CompanyHelper::actingAsCompanyUser(test()->company, $permissions);

    return SecurityHelper::appToken($user, $abilities);
}

function factoryCall(string $token, string $method, string $route, array $body = [], array $parameters = [], ?string $key = null): TestResponse
{
    return test()->withToken($token)
        ->withHeaders(['X-Company-Id' => (string) test()->company->id, 'Idempotency-Key' => (string) $key])
        ->json($method, route('admin.api.v1.water-factory.'.$route, $parameters), $body);
}

function heldBatch(string $key = 'made-1'): Lot
{
    $shift = app(ShiftService::class)->submit(WaterFactoryHelper::draftShift(test()->company, test()->ready), $key);

    return Lot::withoutGlobalScopes()->findOrFail($shift->lot_id);
}

function checkResults(array $overrides = []): array
{
    return array_map(
        fn (string $key): array => ['check_id' => $key, 'passed' => true, 'value' => 'ok', ...($overrides[$key] ?? [])],
        CompanySetting::DEFAULT_CHECKLIST,
    );
}

function shiftBody(array $overrides = []): array
{
    $ready = test()->ready;

    return [
        'submission_key'    => 'phone-1',
        'product_id'        => $ready['sachet']->id,
        'produced_on'       => today()->toDateString(),
        'shift_name'        => 'morning',
        'good_quantity'     => 4,
        'rejected_quantity' => 6,
        'film_lot_id'       => $ready['filmLot']->id,
        'materials'         => [
            ['product_id' => $ready['film']->id, 'quantity' => 4.5],
            ['product_id' => $ready['packing']->id, 'quantity' => 4],
            ['product_id' => $ready['label']->id, 'quantity' => 121],
        ],
        ...$overrides,
    ];
}

function shiftPermissions(): array
{
    return ['create_water_factory_shift', 'submit_water_factory_shift'];
}

it('lists batches waiting for a check and shows one with the company\'s checklist', function (): void {
    $lot = heldBatch();
    $token = factoryToken(['release_inventory_lot']);

    factoryCall($token, 'GET', 'batches.index', parameters: ['filter' => ['quality_state' => 'pending']])
        ->assertOk()
        ->assertJsonPath('data.0.lot.id', $lot->id)
        ->assertJsonPath('data.0.quality_state', 'held')
        ->assertJsonPath('meta.total', 1);

    factoryCall($token, 'GET', 'batches.show', parameters: ['lot' => $lot->id])
        ->assertOk()
        ->assertJsonCount(count(CompanySetting::DEFAULT_CHECKLIST), 'data.checks')
        ->assertJsonPath('data.checks.0', ['id' => 'seal-test', 'label' => __('water-factory::checklist.seal-test'), 'kind' => 'pass_fail']);
});

it('releases a batch once when every check passed', function (): void {
    $lot = heldBatch();
    $token = factoryToken(['release_inventory_lot']);
    $body = ['results' => checkResults(['ph' => ['value' => 7.1, 'note' => 'second sample']])];

    factoryCall($token, 'POST', 'batches.release', $body, ['lot' => $lot->id], 'rel-1')->assertOk()->assertJsonPath('data.quality_state', 'released');
    factoryCall($token, 'POST', 'batches.release', $body, ['lot' => $lot->id], 'rel-1')->assertOk()->assertJsonPath('data.quality_state', 'released');
    factoryCall($token, 'POST', 'batches.release', $body, ['lot' => $lot->id], 'rel-2')
        ->assertStatus(422)
        ->assertJsonPath('errors.lot.0', __('water-factory::api.not-waiting'));

    expect(QcResult::withoutGlobalScopes()->where('lot_id', $lot->id)->count())->toBe(count(CompanySetting::DEFAULT_CHECKLIST))
        ->and(QcResult::withoutGlobalScopes()->where('lot_id', $lot->id)->where('check_key', 'ph')->value('result'))->toBe('7.1 · second sample');
});

it('names the failed or missing checks and keeps the batch held', function (): void {
    $lot = heldBatch();
    $token = factoryToken(['release_inventory_lot']);

    factoryCall($token, 'POST', 'batches.release', ['results' => checkResults(['seal-test' => ['passed' => false]])], ['lot' => $lot->id])
        ->assertStatus(422)
        ->assertJsonPath('errors.results.0', __('water-factory::api.not-passed', ['checks' => __('water-factory::checklist.seal-test')]));

    factoryCall($token, 'POST', 'batches.release', ['results' => array_slice(checkResults(), 1)], ['lot' => $lot->id])
        ->assertStatus(422)
        ->assertJsonValidationErrors('results');

    expect($lot->refresh()->quality_state)->toBe(LotQualityState::HELD);
});

it('holds a batch only with a reason, and takes a released one back', function (): void {
    $lot = heldBatch();
    $token = factoryToken(['release_inventory_lot']);

    factoryCall($token, 'POST', 'batches.hold', [], ['lot' => $lot->id])->assertStatus(422)->assertJsonValidationErrors('reason');
    factoryCall($token, 'POST', 'batches.hold', ['reason' => 'Leaks'], ['lot' => $lot->id])->assertOk()->assertJsonPath('data.quality_state', 'held');
    factoryCall($token, 'POST', 'batches.release', ['results' => checkResults()], ['lot' => $lot->id])->assertOk();
    factoryCall($token, 'POST', 'batches.hold', ['reason' => 'Recall'], ['lot' => $lot->id])->assertOk()->assertJsonPath('data.quality_state', 'held');
});

it('sends why a person held a batch, and nothing for one only waiting after production', function (): void {
    $lot = heldBatch();
    $token = factoryToken(['release_inventory_lot']);

    factoryCall($token, 'GET', 'batches.index')->assertOk()->assertJsonPath('data.0', fn (array $row): bool => array_key_exists('reason', $row) && $row['reason'] === null);
    factoryCall($token, 'GET', 'batches.show', parameters: ['lot' => $lot->id])->assertOk()->assertJsonPath('data.reason', null);

    factoryCall($token, 'POST', 'batches.hold', ['reason' => 'Leaks'], ['lot' => $lot->id])->assertOk()->assertJsonPath('data.reason', 'Leaks');
    factoryCall($token, 'POST', 'batches.hold', ['reason' => 'Leaks, second look'], ['lot' => $lot->id])->assertOk();
    factoryCall($token, 'GET', 'batches.index')->assertOk()->assertJsonPath('data.0.reason', 'Leaks, second look');
    factoryCall($token, 'GET', 'batches.show', parameters: ['lot' => $lot->id])->assertOk()->assertJsonPath('data.reason', 'Leaks, second look');

    factoryCall($token, 'POST', 'batches.release', ['results' => checkResults()], ['lot' => $lot->id])->assertOk()->assertJsonPath('data.reason', null);
});

it('keeps batches from an operator, a read-only token, another company and a factory switched off', function (): void {
    $lot = heldBatch();

    factoryCall(factoryToken(shiftPermissions()), 'GET', 'batches.index')->assertForbidden();
    factoryCall(factoryToken(shiftPermissions()), 'POST', 'batches.release', ['results' => checkResults()], ['lot' => $lot->id])->assertForbidden();
    factoryCall(factoryToken(['release_inventory_lot'], ['read']), 'POST', 'batches.hold', ['reason' => 'x'], ['lot' => $lot->id])->assertForbidden();

    $own = $this->company;
    $this->company = CompanyHelper::asNobody(fn (): Company => WaterFactoryHelper::enable(WaterFactoryHelper::company()));
    factoryCall(factoryToken(['release_inventory_lot']), 'GET', 'batches.show', parameters: ['lot' => $lot->id])->assertNotFound();
    factoryCall(factoryToken(['release_inventory_lot']), 'POST', 'batches.release', ['results' => checkResults()], ['lot' => $lot->id])->assertNotFound();

    $this->company = CompanyHelper::asNobody(fn (): Company => WaterFactoryHelper::disable($own));
    factoryCall(factoryToken(['release_inventory_lot']), 'GET', 'batches.index')->assertForbidden();

    expect($lot->refresh()->quality_state)->toBe(LotQualityState::HELD);
});

it('submits a shift once, with the materials really used and a held batch', function (): void {
    $token = factoryToken(shiftPermissions());

    $first = factoryCall($token, 'POST', 'shifts.store', shiftBody())->assertCreated()->assertJsonPath('data.state', 'submitted');
    $again = factoryCall($token, 'POST', 'shifts.store', shiftBody())->assertOk();
    factoryCall($token, 'POST', 'shifts.store', shiftBody(['good_quantity' => 5]))->assertStatus(409);

    $film = (float) ProductQuantity::withoutGlobalScopes()
        ->where('product_id', $this->ready['film']->id)
        ->where('location_id', $this->ready['warehouse']->lot_stock_location_id)
        ->sum('quantity');

    expect($again->json('data'))->toBe($first->json('data'))
        ->and(Shift::withoutGlobalScopes()->where('company_id', $this->company->id)->count())->toBe(1)
        ->and(Lot::withoutGlobalScopes()->find($first->json('data.lot.id'))->quality_state)->toBe(LotQualityState::HELD)
        ->and($film)->toBe(45.5);
});

it('leaves nothing behind when a shift is refused', function (string $case, string $field): void {
    $materials = shiftBody()['materials'];

    $change = match ($case) {
        'an order is named'       => ['manufacturing_order_id' => 1],
        'an unknown shift name'   => ['shift_name' => 'dawn'],
        'a material is missing'   => ['materials' => array_slice($materials, 1)],
        'a foreign material'      => ['materials' => [...$materials, ['product_id' => 999999, 'quantity' => 1]]],
        'the film lot is missing' => ['film_lot_id' => null],
        'no such product'         => ['product_id' => 999999],
    };

    factoryCall(factoryToken(shiftPermissions()), 'POST', 'shifts.store', shiftBody($change))
        ->assertStatus(422)
        ->assertJsonValidationErrors($field);

    expect(Shift::withoutGlobalScopes()->where('company_id', $this->company->id)->count())->toBe(0)
        ->and(Order::withoutGlobalScopes()->where('company_id', $this->company->id)->count())->toBe(0);
})->with([
    ['an order is named', 'manufacturing_order_id'],
    ['an unknown shift name', 'shift_name'],
    ['a material is missing', 'materials'],
    ['a foreign material', 'materials'],
    ['the film lot is missing', 'film_lot_id'],
    ['no such product', 'product_id'],
]);

it('refuses a second record of the same day and shift', function (): void {
    $token = factoryToken(shiftPermissions());

    factoryCall($token, 'POST', 'shifts.store', shiftBody())->assertCreated();
    factoryCall($token, 'POST', 'shifts.store', shiftBody(['submission_key' => 'phone-2']))
        ->assertStatus(422)
        ->assertJsonPath('errors.shift_name.0', __('water-factory::api.shift-exists'));
});

it('needs both the create and the submit permission for a shift', function (): void {
    factoryCall(factoryToken(['create_water_factory_shift']), 'POST', 'shifts.store', shiftBody())->assertForbidden();
    factoryCall(factoryToken(['submit_water_factory_shift']), 'POST', 'shifts.store', shiftBody())->assertForbidden();
});

it('offers the shift names, products and their materials', function (): void {
    $data = factoryCall(factoryToken(shiftPermissions()), 'GET', 'shifts.form-options')->assertOk()->json('data');
    $sachet = collect($data['products'])->firstWhere('id', $this->ready['sachet']->id);
    $film = collect($sachet['components'])->firstWhere('product_id', $this->ready['film']->id);

    expect($data['shift_names'])->toBe(CompanySetting::DEFAULT_SHIFTS)
        ->and($film['needs_lot'])->toBeTrue()
        ->and($film['lots'])->toBe([['id' => $this->ready['filmLot']->id, 'name' => 'FILM-1']]);
});
