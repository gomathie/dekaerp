<?php

use Illuminate\Testing\TestResponse;
use Systems365\Fleet\Enums\BookingPurpose;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../Helpers/FleetHelper.php';

/**
 * Vehicle bookings in the app's approvals (2026-12-19), decided only by
 * VehicleBookingService.
 */
beforeEach(function (): void {
    FleetHelper::install();
    $this->company = FleetHelper::enable(FleetHelper::company());
});

function appMember(Company $company, array $permissions): User
{
    $user = User::factory()->create(['is_active' => true, 'default_company_id' => $company->id]);
    $user->allowedCompanies()->syncWithoutDetaching([$company->id]);
    SecurityHelper::grantPermissions($user, $permissions);

    return $user->fresh();
}

function appBooking(User $requester, ?Vehicle $vehicle = null): VehicleBooking
{
    $vehicle ??= Vehicle::factory()->create(['company_id' => test()->company->id]);

    return app(VehicleBookingService::class)->request($requester, [
        'vehicle_id' => $vehicle->id,
        'starts_at'  => now()->modify('+1 day 09:00'),
        'ends_at'    => now()->modify('+1 day 12:00'),
        'purpose'    => BookingPurpose::CLIENT_VISIT->value,
        'reason'     => 'Visit Kumasi customers',
    ]);
}

function decideBooking(User $user, VehicleBooking $booking, array $body): TestResponse
{
    auth()->forgetGuards();

    return test()->withToken($user->createToken('app', ['read', 'write'])->plainTextToken)
        ->withHeaders(['X-Company-Id' => (string) test()->company->id])
        ->postJson(route('admin.api.v1.approvals.decide', ['type' => 'vehicle_booking', 'id' => $booking->id]), $body);
}

it('lists a booking for its approver and approves it', function (): void {
    $requester = appMember($this->company, ['create_fleet_vehicle::booking']);
    $approver = appMember($this->company, ['approve_fleet_vehicle::booking']);
    $booking = appBooking($requester);

    auth()->forgetGuards();
    $items = $this->withToken($approver->createToken('app', ['read'])->plainTextToken)
        ->withHeaders(['X-Company-Id' => (string) $this->company->id])
        ->getJson(route('admin.api.v1.approvals.index'))
        ->assertOk()
        ->json('data');

    expect($items)->toHaveCount(1)
        ->and($items[0])->toMatchArray(['id' => $booking->id, 'type' => 'vehicle_booking', 'requested_by' => $requester->name, 'actions' => ['approve', 'refuse']]);

    decideBooking($approver, $booking, ['decision' => 'approve'])->assertOk()->assertJsonPath('data.state', 'approved');

    expect($booking->refresh()->state)->toBe(BookingState::APPROVED)
        ->and((int) $booking->decided_by)->toBe($approver->id);
});

it('refuses a booking with the reason stored for the requester', function (): void {
    $requester = appMember($this->company, ['create_fleet_vehicle::booking']);
    $approver = appMember($this->company, ['approve_fleet_vehicle::booking']);
    $booking = appBooking($requester);

    decideBooking($approver, $booking, ['decision' => 'refuse'])->assertStatus(422)->assertJsonValidationErrors('reason');
    decideBooking($approver, $booking, ['decision' => 'refuse', 'reason' => 'The van is promised'])->assertOk()->assertJsonPath('data.state', 'refused');

    expect($booking->refresh()->decision_note)->toBe('The van is promised');
});

it('hides a booking from a person who may not decide it', function (): void {
    appMember($this->company, ['approve_fleet_vehicle::booking']);
    $requester = appMember($this->company, ['create_fleet_vehicle::booking', 'approve_fleet_vehicle::booking']);
    $booking = appBooking($requester);

    // Their own request, while somebody else can approve it.
    decideBooking($requester, $booking, ['decision' => 'approve'])->assertNotFound();

    $clerk = appMember($this->company, ['create_fleet_vehicle::booking']);
    decideBooking($clerk, $booking, ['decision' => 'approve'])->assertForbidden();

    expect($booking->refresh()->state)->toBe(BookingState::REQUESTED);
});
