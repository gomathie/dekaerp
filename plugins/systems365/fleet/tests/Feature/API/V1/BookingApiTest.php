<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Systems365\Fleet\Enums\BookingPurpose;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../Helpers/FleetHelper.php';

/**
 * Vehicle bookings on the phone (TRACE365, 2026-12-22). Every write goes
 * through VehicleBookingService; these tests pin the shapes agreed with the
 * app agent and that nobody reaches a booking they may not see.
 */
beforeEach(function (): void {
    FleetHelper::install();
    $this->company = FleetHelper::enable(FleetHelper::company());
});

function phoneBookingMember(Company $company, array $permissions): User
{
    $user = User::factory()->create(['is_active' => true, 'default_company_id' => $company->id]);
    $user->allowedCompanies()->syncWithoutDetaching([$company->id]);
    SecurityHelper::grantPermissions($user, $permissions);

    return $user->fresh();
}

function phoneBookingCall(User $user, string $method, string $route, array $body = [], array $params = [], ?Company $company = null): TestResponse
{
    auth()->forgetGuards();

    $request = test()->withToken($user->createToken('app', ['read', 'write'])->plainTextToken)
        ->withHeaders(['X-Company-Id' => (string) ($company ?? test()->company)->id]);

    $url = route('admin.api.v1.fleet.'.$route, $params);

    return $method === 'GET' ? $request->getJson($url.($body ? '?'.http_build_query($body) : '')) : $request->postJson($url, $body);
}

function phoneBookingBody(Vehicle $vehicle, array $overrides = []): array
{
    return $overrides + [
        'vehicle_id' => $vehicle->id,
        'starts_at'  => now()->modify('+1 day 09:00')->toIso8601String(),
        'ends_at'    => now()->modify('+1 day 12:00')->toIso8601String(),
        'purpose'    => BookingPurpose::CLIENT_VISIT->value,
        'reason'     => 'Visit Kumasi customers',
    ];
}

it('books a vehicle from the phone and shows it to the requester and a reviewer only', function (): void {
    $requester = phoneBookingMember($this->company, ['create_fleet_vehicle::booking']);
    $colleague = phoneBookingMember($this->company, ['create_fleet_vehicle::booking']);
    $reviewer = phoneBookingMember($this->company, ['approve_fleet_vehicle::booking']);
    $vehicle = Vehicle::factory()->create(['company_id' => $this->company->id]);

    $created = phoneBookingCall($requester, 'POST', 'bookings.store', phoneBookingBody($vehicle))
        ->assertCreated()
        ->assertJsonPath('data.state', 'requested')
        ->assertJsonPath('data.vehicle.id', $vehicle->id)
        ->assertJsonPath('data.mine', true)
        ->assertJsonPath('data.actions.cancel', true)
        ->assertJsonPath('data.actions.approve', false)
        ->assertJsonPath('data.actions.check_out', false);

    $id = $created->json('data.id');

    expect(phoneBookingCall($requester, 'GET', 'bookings.index', ['filter' => ['mine' => 1]])->json('data.0.id'))->toBe($id)
        ->and(phoneBookingCall($reviewer, 'GET', 'bookings.index', ['filter' => ['state' => 'requested']])->json('data.0.id'))->toBe($id)
        ->and(phoneBookingCall($reviewer, 'GET', 'bookings.show', [], ['booking' => $id])->json('data.actions.approve'))->toBeTrue();

    // A colleague sees neither the booking nor that it exists.
    expect(phoneBookingCall($colleague, 'GET', 'bookings.index')->json('data'))->toBe([]);
    phoneBookingCall($colleague, 'GET', 'bookings.show', [], ['booking' => $id])->assertNotFound();
    phoneBookingCall($colleague, 'POST', 'bookings.cancel', [], ['booking' => $id])->assertNotFound();
});

it('tells the app who may book and who reviews', function (): void {
    $requester = phoneBookingMember($this->company, ['create_fleet_vehicle::booking']);
    $reviewer = phoneBookingMember($this->company, ['approve_fleet_vehicle::booking']);

    $me = fn (User $user): array => (function () use ($user): array {
        auth()->forgetGuards();

        return test()->withToken($user->createToken('app', ['read'])->plainTextToken)
            ->withHeaders(['X-Company-Id' => (string) test()->company->id])
            ->getJson(route('admin.api.v1.me'))
            ->assertOk()
            ->json('capabilities.'.test()->company->id);
    })();

    expect($me($requester))->toMatchArray(['fleet_booking' => true, 'fleet_booking_review' => false])
        ->and($me($reviewer))->toMatchArray(['fleet_booking' => false, 'fleet_booking_review' => true]);

    phoneBookingCall($requester, 'GET', 'booking-options')->assertOk()
        ->assertJsonPath('data.may_request', true)
        ->assertJsonPath('data.purposes.0.value', BookingPurpose::cases()[0]->value);
});

it('approves with a free vehicle, hands it over with photos and refuses a lower odometer on return', function (): void {
    Storage::fake('public');
    $requester = phoneBookingMember($this->company, ['create_fleet_vehicle::booking']);
    $manager = phoneBookingMember($this->company, ['approve_fleet_vehicle::booking', 'manage_fleet_vehicle::booking']);
    $asked = Vehicle::factory()->create(['company_id' => $this->company->id]);
    $other = Vehicle::factory()->create(['company_id' => $this->company->id]);

    $id = phoneBookingCall($requester, 'POST', 'bookings.store', phoneBookingBody($asked, [
        'starts_at' => now()->addMinutes(30)->toIso8601String(),
        'ends_at'   => now()->addHours(3)->toIso8601String(),
    ]))->assertCreated()->json('data.id');

    $free = collect(phoneBookingCall($manager, 'GET', 'vehicles.free', [
        'from'       => now()->addMinutes(30)->toIso8601String(),
        'until'      => now()->addHours(3)->toIso8601String(),
        'booking_id' => $id,
    ])->assertOk()->json('data'))->pluck('id');

    expect($free)->toContain($other->id);

    phoneBookingCall($manager, 'POST', 'bookings.approve', ['vehicle_id' => $other->id], ['booking' => $id])
        ->assertOk()
        ->assertJsonPath('data.state', 'approved')
        ->assertJsonPath('data.vehicle.id', $other->id);

    expect(phoneBookingCall($requester, 'GET', 'bookings.show', [], ['booking' => $id])->json('data.actions.check_out'))->toBeTrue();

    $photo = UploadedFile::fake()->image('front.jpg');
    $checkOut = function (string $key) use ($requester, $id, $photo): TestResponse {
        auth()->forgetGuards();

        return test()->withToken($requester->createToken('app', ['read', 'write'])->plainTextToken)
            ->withHeaders(['X-Company-Id' => (string) test()->company->id, 'Idempotency-Key' => $key])
            ->post(route('admin.api.v1.fleet.bookings.check-out', ['booking' => $id]), [
                'odometer' => '38810.5',
                'fuel'     => '75',
                'photos'   => [$photo],
            ], ['Accept' => 'application/json']);
    };

    $checkOut('out-1')
        ->assertOk()
        ->assertJsonPath('data.state', 'in_use')
        ->assertJsonPath('data.odometer_out', '38810.5')
        ->assertJsonPath('data.actions.check_in', true);

    // A retry after a lost answer replays the stored booking and stores no
    // second photo (app agent, 2026-12-23).
    $checkOut('out-1')->assertOk()->assertJsonPath('data.state', 'in_use');

    expect(VehicleBooking::withoutGlobalScopes()->find($id)->photos_out)->toHaveCount(1);

    // A new key is a new pick-up, refused in the phone's words.
    $checkOut('out-2')
        ->assertStatus(422)
        ->assertJsonPath('errors.state.0', __('fleet::exceptions.booking.api.changed'));

    phoneBookingCall($requester, 'POST', 'bookings.check-in', ['odometer' => '38800', 'fuel' => '50'], ['booking' => $id])
        ->assertStatus(422)
        ->assertJsonValidationErrors('odometer');

    phoneBookingCall($requester, 'POST', 'bookings.check-in', ['odometer' => '38900', 'fuel' => '50', 'damage' => '1'], ['booking' => $id])
        ->assertStatus(422)
        ->assertJsonValidationErrors('note');

    phoneBookingCall($requester, 'POST', 'bookings.check-in', ['odometer' => '38900', 'fuel' => '50'], ['booking' => $id])
        ->assertOk()
        ->assertJsonPath('data.state', 'returned');
});

it('names refusals with the app field names and refuses another company or a company without fleet', function (): void {
    $requester = phoneBookingMember($this->company, ['create_fleet_vehicle::booking']);
    $manager = phoneBookingMember($this->company, ['approve_fleet_vehicle::booking', 'manage_fleet_vehicle::booking']);
    $vehicle = Vehicle::factory()->create(['company_id' => $this->company->id]);

    $id = phoneBookingCall($requester, 'POST', 'bookings.store', phoneBookingBody($vehicle))->assertCreated()->json('data.id');

    // The service asks for `decision_note` on the web form; the app reads `reason`.
    phoneBookingCall($manager, 'POST', 'bookings.cancel', [], ['booking' => $id])
        ->assertStatus(422)
        ->assertJsonValidationErrors('reason');

    phoneBookingCall($requester, 'POST', 'bookings.store', phoneBookingBody($vehicle, ['purpose' => 'joyride']))
        ->assertStatus(422)
        ->assertJsonValidationErrors('purpose');

    // Another company's booking is not found, even for its own reviewer.
    $other = FleetHelper::enable(FleetHelper::company());
    $outsider = phoneBookingMember($other, ['approve_fleet_vehicle::booking', 'manage_fleet_vehicle::booking']);
    phoneBookingCall($outsider, 'GET', 'bookings.show', [], ['booking' => $id], $other)->assertNotFound();
    phoneBookingCall($outsider, 'POST', 'bookings.approve', [], ['booking' => $id], $other)->assertNotFound();

    expect(VehicleBooking::withoutGlobalScopes()->find($id)->state)->toBe(BookingState::REQUESTED);
});

it('approves a booking with a driver from the phone and shows the driver', function (): void {
    $requester = phoneBookingMember($this->company, ['create_fleet_vehicle::booking']);
    $manager = phoneBookingMember($this->company, ['approve_fleet_vehicle::booking', 'manage_fleet_vehicle::booking']);
    $vehicle = Vehicle::factory()->create(['company_id' => $this->company->id]);

    $id = phoneBookingCall($requester, 'POST', 'bookings.store', phoneBookingBody($vehicle, ['needs_driver' => true]))
        ->assertCreated()->json('data.id');

    $driver = Driver::factory()->create(['company_id' => $this->company->id, 'name' => 'Yaw Asante']);

    phoneBookingCall($manager, 'POST', 'bookings.approve', ['driver_id' => $driver->id], ['booking' => $id])
        ->assertOk()
        ->assertJsonPath('data.state', 'approved')
        ->assertJsonPath('data.driver.id', $driver->id)
        ->assertJsonPath('data.driver.name', 'Yaw Asante');
});

it('lists free drivers to the approver only and changes the driver from the phone', function (): void {
    $requester = phoneBookingMember($this->company, ['create_fleet_vehicle::booking']);
    $manager = phoneBookingMember($this->company, ['approve_fleet_vehicle::booking', 'manage_fleet_vehicle::booking']);
    $vehicle = Vehicle::factory()->create(['company_id' => $this->company->id]);
    $id = phoneBookingCall($requester, 'POST', 'bookings.store', phoneBookingBody($vehicle, ['needs_driver' => true]))
        ->assertCreated()->json('data.id');

    $free = Driver::factory()->create(['company_id' => $this->company->id, 'name' => 'Yaw Asante', 'phone' => '+233244000999', 'license_number' => 'GH-1']);
    Driver::factory()->create(['company_id' => $this->company->id, 'is_active' => false]);

    $period = ['from' => now()->modify('+1 day 09:00')->toIso8601String(), 'until' => now()->modify('+1 day 12:00')->toIso8601String(), 'booking_id' => $id];

    // The row tells the app whether its Change driver button may show.
    phoneBookingCall($manager, 'GET', 'bookings.show', [], ['booking' => $id])->assertJsonPath('data.actions.driver', true);
    phoneBookingCall($requester, 'GET', 'bookings.show', [], ['booking' => $id])->assertJsonPath('data.actions.driver', false);

    $list = phoneBookingCall($manager, 'GET', 'drivers.free', $period)->assertOk();
    expect($list->json('data'))->toBe([['id' => $free->id, 'name' => 'Yaw Asante']]);

    // Only reviewers see the company's drivers; anyone else gets 404.
    phoneBookingCall($requester, 'GET', 'drivers.free', $period)->assertNotFound();

    phoneBookingCall($manager, 'POST', 'bookings.driver', ['driver_id' => $free->id], ['booking' => $id])
        ->assertOk()
        ->assertJsonPath('data.driver.id', $free->id);

    phoneBookingCall($manager, 'POST', 'bookings.driver', ['driver_id' => null], ['booking' => $id])
        ->assertOk()
        ->assertJsonPath('data.driver', null);

    // A driver on another overlapping booking is not offered.
    $busy = Driver::factory()->create(['company_id' => $this->company->id, 'name' => 'Abena Ofori']);
    $otherId = phoneBookingCall($requester, 'POST', 'bookings.store', phoneBookingBody(Vehicle::factory()->create(['company_id' => $this->company->id]), ['needs_driver' => true]))
        ->assertCreated()->json('data.id');
    phoneBookingCall($manager, 'POST', 'bookings.approve', ['driver_id' => $busy->id], ['booking' => $otherId])->assertOk();

    expect(collect(phoneBookingCall($manager, 'GET', 'drivers.free', $period)->json('data'))->pluck('id')->all())
        ->not->toContain($busy->id)->toContain($free->id);
});
