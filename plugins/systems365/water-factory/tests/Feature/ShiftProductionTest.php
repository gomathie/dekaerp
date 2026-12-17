<?php

use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\LotQualityState;
use Systems365\Inventory\Models\Lot;
use Systems365\Manufacturing\Enums\ManufacturingOrderState;
use Systems365\Manufacturing\Models\Order;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\ShiftService;

require_once __DIR__.'/../Helpers/WaterFactoryHelper.php';

/**
 * Shift production (plan 11 WF-4). Submit creates one manufacturing order
 * and one held lot. A second submit with the same key returns the stored
 * row. Reverse is refused once any of the lot has left stock.
 */
beforeEach(function (): void {
    WaterFactoryHelper::install();
});

it('creates one manufacturing order and one held lot on submit', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);
    $shift = WaterFactoryHelper::draftShift($company, $ready);

    $submitted = app(ShiftService::class)->submit($shift, 'shift-key-1');

    $order = Order::withoutGlobalScopes()->find($submitted->order_id);
    $lot = Lot::withoutGlobalScopes()->find($submitted->lot_id);

    expect($submitted->state)->toBe(ShiftState::SUBMITTED)
        ->and($order)->not->toBeNull()
        ->and($order->state)->toBe(ManufacturingOrderState::DONE)
        ->and($lot)->not->toBeNull()
        ->and($lot->quality_state)->toBe(LotQualityState::HELD)
        ->and($lot->product_id)->toBe($ready['sachet']->id)
        ->and(Shift::withoutGlobalScopes()->where('company_id', $company->id)->where('state', ShiftState::SUBMITTED)->count())->toBe(1);
});

it('returns the stored shift when the same submission key is sent again', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);
    $shift = WaterFactoryHelper::draftShift($company, $ready);

    $first = app(ShiftService::class)->submit($shift, 'shift-key-replay');
    $second = app(ShiftService::class)->submit($shift->refresh(), 'shift-key-replay');

    expect($second->id)->toBe($first->id)
        ->and($second->order_id)->toBe($first->order_id)
        ->and(Order::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(1);
});

it('refuses to submit a shift without the submit permission', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);
    $shift = WaterFactoryHelper::draftShift($company, $ready);

    FilamentHelper::actingAsCompanyUser($company, ['create_water_factory_shift']);

    expect(fn () => app(ShiftService::class)->submit($shift, 'shift-key-noperm'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-allowed'));

    expect($shift->refresh()->state)->toBe(ShiftState::DRAFT);
});

it('refuses to submit another company shift', function (): void {
    $mine = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $theirs = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($theirs);
    $shift = WaterFactoryHelper::draftShift($theirs, $ready);

    FilamentHelper::actingAsCompanyUser($mine, ['submit_water_factory_shift']);

    expect(fn () => app(ShiftService::class)->submit($shift, 'shift-key-foreign'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.other-company'));
});

it('reverses a submitted shift while none of the lot has left', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);
    $shift = WaterFactoryHelper::draftShift($company, $ready);

    $submitted = app(ShiftService::class)->submit($shift, 'shift-key-reverse');
    $reversed = app(ShiftService::class)->reverse($submitted, 'wrong count');

    expect($reversed->state)->toBe(ShiftState::REVERSED)
        ->and($reversed->reverse_reason)->toBe('wrong count');
});
