<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Logistics\Enums\ShipmentEventType;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\Trip;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../Helpers/LogisticsHelper.php';

/**
 * The owner's Home in the mobile app (2026-12-30): the trips block on
 * `GET dashboard/today`, from the Logistics dashboard's own tiles, only for
 * someone who may open that dashboard and its tiles, and only that company's.
 */
const HOME_TRIPS = ['page_invoice_invoices', 'page_logistics_dashboard', 'view_any_logistics_trip', 'view_any_logistics_shipment'];

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('invoices');
    LogisticsHelper::install();
    PluginAccess::flush();
    $this->company = LogisticsHelper::enable(LogisticsHelper::company());
});

function homeTrip(Company $company, TripState $state): Trip
{
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'is_active' => true]);

    return CompanyHelper::asNobody(fn () => Trip::create([
        'company_id' => $company->id, 'state' => $state, 'vehicle_id' => $vehicle->id, 'planned_start_at' => now(),
    ]));
}

function homeDelivered(Company $company, string $when): Shipment
{
    return LogisticsHelper::shipment($company, ['state' => ShipmentState::DELIVERED, 'actual_delivery_at' => $when]);
}

function homeFailed(Company $company, string $when): Shipment
{
    $shipment = LogisticsHelper::shipment($company, ['state' => ShipmentState::FAILED_DELIVERY]);

    DB::table('logistics_shipment_events')->insert([
        'shipment_id' => $shipment->id, 'company_id' => $company->id, 'type' => ShipmentEventType::DELIVERY_FAILED->value,
        'source'      => 'user', 'occurred_at' => $when, 'created_at' => now(), 'updated_at' => now(),
    ]);

    return $shipment;
}

function homeTrips(Company $company, array $permissions, ?Company $asked = null): TestResponse
{
    $user = CompanyHelper::actingAsCompanyUser($company, $permissions);

    return test()->withToken(SecurityHelper::appToken($user, ['read']))
        ->withHeaders(['X-Company-Id' => (string) ($asked ?? $company)->id])
        ->getJson(route('admin.api.v1.dashboard.today'));
}

function homeTripsFixture(Company $company): void
{
    homeTrip($company, TripState::DISPATCHED);
    homeTrip($company, TripState::IN_PROGRESS);
    homeTrip($company, TripState::PLANNED);
    homeTrip($company, TripState::COMPLETED);

    homeDelivered($company, now()->toDateTimeString());
    homeDelivered($company, now()->toDateTimeString());
    homeDelivered($company, now()->subDay()->toDateTimeString());
    homeFailed($company, now()->subDay()->toDateTimeString());
}

it('shows trips on the road, deliveries and failures beside yesterday, and vehicles out', function (): void {
    homeTripsFixture($this->company);

    expect(homeTrips($this->company, HOME_TRIPS)->assertOk()->json('data.trips'))->toBe([
        'on_road'      => 2,
        'delivered'    => ['today' => 2, 'yesterday' => 1],
        'failed'       => ['today' => 0, 'yesterday' => 1],
        'vehicles_out' => 2,
    ]);
});

it('leaves the trips out without the dashboard or a tile\'s permission, or with Logistics off', function (): void {
    homeTripsFixture($this->company);

    expect(homeTrips($this->company, ['page_invoice_invoices', 'view_any_logistics_trip', 'view_any_logistics_shipment'])->assertOk()->json('data'))->not->toHaveKey('trips')
        ->and(homeTrips($this->company, ['page_invoice_invoices', 'page_logistics_dashboard', 'view_any_logistics_trip'])->assertOk()->json('data'))->not->toHaveKey('trips');

    LogisticsHelper::disable($this->company);

    expect(homeTrips($this->company, HOME_TRIPS)->assertOk()->json('data'))->not->toHaveKey('trips');
});

it('never counts another company\'s trips, deliveries or vehicles', function (): void {
    $other = LogisticsHelper::enable(LogisticsHelper::company());
    homeTripsFixture($other);

    expect(homeTrips($this->company, HOME_TRIPS)->assertOk()->json('data.trips'))->toBe([
        'on_road'      => 0,
        'delivered'    => ['today' => 0, 'yesterday' => 0],
        'failed'       => ['today' => 0, 'yesterday' => 0],
        'vehicles_out' => 0,
    ]);

    homeTrips($this->company, HOME_TRIPS, $other)->assertForbidden();
});
