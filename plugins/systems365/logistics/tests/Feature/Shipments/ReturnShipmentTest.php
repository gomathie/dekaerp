<?php

use Illuminate\Auth\Access\AuthorizationException;
use Systems365\Account\Models\Incoterm;
use Systems365\Logistics\Enums\ShipmentEventType;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Exceptions\CannotCreateReturn;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\ShipmentLine;
use Systems365\Logistics\Services\ShipmentWorkflow;
use Systems365\Partner\Models\Partner;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

beforeEach(function () {
    LogisticsHelper::install();
});

/**
 * Pin the refusal message, not only the class: the service refuses for
 * three different reasons.
 */
function expectReturnRefusal(callable $call, string $message): void
{
    try {
        $call();
    } catch (CannotCreateReturn $exception) {
        expect($exception->getMessage())->toBe($message);

        return;
    }

    test()->fail('Expected the return to be refused.');
}

it('creates a draft return on the reversed route, with the same cargo and incoterm, linked to the original (WP-24)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $pickup = Partner::factory()->create(['company_id' => $company->id]);
    $delivery = Partner::factory()->create(['company_id' => $company->id]);
    $incoterm = Incoterm::factory()->create(['code' => 'DAP', 'name' => 'Delivered at Place']);

    $original = LogisticsHelper::shipment($company, [
        'state'               => ShipmentState::DELIVERED,
        'pickup_address_id'   => $pickup->id,
        'delivery_address_id' => $delivery->id,
        'origin_label'        => 'Tema port',
        'destination_label'   => 'Lusaka depot',
        'incoterm_id'         => $incoterm->id,
    ]);
    ShipmentLine::create(['shipment_id' => $original->id, 'description' => 'Pallets', 'quantity' => 4, 'weight_kg' => 800, 'volume_m3' => 2]);

    $return = app(ShipmentWorkflow::class)->createReturn($original);

    expect($return->state)->toBe(ShipmentState::DRAFT)
        ->and($return->return_of_id)->toBe($original->id)
        ->and($return->company_id)->toBe($company->id)
        ->and($return->customer_id)->toBe($original->customer_id)
        ->and($return->pickup_address_id)->toBe($delivery->id)
        ->and($return->delivery_address_id)->toBe($pickup->id)
        ->and($return->origin_label)->toBe('Lusaka depot')
        ->and($return->destination_label)->toBe('Tema port')
        ->and($return->incoterm_id)->toBe($incoterm->id)
        ->and($return->lines()->count())->toBe(1)
        ->and((float) $return->fresh()->total_weight_kg)->toBe(800.0)
        ->and($return->events()->first()->type)->toBe(ShipmentEventType::CREATED)
        ->and($original->fresh()->state)->toBe(ShipmentState::DELIVERED)
        ->and($original->returns()->pluck('id')->all())->toBe([$return->id]);
});

it('creates a return from a shipment that could not be delivered (WP-24)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $original = LogisticsHelper::shipment($company, ['state' => ShipmentState::FAILED_DELIVERY]);

    $return = app(ShipmentWorkflow::class)->createReturn($original);

    expect($return->return_of_id)->toBe($original->id)
        ->and($original->fresh()->state)->toBe(ShipmentState::FAILED_DELIVERY);
});

it('refuses a return from a shipment that is not delivered or failed (WP-24)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    foreach ([ShipmentState::CONFIRMED, ShipmentState::IN_TRANSIT, ShipmentState::CANCELLED] as $state) {
        $shipment = LogisticsHelper::shipment($company, ['state' => $state]);

        expectReturnRefusal(fn () => app(ShipmentWorkflow::class)->createReturn($shipment), __('logistics::exceptions.return-not-allowed', [
            'shipment' => $shipment->name,
            'state'    => $state->getLabel(),
        ]));
    }

    expect(Shipment::query()->whereNotNull('return_of_id')->count())->toBe(0);
});

it('refuses a second open return, and allows one once the first is cancelled (WP-24)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $original = LogisticsHelper::shipment($company, ['state' => ShipmentState::DELIVERED]);
    $workflow = app(ShipmentWorkflow::class);

    $first = $workflow->createReturn($original);

    expectReturnRefusal(fn () => $workflow->createReturn($original), __('logistics::exceptions.return-exists', [
        'shipment' => $original->name,
        'return'   => $first->name,
    ]));

    $workflow->cancel($first);

    expect($workflow->createReturn($original)->return_of_id)->toBe($original->id);
});

it('refuses to return a return (WP-24)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $original = LogisticsHelper::shipment($company, ['state' => ShipmentState::DELIVERED]);
    $return = app(ShipmentWorkflow::class)->createReturn($original);
    $return->forceFill(['state' => ShipmentState::DELIVERED])->save();

    expectReturnRefusal(fn () => app(ShipmentWorkflow::class)->createReturn($return), __('logistics::exceptions.return-of-return', [
        'shipment' => $return->name,
    ]));
});

it('refuses a return to a user who may not create shipments (WP-24)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $original = LogisticsHelper::shipment($company, ['state' => ShipmentState::DELIVERED]);

    CompanyHelper::actingAsCompanyUser($company, ['view_any_logistics_shipment', 'view_logistics_shipment', 'update_logistics_shipment']);

    expect(fn () => app(ShipmentWorkflow::class)->createReturn($original))->toThrow(AuthorizationException::class);
});

it('keeps the return link out of mass assignment (WP-24)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $original = LogisticsHelper::shipment($company, ['state' => ShipmentState::DELIVERED]);

    // Shipment::create(), not the factory: factories fill unguarded.
    $shipment = Shipment::create([
        'company_id'   => $company->id,
        'customer_id'  => $original->customer_id,
        'return_of_id' => $original->id,
    ]);

    expect($shipment->fresh()->return_of_id)->toBeNull();
});
