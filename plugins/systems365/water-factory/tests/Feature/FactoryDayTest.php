<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\WaterFactory\Enums\DifferenceKind;
use Systems365\WaterFactory\Models\Difference;
use Systems365\WaterFactory\Models\FactoryDay;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\FactoryDays;
use Systems365\WaterFactory\Services\FlowSetup;
use Systems365\WaterFactory\Services\GateLoading;
use Systems365\WaterFactory\Services\GateSales;

require_once __DIR__.'/../Helpers/GateHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    WaterFactoryHelper::install();
});

/**
 * Plan 13 GF-8: closing the factory day. Opening + production - loads =
 * expected bags on the floor, against the floor count (scenario 8).
 */
function dayFactory(): array
{
    $ready = gateFactory(5000);
    FilamentHelper::actingAsCompanyUser($ready['company'], ['page_water_factory_manage_settings']);
    app(FlowSetup::class)->apply($ready['company'], ['gate_sales' => true, 'truck_deliveries' => false, 'day_close' => true]);
    FilamentHelper::actingAsCompanyUser($ready['company'], [
        GateSales::PERMISSION_SELL,
        GateSales::PERMISSION_LOAD,
        'create_invoice_payment',
        FactoryDays::PERMISSION_CLOSE,
    ]);

    return $ready;
}

function dayShift(array $ready, float $goodBags, string $state = 'submitted', string $key = 'shift-1'): Shift
{
    return Shift::query()->forceCreate([
        'company_id'  => $ready['company']->id,
        'shift_key'   => $key,
        'produced_on' => now()->toDateString(),
        'shift_name'  => 'Day',
        'product_id'  => $ready['sachet']->id,
        'good_bags'   => $goodBags,
        'state'       => $state,
    ]);
}

function dayOpening(array $ready, float $count): void
{
    FactoryDay::query()->forceCreate([
        'company_id'    => $ready['company']->id,
        'business_date' => now()->subDay()->toDateString(),
        'product_id'    => $ready['sachet']->id,
        'state'         => 'closed',
        'opening'       => 0, 'produced' => 0, 'loaded_gate' => 0, 'loaded_trucks' => 0,
        'expected'      => $count, 'floor_count' => $count, 'variance' => 0,
        'closed_at'     => now()->subDay(),
    ]);
}

function onHand(array $ready): float
{
    return (float) ProductQuantity::withoutGlobalScopes()
        ->where('product_id', $ready['sachet']->id)
        ->sum('quantity');
}

it('works out the expected bags from the opening, production and loads (scenario 8)', function (): void {
    $ready = dayFactory();
    dayOpening($ready, 500);
    dayShift($ready, 4500);
    $sale = gateSale($ready, 4000);
    app(GateLoading::class)->load($sale, 4000, 'load-1');

    $figures = app(FactoryDays::class)->figures($ready['company'], now());

    expect($figures['opening'])->toBe(500.0)
        ->and($figures['produced'])->toBe(4500.0)
        ->and($figures['loaded_gate'])->toBe(4000.0)
        ->and($figures['expected'])->toBe(1000.0)
        ->and($figures['open_shifts'])->toBe(0);
});

it('closes a day that counts as expected, with no difference and no stock written', function (): void {
    $ready = dayFactory();
    dayOpening($ready, 500);
    dayShift($ready, 4500);
    $before = onHand($ready);

    $day = app(FactoryDays::class)->close($ready['company'], now(), 5000);

    expect((float) $day->variance)->toBe(0.0)
        ->and($day->difference_id)->toBeNull()
        ->and(onHand($ready))->toBe($before);
});

it('records a water shortage the manager decides later', function (): void {
    $ready = dayFactory();
    dayOpening($ready, 500);
    dayShift($ready, 4500);

    $day = app(FactoryDays::class)->close($ready['company'], now(), 4980);

    $difference = Difference::withoutGlobalScopes()->find($day->difference_id);

    expect((float) $day->variance)->toBe(-20.0)
        ->and($difference->kind)->toBe(DifferenceKind::WATER_SHORT)
        ->and((float) $difference->quantity)->toBe(20.0);
});

it('returns the stored day when the close is sent twice', function (): void {
    $ready = dayFactory();
    dayShift($ready, 100);

    $first = app(FactoryDays::class)->close($ready['company'], now(), 100);
    $again = app(FactoryDays::class)->close($ready['company'], now(), 90);

    expect($again->id)->toBe($first->id)
        ->and((float) $again->floor_count)->toBe(100.0)
        ->and(FactoryDay::withoutGlobalScopes()->where('company_id', $ready['company']->id)->count())->toBe(1);
});

it('refuses to close while a shift of that day is still open', function (): void {
    $ready = dayFactory();
    dayShift($ready, 100, 'draft');

    expect(fn () => app(FactoryDays::class)->close($ready['company'], now(), 100))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.day-has-open-shift'));
});

it('does not wait for loads that still need an invoice', function (): void {
    $ready = dayFactory();
    dayShift($ready, 100);
    app(GateLoading::class)->loadWithoutInvoice($ready['company'], [
        'product_id' => $ready['sachet']->id, 'quantity' => 40, 'driver_name' => 'Kofi', 'vehicle_registration' => 'GR 1',
    ], 'nl-1');

    $day = app(FactoryDays::class)->close($ready['company'], now(), 60);

    expect((float) $day->loaded_gate)->toBe(40.0)
        ->and((float) $day->variance)->toBe(0.0);
});

it('refuses a future day and a part of a bag', function (): void {
    $ready = dayFactory();

    expect(fn () => app(FactoryDays::class)->close($ready['company'], now()->addDay(), 10))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.day-in-future'))
        ->and(fn () => app(FactoryDays::class)->close($ready['company'], now(), 10.5))
        ->toThrow(ValidationException::class);
});

it('refuses when the company does not close days, or for someone without the right', function (): void {
    $ready = dayFactory();
    FilamentHelper::actingAsCompanyUser($ready['company'], ['page_water_factory_manage_settings']);
    app(FlowSetup::class)->apply($ready['company'], ['day_close' => false]);
    FilamentHelper::actingAsCompanyUser($ready['company'], [FactoryDays::PERMISSION_CLOSE]);

    expect(fn () => app(FactoryDays::class)->close($ready['company'], now(), 10))->toThrow(Exception::class);

    FilamentHelper::actingAsCompanyUser($ready['company'], ['page_water_factory_manage_settings']);
    app(FlowSetup::class)->apply($ready['company'], ['day_close' => true]);
    FilamentHelper::actingAsCompanyUser($ready['company'], []);

    expect(fn () => app(FactoryDays::class)->close($ready['company'], now(), 10))->toThrow(Exception::class);
});

it('refuses another company\'s day', function (): void {
    $ready = dayFactory();
    $other = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    expect(fn () => app(FactoryDays::class)->close($other, now(), 10))->toThrow(Exception::class);
});

it('opens the factory days page for a role holding the names Shield generates', function (): void {
    $ready = dayFactory();

    FilamentHelper::actingAsCompanyUser($ready['company'], ['view_any_water_factory_factory::day', FactoryDays::PERMISSION_CLOSE]);

    expect(auth()->user()->can('viewAny', FactoryDay::class))->toBeTrue()
        ->and(auth()->user()->can('close', FactoryDay::class))->toBeTrue();

    FilamentHelper::bootAdminPanel();

    $generated = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => array_column($resource['permissions'] ?? [], 'key'))
        ->all();

    expect($generated)
        ->toContain('view_any_water_factory_factory::day')
        ->toContain(FactoryDays::PERMISSION_CLOSE);
});

it('opens a day at the last count plus what moved on the days nobody closed', function (): void {
    $ready = dayFactory();
    $shift = dayShift($ready, 300, key: 'shift-yesterday');
    $shift->forceFill(['produced_on' => now()->subDay()->toDateString()])->save();

    $figures = app(FactoryDays::class)->figures($ready['company'], now());

    expect($figures['opening'])->toBe(300.0)
        ->and($figures['expected'])->toBe(300.0)
        ->and($figures['unclosed_before'])->toBeTrue();

    dayOpening($ready, 280);

    $closed = app(FactoryDays::class)->figures($ready['company'], now());

    expect($closed['opening'])->toBe(280.0)
        ->and($closed['unclosed_before'])->toBeFalse();
});
