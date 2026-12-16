<?php

use Illuminate\Support\Facades\Http;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Logistics\Enums\RoutingSource;
use Systems365\Logistics\Enums\ShipmentEventSource;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Enums\StopType;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Exceptions\RoutingRefused;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\Stop;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Routing\RoutingSettings;
use Systems365\Logistics\Services\DispatchService;
use Systems365\Logistics\Services\RoutePlanner;
use Systems365\Logistics\Services\ShipmentWorkflow;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

/**
 * WP-18 (G5, D18): stop order, planned distance and arrival times.
 */
beforeEach(function () {
    LogisticsHelper::install();

    $this->company = LogisticsHelper::enable(LogisticsHelper::company());

    CompanyHelper::actingAsCompanyUser($this->company, [
        'update_logistics_trip',
        'assign_logistics_shipment',
    ]);
});

/**
 * A planned trip carrying the given number of shipments, each with a pickup
 * and a delivery stop, in the order DispatchService writes them.
 */
function routedTrip($company, int $shipments = 1): Trip
{
    $trip = Trip::create([
        'company_id'       => $company->id,
        'state'            => TripState::PLANNED,
        'vehicle_id'       => Vehicle::factory()->create(['company_id' => $company->id])->id,
        'driver_id'        => Driver::factory()->create(['company_id' => $company->id, 'license_expires_at' => now()->addYear()])->id,
        'planned_start_at' => now()->setTime(8, 0)->addDay(),
    ]);

    $loaded = collect(range(1, $shipments))->map(function () use ($company) {
        $shipment = LogisticsHelper::shipment($company);

        app(ShipmentWorkflow::class)->transition($shipment, ShipmentState::CONFIRMED, [
            'source' => ShipmentEventSource::SYSTEM,
        ]);

        return $shipment->refresh();
    });

    app(DispatchService::class)->assign($trip, $loaded);

    return $trip->refresh();
}

/**
 * @return list<Stop>
 */
function routeStops(Trip $trip): array
{
    return app(RoutePlanner::class)->stops($trip)->values()->all();
}

function useRoutingServer($company, string $url = 'https://93.184.216.34'): void
{
    CompanySetting::forCompany($company->id)->forceFill([
        'routing_provider' => RoutingSource::OSRM,
        'routing_options'  => ['base_url' => $url],
    ])->save();
}

function placeStops(Trip $trip): void
{
    foreach (routeStops($trip) as $index => $stop) {
        $stop->forceFill(['latitude' => 5.6 + $index / 100, 'longitude' => -0.2 + $index / 100])->save();
    }
}

it('moves a stop and renumbers the route', function () {
    $trip = routedTrip($this->company, 2);
    [$pickup1, $delivery1, $pickup2] = routeStops($trip);

    app(RoutePlanner::class)->move($pickup2, -1);

    expect(collect(routeStops($trip))->pluck('id')->all())->toBe([$pickup1->id, $pickup2->id, $delivery1->id, routeStops($trip)[3]->id])
        ->and(collect(routeStops($trip))->pluck('sequence')->map(fn ($value) => (int) $value)->all())->toBe([1, 2, 3, 4]);
});

it('refuses to put a delivery before its own pickup', function () {
    $trip = routedTrip($this->company);
    [, $delivery] = routeStops($trip);

    expect(fn () => app(RoutePlanner::class)->move($delivery, -1))
        ->toThrow(RoutingRefused::class, __('logistics::routing.refusals.delivery-before-pickup'));
});

it('refuses to move a locked stop', function () {
    $trip = routedTrip($this->company, 2);
    [, $delivery1, $pickup2] = routeStops($trip);

    app(RoutePlanner::class)->setLocked($delivery1, true);

    expect(fn () => app(RoutePlanner::class)->move($pickup2, -1))
        ->toThrow(RoutingRefused::class, __('logistics::routing.refusals.stop-locked'));
});

it('refuses to change the route of a finished trip', function () {
    $trip = routedTrip($this->company);
    [$pickup] = routeStops($trip);

    $trip->forceFill(['state' => TripState::COMPLETED])->save();

    expect(fn () => app(RoutePlanner::class)->setLocked($pickup, true))
        ->toThrow(RoutingRefused::class, __('logistics::routing.refusals.trip-closed'));
});

it('sums distances typed by hand into the trip’s planned distance', function () {
    $trip = routedTrip($this->company, 2);
    [, $delivery1, $pickup2, $delivery2] = routeStops($trip);

    $planner = app(RoutePlanner::class);
    $planner->setLeg($delivery1, 12.5, null, null);
    $planner->setLeg($pickup2, 3, null, null);
    $planner->setLeg($delivery2, 20.25, 5.61, -0.19);

    $trip->refresh();

    expect((float) $trip->planned_distance_km)->toBe(35.75)
        ->and($trip->routing_source)->toBe(RoutingSource::MANUAL);
});

it('refuses a negative distance and half a position', function () {
    $trip = routedTrip($this->company);
    [, $delivery] = routeStops($trip);

    expect(fn () => app(RoutePlanner::class)->setLeg($delivery, -1, null, null))
        ->toThrow(RoutingRefused::class, __('logistics::routing.refusals.negative-distance'))
        ->and(fn () => app(RoutePlanner::class)->setLeg($delivery, 1, 5.6, null))
        ->toThrow(RoutingRefused::class, __('logistics::routing.refusals.bad-coordinates'));
});

it('refuses to plan with the routing server while the company plans by hand', function () {
    $trip = routedTrip($this->company);

    expect(RoutingSettings::sourceFor($this->company->id))->toBe(RoutingSource::MANUAL)
        ->and(fn () => app(RoutePlanner::class)->plan($trip))
        ->toThrow(RoutingRefused::class, __('logistics::routing.refusals.manual-cannot-plan'));
});

it('refuses to plan while a stop has no position', function () {
    Http::fake();
    useRoutingServer($this->company);
    $trip = routedTrip($this->company);

    expect(fn () => app(RoutePlanner::class)->plan($trip))
        ->toThrow(RoutingRefused::class);

    Http::assertNothingSent();
});

it('plans distances and arrival times from the routing server', function () {
    Http::preventStrayRequests();
    Http::fake([
        '93.184.216.34/route/v1/*' => Http::response([
            'code'   => 'Ok',
            'routes' => [['legs' => [['distance' => 12500, 'duration' => 1800]]]],
        ]),
    ]);

    useRoutingServer($this->company);
    $trip = routedTrip($this->company);
    placeStops($trip);

    app(RoutePlanner::class)->plan($trip);

    $trip->refresh();
    [$pickup, $delivery] = routeStops($trip);

    expect((float) $trip->planned_distance_km)->toBe(12.5)
        ->and($trip->planned_duration_minutes)->toBe(30)
        ->and($trip->routing_source)->toBe(RoutingSource::OSRM)
        ->and((float) $delivery->distance_km)->toBe(12.5)
        ->and($delivery->planned_arrival_at->equalTo($trip->planned_start_at->copy()->addMinutes(30)))->toBeTrue();
});

it('suggests a shorter stop order and keeps a locked stop in its place', function (bool $lockFirstDelivery, array $expected) {
    Http::preventStrayRequests();
    Http::fake([
        // From each stop to each other, in seconds. From the first pickup the
        // second pickup is nearest, then its own delivery.
        '93.184.216.34/table/v1/*' => Http::response(['code' => 'Ok', 'durations' => [
            [0, 100, 10, 50],
            [100, 0, 50, 60],
            [10, 50, 0, 5],
            [50, 60, 5, 0],
        ]]),
        '93.184.216.34/route/v1/*' => Http::response(['code' => 'Ok', 'routes' => [['legs' => [
            ['distance' => 1000, 'duration' => 60],
            ['distance' => 1000, 'duration' => 60],
            ['distance' => 1000, 'duration' => 60],
        ]]]]),
    ]);

    useRoutingServer($this->company);
    $trip = routedTrip($this->company, 2);
    placeStops($trip);

    $original = routeStops($trip);

    if ($lockFirstDelivery) {
        app(RoutePlanner::class)->setLocked($original[1], true);
    }

    app(RoutePlanner::class)->plan($trip, optimise: true);

    $order = collect(routeStops($trip))->map(fn (Stop $stop) => array_search($stop->id, array_map(fn ($s) => $s->id, $original), true))->all();

    expect($order)->toBe($expected)
        ->and(app(RoutePlanner::class)->precedenceHolds(collect(routeStops($trip))))->toBeTrue()
        ->and((float) $trip->refresh()->planned_distance_km)->toBe(3.0);
})->with([
    'free to reorder'          => [false, [0, 2, 3, 1]],
    'first delivery is locked' => [true, [0, 1, 2, 3]],
]);

it('refuses a routing server address that is not public HTTPS', function (string $url, string $reason) {
    expect(fn () => RoutingSettings::assertUsableUrl($url))
        ->toThrow(RoutingRefused::class, __('logistics::routing.refusals.'.$reason));
})->with([
    'plain http'      => ['http://93.184.216.34', 'url-not-https'],
    'with a password' => ['https://user:secret@93.184.216.34', 'url-has-credentials'],
    'private network' => ['https://10.0.0.1', 'url-not-public'],
    'loopback'        => ['https://127.0.0.1:5000', 'url-not-public'],
    'link local'      => ['https://169.254.169.254', 'url-not-public'],
]);

it('refuses the public OSRM demo server in production', function () {
    app()['env'] = 'production';

    try {
        expect(fn () => RoutingSettings::assertUsableUrl('https://router.project-osrm.org'))
            ->toThrow(RoutingRefused::class, __('logistics::routing.refusals.url-demo-server'));
    } finally {
        app()['env'] = 'testing';
    }
});

it('never calls a routing server whose address became private', function () {
    Http::preventStrayRequests();
    Http::fake();

    // Saved earlier, then pointed at an internal address in the database.
    CompanySetting::forCompany($this->company->id)->forceFill([
        'routing_provider' => RoutingSource::OSRM,
        'routing_options'  => ['base_url' => 'https://10.0.0.5'],
    ])->save();

    $trip = routedTrip($this->company);
    placeStops($trip);

    expect(fn () => app(RoutePlanner::class)->plan($trip))
        ->toThrow(RoutingRefused::class, __('logistics::routing.refusals.url-not-public'));

    Http::assertNothingSent();
});

it('keeps the stop types of a planned route', function () {
    $trip = routedTrip($this->company);

    expect(collect(routeStops($trip))->pluck('type')->all())->toBe([StopType::PICKUP, StopType::DELIVERY]);
});
