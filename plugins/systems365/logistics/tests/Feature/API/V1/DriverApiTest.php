<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Systems365\Employee\Models\Employee;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\DeliveryProof;
use Systems365\Logistics\Models\Stop;
use Systems365\Logistics\Models\Trip;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;

require_once __DIR__.'/../../../Helpers/LogisticsHelper.php';

/**
 * The driver's own trips on the phone (user decision, 2026-12-23). A driver
 * is a user whose employee record is an active Fleet driver of the company
 * (DriverAccess); every write goes through the web's own services.
 */
const DRIVER_API_PERMISSIONS = [
    'dispatch_logistics_trip', 'complete_logistics_trip',
    'mark_delivered_logistics_shipment', 'capture_pod_logistics_shipment',
    'create_fleet_fuel::entry',
];

beforeEach(function (): void {
    LogisticsHelper::install();
    Storage::fake('public');
    $this->company = LogisticsHelper::enable(LogisticsHelper::company());
});

/** A user whose employee record drives for the company. */
function driverApiDriver(Company $company, array $permissions = DRIVER_API_PERMISSIONS): array
{
    $user = CompanyHelper::actingAsCompanyUser($company, $permissions);
    $employee = Employee::factory()->create(['company_id' => $company->id, 'user_id' => $user->id]);
    $driver = Driver::factory()->create([
        'company_id'         => $company->id,
        'employee_id'        => $employee->id,
        'is_active'          => true,
        'license_expires_at' => now()->addYear(),
    ]);

    return [$user->fresh(), $driver];
}

function driverApiTrip(Company $company, Driver $driver, TripState $state = TripState::DISPATCHED): Trip
{
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'is_active' => true]);

    return CompanyHelper::asNobody(fn () => Trip::create([
        'company_id'       => $company->id,
        'state'            => $state,
        'vehicle_id'       => $vehicle->id,
        'driver_id'        => $driver->id,
        'planned_start_at' => now()->addHour(),
    ]));
}

function driverApiStop(Company $company, Trip $trip): Stop
{
    $shipment = LogisticsHelper::shipment($company, ['state' => ShipmentState::OUT_FOR_DELIVERY]);

    return Stop::factory()->create([
        'company_id'  => $company->id,
        'trip_id'     => $trip->id,
        'shipment_id' => $shipment->id,
        'sequence'    => 1,
    ]);
}

function driverApiCall(User $user, string $method, string $route, array $body = [], array $params = [], array $headers = []): TestResponse
{
    $token = SecurityHelper::appToken($user, ['read', 'write']);

    // A phone has no browser session: drop the company the last
    // actingAsCompanyUser() left in the test session, so only the header
    // chooses the company.
    session()->forget(CompanyContext::SESSION_KEY);
    app()->forgetInstance(CompanyContext::class);

    $request = test()->withToken($token)->withHeaders($headers + ['X-Company-Id' => (string) test()->company->id]);
    $url = route('admin.api.v1.logistics.driver.'.$route, $params);

    return $method === 'GET' ? $request->getJson($url) : $request->post($url, $body, ['Accept' => 'application/json']);
}

function driverApiImage(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('pod.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
}

it('shows a driver only their own trips and answers 404 for anyone else\'s', function (): void {
    [$user, $driver] = driverApiDriver($this->company);
    [, $colleague] = driverApiDriver($this->company);
    $own = driverApiTrip($this->company, $driver);
    $other = driverApiTrip($this->company, $colleague);

    $other2 = LogisticsHelper::enable(LogisticsHelper::company());
    [, $foreignDriver] = driverApiDriver($other2);
    $foreign = driverApiTrip($other2, $foreignDriver);

    $ids = collect(driverApiCall($user, 'GET', 'trips.index')->assertOk()->json('data'))->pluck('id')->all();

    expect($ids)->toBe([$own->id]);

    driverApiCall($user, 'GET', 'trips.show', [], ['trip' => $own->id])->assertOk()->assertJsonPath('data.actions.start', true);
    driverApiCall($user, 'GET', 'trips.show', [], ['trip' => $other->id])->assertNotFound();
    driverApiCall($user, 'GET', 'trips.show', [], ['trip' => $foreign->id])->assertNotFound();
    driverApiCall($user, 'POST', 'trips.start', [], ['trip' => $other->id])->assertNotFound();
});

it('answers 404 to a member who is not a driver', function (): void {
    $user = CompanyHelper::actingAsCompanyUser($this->company, DRIVER_API_PERMISSIONS);

    driverApiCall($user, 'GET', 'trips.index')->assertNotFound();
});

it('starts and completes the driver\'s own trip through the dispatch service', function (): void {
    [$user, $driver] = driverApiDriver($this->company);
    $trip = driverApiTrip($this->company, $driver);

    driverApiCall($user, 'POST', 'trips.start', [], ['trip' => $trip->id])->assertOk()->assertJsonPath('data.state', 'in_progress');
    driverApiCall($user, 'POST', 'trips.start', [], ['trip' => $trip->id], ['Idempotency-Key' => 'k-other'])
        ->assertUnprocessable()->assertJsonValidationErrors('state');
    driverApiCall($user, 'POST', 'trips.complete', [], ['trip' => $trip->id])->assertOk()->assertJsonPath('data.state', 'completed');

    expect($trip->refresh()->actual_start_at)->not->toBeNull()->and($trip->actual_end_at)->not->toBeNull();
});

it('keeps the time the driver acted on the phone, within 72 hours, and refuses any other', function (): void {
    [$user, $driver] = driverApiDriver($this->company);
    $trip = driverApiTrip($this->company, $driver);
    $started = now()->subHours(5)->startOfMinute();

    // Outside the window: refused, nothing changes.
    driverApiCall($user, 'POST', 'trips.start', ['happened_at' => now()->subHours(73)->toIso8601String()], ['trip' => $trip->id])
        ->assertUnprocessable()->assertJsonValidationErrors('happened_at');
    driverApiCall($user, 'POST', 'trips.start', ['happened_at' => now()->addMinutes(10)->toIso8601String()], ['trip' => $trip->id])
        ->assertUnprocessable()->assertJsonValidationErrors('happened_at');
    expect($trip->refresh()->state)->toBe(TripState::DISPATCHED);

    driverApiCall($user, 'POST', 'trips.start', ['happened_at' => $started->toIso8601String()], ['trip' => $trip->id])->assertOk();

    $stop = driverApiStop($this->company, $trip);
    $failed = now()->subHours(2)->startOfMinute();
    driverApiCall($user, 'POST', 'stops.fail', ['reason' => 'Gate locked', 'happened_at' => $failed->toIso8601String()], ['trip' => $trip->id, 'stop' => $stop->id])->assertOk();

    $filled = now()->subHour()->startOfMinute();
    driverApiCall($user, 'POST', 'trips.fuel', [
        'litres' => 40, 'amount' => 600, 'odometer' => 1200, 'fuel_type' => 'diesel', 'happened_at' => $filled->toIso8601String(),
    ], ['trip' => $trip->id])->assertOk();

    expect($trip->refresh()->actual_start_at->equalTo($started))->toBeTrue()
        ->and(Stop::withoutGlobalScopes()->find($stop->id)->actual_arrival_at->equalTo($failed))->toBeTrue()
        ->and(FuelEntry::withoutGlobalScopes()->where('vehicle_id', $trip->vehicle_id)->sole()->filled_at->equalTo($filled))->toBeTrue();
});

it('refuses a driver whose role lacks the ability', function (): void {
    [$user, $driver] = driverApiDriver($this->company, []);
    $trip = driverApiTrip($this->company, $driver);

    driverApiCall($user, 'POST', 'trips.start', [], ['trip' => $trip->id])->assertForbidden();

    expect($trip->refresh()->state)->toBe(TripState::DISPATCHED);
});

it('delivers a stop with a photo once when the same key is sent twice', function (): void {
    [$user, $driver] = driverApiDriver($this->company);
    $trip = driverApiTrip($this->company, $driver, TripState::IN_PROGRESS);
    $stop = driverApiStop($this->company, $trip);
    CompanySetting::forCompany($this->company->id)->update(['require_pod_photo' => true]);

    $body = ['recipient_name' => 'Ama Mensah', 'photo' => driverApiImage()];

    driverApiCall($user, 'POST', 'stops.deliver', $body, ['trip' => $trip->id, 'stop' => $stop->id], ['Idempotency-Key' => 'pod-1'])->assertOk();
    driverApiCall($user, 'POST', 'stops.deliver', ['recipient_name' => 'Ama Mensah', 'photo' => driverApiImage()], ['trip' => $trip->id, 'stop' => $stop->id], ['Idempotency-Key' => 'pod-1'])->assertOk();

    $proofs = DeliveryProof::withoutGlobalScopes()->where('shipment_id', $stop->shipment_id)->get();

    expect($proofs)->toHaveCount(1)
        ->and($proofs->first()->captured_via->value)->toBe('mobile_app')
        ->and((int) $proofs->first()->driver_id === (int) $driver->id || $proofs->first()->driver_id === null)->toBeTrue()
        ->and(DB::table('logistics_shipments')->where('id', $stop->shipment_id)->value('state'))->toBe('delivered');
});

it('needs a reason to fail a delivery', function (): void {
    [$user, $driver] = driverApiDriver($this->company);
    $trip = driverApiTrip($this->company, $driver, TripState::IN_PROGRESS);
    $stop = driverApiStop($this->company, $trip);

    driverApiCall($user, 'POST', 'stops.fail', [], ['trip' => $trip->id, 'stop' => $stop->id])->assertUnprocessable()->assertJsonValidationErrors('reason');
    driverApiCall($user, 'POST', 'stops.fail', ['reason' => 'Gate locked'], ['trip' => $trip->id, 'stop' => $stop->id])->assertOk();

    expect(DB::table('logistics_shipments')->where('id', $stop->shipment_id)->value('state'))->toBe('failed_delivery');
});

it('records fuel on the trip\'s own vehicle with its receipt', function (): void {
    [$user, $driver] = driverApiDriver($this->company);
    $trip = driverApiTrip($this->company, $driver, TripState::IN_PROGRESS);

    driverApiCall($user, 'POST', 'trips.fuel', [
        'litres' => 40, 'amount' => 600, 'odometer' => 1200, 'fuel_type' => 'diesel', 'receipt' => driverApiImage(),
    ], ['trip' => $trip->id])->assertOk();

    $entry = FuelEntry::withoutGlobalScopes()->where('vehicle_id', $trip->vehicle_id)->sole();

    expect((int) $entry->driver_id)->toBe((int) $driver->id)
        ->and($entry->receipt_path)->not->toBeNull();
});

it('reports a problem as an escaped note in the trip history', function (): void {
    [$user, $driver] = driverApiDriver($this->company);
    $trip = driverApiTrip($this->company, $driver, TripState::IN_PROGRESS);

    driverApiCall($user, 'POST', 'trips.problem', ['kind' => 'breakdown', 'description' => 'Flat tyre <b>near</b> Tema'], ['trip' => $trip->id])->assertOk();
    driverApiCall($user, 'POST', 'trips.problem', ['kind' => 'nonsense', 'description' => 'x'], ['trip' => $trip->id])->assertUnprocessable();

    $body = DB::table('chatter_messages')->where('messageable_id', $trip->id)->where('type', 'note')->latest('id')->value('body');

    expect($body)->toContain('Flat tyre &lt;b&gt;near&lt;/b&gt; Tema');
});

it('turns the driver flag on in /me only for a driver', function (): void {
    [$user] = driverApiDriver($this->company);
    $plain = CompanyHelper::actingAsCompanyUser($this->company, []);

    $flag = function (User $person): bool {
        $token = SecurityHelper::appToken($person, ['read']);

        return (bool) test()->withToken($token)->getJson(route('admin.api.v1.me'))->assertOk()->json('capabilities.'.test()->company->id.'.driver');
    };

    expect($flag($user))->toBeTrue()->and($flag($plain))->toBeFalse();
});
