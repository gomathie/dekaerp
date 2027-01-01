<?php

namespace App\Support\Demo;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\ShipmentCharge;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\DispatchService;
use Systems365\Logistics\Services\ShipmentWorkflow;
use Systems365\Logistics\Support\LogisticsAccess;
use Throwable;

/**
 * Shipments in every common state, walked through the shipment workflow
 * one step at a time (each step writes its history event), with charges,
 * and one trip assigned and started through the dispatch service.
 */
class DemoLogistics
{
    /** The path a shipment takes to each final state. */
    protected const PATHS = [
        'delivered' => [ShipmentState::CONFIRMED, ShipmentState::AWAITING_PICKUP, ShipmentState::PICKED_UP, ShipmentState::IN_TRANSIT, ShipmentState::OUT_FOR_DELIVERY, ShipmentState::DELIVERED],
        'transit'   => [ShipmentState::CONFIRMED, ShipmentState::AWAITING_PICKUP, ShipmentState::PICKED_UP, ShipmentState::IN_TRANSIT],
        'failed'    => [ShipmentState::CONFIRMED, ShipmentState::AWAITING_PICKUP, ShipmentState::PICKED_UP, ShipmentState::IN_TRANSIT, ShipmentState::OUT_FOR_DELIVERY, ShipmentState::FAILED_DELIVERY],
        'hold'      => [ShipmentState::CONFIRMED, ShipmentState::ON_HOLD],
        'confirmed' => [ShipmentState::CONFIRMED],
        'draft'     => [],
        'cancelled' => [ShipmentState::CANCELLED],
    ];

    protected DemoPopulator $demo;

    public function run(DemoPopulator $demo): string
    {
        $this->demo = $demo;
        $companyId = $demo->company()->id;

        if (! $demo->installedPlugin('logistics') || ! LogisticsAccess::enabledFor($companyId)) {
            return 'skipped: Logistics is not switched on for this company.';
        }

        if (Shipment::withoutGlobalScopes()->where('company_id', $companyId)->where('customer_reference', 'like', DemoPopulator::REF.'L%')->exists()) {
            return 'skipped: shipments already there.';
        }

        $plan = [
            'delivered', 'delivered', 'delivered', 'delivered', 'delivered', 'delivered', 'delivered', 'delivered',
            'transit', 'failed', 'hold', 'confirmed', 'confirmed', 'confirmed', 'draft', 'cancelled',
        ];
        $routes = [['Tema', 'Kumasi'], ['Accra', 'Takoradi'], ['Tema', 'Tamale'], ['Accra', 'Ho'], ['Kasoa', 'Cape Coast']];
        $confirmed = [];

        foreach ($plan as $index => $outcome) {
            $pickup = $outcome === 'delivered'
                ? now()->subDays(165 - $index * 20)->setTime(8, 0)
                : now()->addDays(1 + $index % 3)->setTime(8, 0);
            $route = $routes[$index % count($routes)];
            $customer = $this->demo->contact($this->demo->profile()->customers()[$index % count($this->demo->profile()->customers())][0]) ?? throw new \RuntimeException('Run the contacts section first.');

            $shipment = Shipment::query()->create([
                'customer_reference'   => sprintf('%sL%02d', DemoPopulator::REF, $index + 1),
                'origin_label'         => $route[0],
                'destination_label'    => $route[1],
                'planned_pickup_at'    => $pickup,
                'expected_delivery_at' => $pickup->copy()->addDays(2),
                'declared_value'       => 5000 + $index * 750,
                'total_packages'       => 20 + $index * 4,
                'total_weight_kg'      => 400 + $index * 80,
                'customer_id'          => $customer->id,
                'currency_id'          => $this->demo->company()->currency_id,
                'company_id'           => $companyId,
            ]);

            ShipmentCharge::query()->create([
                'shipment_id' => $shipment->id,
                'description' => 'Haulage '.$route[0].' to '.$route[1],
                'quantity'    => 1,
                'price_unit'  => 1200 + $index * 150,
                'discount'    => 0,
                'is_billable' => true,
                'currency_id' => $shipment->currency_id,
                'company_id'  => $companyId,
            ]);

            $this->walk($shipment, self::PATHS[$outcome], $pickup);

            if ($outcome === 'confirmed') {
                $confirmed[] = $shipment->refresh();
            }
        }

        $trip = $this->trip(array_slice($confirmed, 0, 2));

        return count($plan).' shipments with charges'.($trip ? ', 1 trip on the road.' : '.');
    }

    /**
     * @param  list<ShipmentState>  $path
     */
    protected function walk(Shipment $shipment, array $path, Carbon $pickup): void
    {
        $workflow = app(ShipmentWorkflow::class);

        foreach ($path as $state) {
            $shipment = $shipment->refresh();
            $at = match ($state) {
                ShipmentState::PICKED_UP => $pickup,
                ShipmentState::DELIVERED => $pickup->copy()->addDays(1)->setTime(15, 0),
                default                  => $pickup,
            };

            // The workflow keeps a time already set (??=), so a delivered
            // shipment from last month says last month.
            if ($state === ShipmentState::PICKED_UP && $pickup->isPast()) {
                $shipment->actual_pickup_at = $at;
            }

            if ($state === ShipmentState::DELIVERED) {
                $shipment->actual_delivery_at = $at;
            }

            $ability = match ($state) {
                ShipmentState::CONFIRMED => 'confirm',
                ShipmentState::CANCELLED => 'cancel',
                default                  => 'update',
            };

            $workflow->transition($shipment, $state, ['ability' => $ability, 'occurred_at' => $at->isPast() ? $at : now()]);
        }
    }

    /**
     * @param  list<Shipment>  $shipments
     */
    protected function trip(array $shipments): ?Trip
    {
        $companyId = $this->demo->company()->id;
        $vehicle = Vehicle::withoutGlobalScopes()->where('company_id', $companyId)->where('registration_no', $this->demo->profile()->vehicles()[0][0])->first();
        $driver = Driver::withoutGlobalScopes()->where('company_id', $companyId)->where('name', 'Nana Agyeman')->first();

        if (! $vehicle || ! $driver || $shipments === []) {
            return null;
        }

        try {
            return DB::transaction(function () use ($shipments, $vehicle, $driver, $companyId): Trip {
                $trip = Trip::query()->create([
                    'planned_start_at' => now()->addHour(),
                    'planned_end_at'   => now()->addDays(2),
                    'vehicle_id'       => $vehicle->id,
                    'driver_id'        => $driver->id,
                    'dispatcher_id'    => $this->demo->user()->id,
                    'notes'            => 'Northstar weekly northern run',
                    'company_id'       => $companyId,
                ]);

                $dispatch = app(DispatchService::class);
                $dispatch->assign($trip, $shipments);
                $dispatch->dispatch($trip->refresh());

                return $trip->refresh();
            });
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
