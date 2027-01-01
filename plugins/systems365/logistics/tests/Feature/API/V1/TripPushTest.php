<?php

use Illuminate\Support\Facades\Queue;
use Systems365\Employee\Models\Employee;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Models\Trip;
use Systems365\Security\Jobs\SendPushNotification;

require_once __DIR__.'/../../../Helpers/LogisticsHelper.php';

/**
 * A driver's phone is told when a trip becomes theirs (2026-12-31), and only
 * the person DriverAccess names as that driver.
 */
beforeEach(function (): void {
    LogisticsHelper::install();
    $this->company = LogisticsHelper::enable(LogisticsHelper::company());
    config(['services.fcm.service_account' => json_encode(['project_id' => 'deka-test', 'client_email' => 'push@deka-test.iam.gserviceaccount.com', 'private_key' => 'unused'])]);
    Queue::fake([SendPushNotification::class]);
});

function pushTrip(int $companyId, ?Driver $driver): Trip
{
    $vehicle = Vehicle::factory()->create(['company_id' => $companyId, 'is_active' => true]);

    return CompanyHelper::asNobody(fn () => Trip::create([
        'company_id' => $companyId, 'state' => TripState::PLANNED, 'vehicle_id' => $vehicle->id,
        'driver_id'  => $driver?->id, 'planned_start_at' => now()->addHour(),
    ]));
}

it('tells the driver whose trip it became, with type trip and the trip id', function (): void {
    $user = CompanyHelper::actingAsCompanyUser($this->company);
    $employee = Employee::factory()->create(['company_id' => $this->company->id, 'user_id' => $user->id]);
    $driver = Driver::factory()->create(['company_id' => $this->company->id, 'employee_id' => $employee->id, 'is_active' => true, 'license_expires_at' => now()->addYear()]);
    $trip = pushTrip($this->company->id, $driver);

    Queue::assertNotPushed(SendPushNotification::class);

    CompanyHelper::asNobody(fn () => $trip->update(['state' => TripState::ASSIGNED]));

    Queue::assertPushed(SendPushNotification::class, fn (SendPushNotification $job): bool => $job->companyId === $this->company->id
        && $job->userIds === [$user->id]
        && $job->type === 'trip'
        && $job->recordId === (string) $trip->id);
});

it('tells nobody for a driver with no login', function (): void {
    $driver = Driver::factory()->create(['company_id' => $this->company->id, 'employee_id' => null, 'is_active' => true, 'license_expires_at' => now()->addYear()]);
    $trip = pushTrip($this->company->id, $driver);

    CompanyHelper::asNobody(fn () => $trip->update(['state' => TripState::ASSIGNED]));

    Queue::assertNotPushed(SendPushNotification::class);
});
