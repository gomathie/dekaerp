<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Systems365\Employee\Models\Employee;
use Systems365\Fleet\Enums\BookingPurpose;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Mail\BookingNoticeMail;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Models\VehicleDowntime;
use Systems365\Fleet\Services\VehicleAvailability;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Maintenance\Models\Equipment;
use Systems365\Maintenance\Models\MaintenanceRequest;
use Systems365\Maintenance\Models\Team;
use Systems365\Security\Jobs\SendPushNotification;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\CompanySmsProvider;
use Systems365\Support\Services\CompanySms;

require_once __DIR__.'/../Helpers/FleetHelper.php';

/**
 * Fleet plan B2: request, approve, refuse and cancel vehicle bookings, every
 * rule in VehicleBookingService.
 */
beforeEach(function () {
    FleetHelper::install();
});

function bookingMember(Company $company, array $permissions = []): User
{
    $user = User::factory()->create(['is_active' => true, 'default_company_id' => $company->id]);
    $user->allowedCompanies()->syncWithoutDetaching([$company->id]);
    SecurityHelper::grantPermissions($user, array_merge(['create_fleet_vehicle::booking'], $permissions));

    return $user->fresh();
}

function bookingRequest(User $requester, Vehicle $vehicle, string $from = '+1 day 09:00', string $until = '+1 day 12:00'): VehicleBooking
{
    return app(VehicleBookingService::class)->request($requester, [
        'vehicle_id' => $vehicle->id,
        'starts_at'  => now()->modify($from),
        'ends_at'    => now()->modify($until),
        'purpose'    => BookingPurpose::CLIENT_VISIT->value,
        'reason'     => 'Visit Kumasi customers',
    ]);
}

function expectBookingRefusal(Closure $call, string $field, string $message): void
{
    try {
        $call();
    } catch (ValidationException $exception) {
        expect($exception->errors()[$field] ?? [])->toBe([$message]);

        return;
    }

    throw new RuntimeException('The booking was not refused.');
}

it('generates the booking permissions, approve and manage included', function () {
    FilamentHelper::bootAdminPanel();

    $generated = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => array_column($resource['permissions'] ?? [], 'key'))
        ->all();

    expect($generated)
        ->toContain('view_any_fleet_vehicle::booking')
        ->toContain('create_fleet_vehicle::booking')
        ->toContain('approve_fleet_vehicle::booking')
        ->toContain('manage_fleet_vehicle::booking');
});

it('records a request and tells the company\'s approvers', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $approver = bookingMember($company, ['approve_fleet_vehicle::booking']);
    $requester = bookingMember($company);

    $booking = bookingRequest($requester, $vehicle);

    expect($booking->state)->toBe(BookingState::REQUESTED)
        ->and($booking->company_id)->toBe($company->id)
        ->and($booking->requester_id)->toBe($requester->id)
        ->and($approver->notifications()->count())->toBe(1)
        ->and($requester->notifications()->count())->toBe(0);
});

it('refuses a vehicle that is not bookable or belongs to another company', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $other = FleetHelper::enable(FleetHelper::company());
    $requester = bookingMember($company);
    $lorry = Vehicle::factory()->create(['company_id' => $company->id, 'is_bookable' => false]);
    $foreign = Vehicle::factory()->create(['company_id' => $other->id]);

    expectBookingRefusal(fn () => bookingRequest($requester, $lorry), 'vehicle_id', __('fleet::exceptions.booking.not-bookable'));
    expectBookingRefusal(fn () => bookingRequest($requester, $foreign), 'vehicle_id', __('fleet::exceptions.booking.vehicle-unknown'));

    expect(VehicleBooking::withoutGlobalScopes()->count())->toBe(0);
});

it('refuses an overlapping booking or off-the-road period, and allows touching ends', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'registration_no' => 'GR-3301-26']);
    $requester = bookingMember($company);

    VehicleBooking::factory()->approved()->create([
        'company_id'   => $company->id,
        'vehicle_id'   => $vehicle->id,
        'requester_id' => $requester->id,
        'starts_at'    => now()->modify('+1 day 09:00'),
        'ends_at'      => now()->modify('+1 day 12:00'),
    ]);

    expectBookingRefusal(
        fn () => bookingRequest($requester, $vehicle, '+1 day 11:00', '+1 day 13:00'),
        'vehicle_id',
        __('fleet::exceptions.booking.clash.booking', ['vehicle' => 'GR-3301-26']),
    );

    expect(bookingRequest($requester, $vehicle, '+1 day 12:00', '+1 day 14:00')->state)->toBe(BookingState::REQUESTED);

    VehicleDowntime::factory()->open()->create(['vehicle_id' => $vehicle->id, 'starts_at' => now()->subHour()]);

    expectBookingRefusal(
        fn () => bookingRequest($requester, $vehicle, '+2 days 09:00', '+2 days 10:00'),
        'vehicle_id',
        __('fleet::exceptions.booking.clash.off-the-road', ['vehicle' => 'GR-3301-26']),
    );
});

it('grants a slot once when two requests for it are approved', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'registration_no' => 'GR-4401-26']);
    $approver = bookingMember($company, ['approve_fleet_vehicle::booking']);
    $first = bookingRequest(bookingMember($company), $vehicle);
    $second = bookingRequest(bookingMember($company), $vehicle, '+1 day 10:00', '+1 day 11:00');

    app(VehicleBookingService::class)->approve($first, $approver);

    expectBookingRefusal(
        fn () => app(VehicleBookingService::class)->approve($second, $approver),
        'vehicle_id',
        __('fleet::exceptions.booking.clash.booking', ['vehicle' => 'GR-4401-26']),
    );

    expect($first->fresh()->state)->toBe(BookingState::APPROVED)
        ->and($first->fresh()->decided_by)->toBe($approver->id)
        ->and($second->fresh()->state)->toBe(BookingState::REQUESTED);
});

it('sends a request to the requester\'s manager, and to the fleet keepers when the manager may not approve', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $manager = bookingMember($company, ['approve_fleet_vehicle::booking']);
    $keeper = bookingMember($company, ['approve_fleet_vehicle::booking']);
    $plainManager = bookingMember($company);
    $requester = bookingMember($company);
    $colleague = bookingMember($company);
    $service = app(VehicleBookingService::class);

    $managerEmployee = Employee::factory()->create(['company_id' => $company->id, 'user_id' => $manager->id]);
    $plainEmployee = Employee::factory()->create(['company_id' => $company->id, 'user_id' => $plainManager->id]);
    Employee::factory()->create(['company_id' => $company->id, 'user_id' => $requester->id, 'parent_id' => $managerEmployee->id]);
    Employee::factory()->create(['company_id' => $company->id, 'user_id' => $colleague->id, 'parent_id' => $plainEmployee->id]);

    $booking = bookingRequest($requester, $vehicle);

    expect($service->approversFor($booking)->pluck('id')->all())->toBe([$manager->id])
        ->and($service->mayDecide($keeper, $booking))->toBeFalse();

    expectBookingRefusal(fn () => $service->approve($booking, $keeper), 'state', __('fleet::exceptions.booking.not-approver'));

    expect($service->approve($booking, $manager)->state)->toBe(BookingState::APPROVED);

    // A manager who may not approve is passed over for everyone who may.
    $other = bookingRequest($colleague, $vehicle, '+2 days 09:00', '+2 days 12:00');

    expect($service->approversFor($other)->pluck('id')->sort()->values()->all())->toBe(collect([$manager->id, $keeper->id])->sort()->values()->all())
        ->and($service->mayDecide($plainManager, $other))->toBeFalse()
        ->and($service->approve($other, $keeper)->state)->toBe(BookingState::APPROVED);
});

it('lets an approver approve their own booking only when nobody else can, and records it', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $onlyApprover = bookingMember($company, ['approve_fleet_vehicle::booking']);

    $own = bookingRequest($onlyApprover, $vehicle);
    $approved = app(VehicleBookingService::class)->approve($own, $onlyApprover);

    expect($approved->state)->toBe(BookingState::APPROVED)
        ->and($approved->self_approved)->toBeTrue();

    $colleague = bookingMember($company, ['approve_fleet_vehicle::booking']);
    $second = bookingRequest($onlyApprover, $vehicle, '+3 days 09:00', '+3 days 10:00');

    expectBookingRefusal(fn () => app(VehicleBookingService::class)->approve($second, $onlyApprover), 'state', __('fleet::exceptions.booking.not-approver'));

    expect(app(VehicleBookingService::class)->approve($second, $colleague)->self_approved)->toBeFalse();
});

it('needs a reason to refuse, and to cancel someone else\'s booking', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $approver = bookingMember($company, ['approve_fleet_vehicle::booking']);
    $requester = bookingMember($company);
    $service = app(VehicleBookingService::class);

    $refused = bookingRequest($requester, $vehicle);
    expectBookingRefusal(fn () => $service->refuse($refused, $approver, ' '), 'decision_note', __('fleet::exceptions.booking.refusal-reason'));
    expect($service->refuse($refused, $approver, 'The car is needed for the audit')->state)->toBe(BookingState::REFUSED)
        ->and($requester->notifications()->count())->toBe(1);

    $approved = $service->approve(bookingRequest($requester, $vehicle, '+4 days 09:00', '+4 days 10:00'), $approver);
    expectBookingRefusal(fn () => $service->cancel($approved, $approver), 'decision_note', __('fleet::exceptions.booking.cancel-reason'));
    expect($service->cancel($approved, $approver, 'Needed for a delivery')->state)->toBe(BookingState::CANCELLED);

    $mine = bookingRequest($requester, $vehicle, '+5 days 09:00', '+5 days 10:00');
    expect($service->cancel($mine, $requester)->state)->toBe(BookingState::CANCELLED);

    $stranger = bookingMember($company);
    $theirs = bookingRequest($requester, $vehicle, '+6 days 09:00', '+6 days 10:00');
    expectBookingRefusal(fn () => $service->cancel($theirs, $stranger, 'no'), 'state', __('fleet::exceptions.booking.not-yours'));
});

it('approves a short booking at once when the company chose to', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    CompanySetting::forCompany($company->id)->forceFill(['company_id' => $company->id, 'booking_auto_approve_hours' => 4])->save();
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $requester = bookingMember($company);

    expect(bookingRequest($requester, $vehicle, '+1 day 09:00', '+1 day 12:00')->state)->toBe(BookingState::APPROVED)
        ->and(bookingRequest($requester, $vehicle, '+2 days 08:00', '+2 days 17:00')->state)->toBe(BookingState::REQUESTED);
});

it('refuses a booking that ends before it starts or starts in the past', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $requester = bookingMember($company);

    expectBookingRefusal(fn () => bookingRequest($requester, $vehicle, '+1 day 12:00', '+1 day 09:00'), 'ends_at', __('fleet::exceptions.booking.period'));
    expectBookingRefusal(fn () => bookingRequest($requester, $vehicle, '-1 day 09:00', '-1 day 12:00'), 'starts_at', __('fleet::exceptions.booking.in-past'));
});

/**
 * B4: pick-up and return.
 */
function approvedBooking(Company $company, Vehicle $vehicle, User $requester, string $from = '+30 minutes', string $until = '+3 hours'): VehicleBooking
{
    return VehicleBooking::factory()->approved()->create([
        'company_id'   => $company->id,
        'vehicle_id'   => $vehicle->id,
        'requester_id' => $requester->id,
        'starts_at'    => now()->modify($from),
        'ends_at'      => now()->modify($until),
    ]);
}

it('records pick-up and return with odometer and fuel', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $requester = bookingMember($company);
    $service = app(VehicleBookingService::class);
    $booking = approvedBooking($company, $vehicle, $requester);

    $booking = $service->checkOut($booking, $requester, ['odometer' => '12040.5', 'fuel' => 80]);

    expect($booking->state)->toBe(BookingState::IN_USE)
        ->and((float) $booking->odometer_out)->toBe(12040.5)
        ->and($booking->fuel_out)->toBe(80)
        ->and($booking->checked_out_by)->toBe($requester->id);

    $booking = $service->checkIn($booking, $requester, ['odometer' => 12188, 'fuel' => 45]);

    expect($booking->state)->toBe(BookingState::RETURNED)
        ->and((float) $booking->odometer_in)->toBe(12188.0)
        ->and($booking->damage_reported)->toBeFalse()
        ->and($booking->maintenance_request_id)->toBeNull();
});

it('refuses pick-up by a colleague, too early, or below the last odometer reading', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $requester = bookingMember($company);
    $colleague = bookingMember($company);
    $service = app(VehicleBookingService::class);

    VehicleBooking::factory()->create([
        'company_id'   => $company->id,
        'vehicle_id'   => $vehicle->id,
        'requester_id' => $requester->id,
        'state'        => BookingState::RETURNED,
        'starts_at'    => now()->subDays(3),
        'ends_at'      => now()->subDays(3)->addHours(2),
        'odometer_out' => 11900,
        'odometer_in'  => 12000,
    ]);

    $later = approvedBooking($company, $vehicle, $requester, '+1 day 09:00', '+1 day 12:00');
    expectBookingRefusal(fn () => $service->checkOut($later, $requester, ['odometer' => 12000]), 'state',
        __('fleet::exceptions.booking.too-early', ['minutes' => VehicleBookingService::PICKUP_OPENS_MINUTES]));

    $booking = approvedBooking($company, $vehicle, $requester);
    expectBookingRefusal(fn () => $service->checkOut($booking, $colleague, ['odometer' => 12000]), 'state', __('fleet::exceptions.booking.not-handover'));
    expectBookingRefusal(fn () => $service->checkOut($booking, $requester, ['odometer' => '']), 'odometer', __('fleet::exceptions.booking.odometer-required'));
    expectBookingRefusal(fn () => $service->checkOut($booking, $requester, ['odometer' => 11999]), 'odometer',
        __('fleet::exceptions.booking.odometer-lower', ['km' => '12,000.0']));
    expectBookingRefusal(fn () => $service->checkOut($booking, $requester, ['odometer' => 12000, 'fuel' => 140]), 'fuel', __('fleet::exceptions.booking.fuel-range'));

    expect($booking->fresh()->state)->toBe(BookingState::APPROVED);

    // Someone who manages bookings may record it for the driver.
    $keeper = bookingMember($company, ['manage_fleet_vehicle::booking']);
    expect($service->checkOut($booking, $keeper, ['odometer' => 12000])->state)->toBe(BookingState::IN_USE);
});

it('refuses a return below the pick-up reading, and damage without a note', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $requester = bookingMember($company);
    $service = app(VehicleBookingService::class);
    $booking = $service->checkOut(approvedBooking($company, $vehicle, $requester), $requester, ['odometer' => 500]);

    expectBookingRefusal(fn () => $service->checkIn($booking, $requester, ['odometer' => 499]), 'odometer',
        __('fleet::exceptions.booking.odometer-below-out', ['km' => '500.0']));
    expectBookingRefusal(fn () => $service->checkIn($booking, $requester, ['odometer' => 520, 'damage' => true, 'note' => '  ']), 'note',
        __('fleet::exceptions.booking.damage-note'));

    expect($booking->fresh()->state)->toBe(BookingState::IN_USE);
});

it('reports damage to the fleet keepers without Maintenance', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $requester = bookingMember($company);
    $keeper = bookingMember($company, ['manage_fleet_vehicle::booking']);
    $service = app(VehicleBookingService::class);
    $booking = $service->checkOut(approvedBooking($company, $vehicle, $requester), $requester, ['odometer' => 500]);

    $booking = $service->checkIn($booking, $requester, ['odometer' => 540, 'damage' => true, 'note' => 'Cracked windscreen']);

    expect($booking->damage_reported)->toBeTrue()
        ->and($booking->return_note)->toBe('Cracked windscreen')
        ->and($booking->maintenance_request_id)->toBeNull()
        ->and($keeper->notifications()->count())->toBe(1);
});

it('opens a corrective maintenance request for damage on a vehicle linked to equipment', function () {
    TestBootstrapHelper::ensurePluginInstalled('maintenance');

    $company = FleetHelper::enable(FleetHelper::company());
    $team = Team::factory()->create(['company_id' => $company->id]);
    $equipment = Equipment::factory()->create(['company_id' => $company->id, 'maintenance_team_id' => $team->id]);
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'equipment_id' => $equipment->id, 'registration_no' => 'GT-7710-24']);
    $requester = bookingMember($company);
    $service = app(VehicleBookingService::class);
    $booking = $service->checkOut(approvedBooking($company, $vehicle, $requester), $requester, ['odometer' => 500]);

    $booking = $service->checkIn($booking, $requester, ['odometer' => 540, 'damage' => true, 'note' => 'Brake <b>noise</b>']);

    $request = MaintenanceRequest::withoutGlobalScopes()->find($booking->maintenance_request_id);

    expect($request)->not->toBeNull()
        ->and($request->company_id)->toBe($company->id)
        ->and($request->equipment_id)->toBe($equipment->id)
        ->and($request->maintenance_team_id)->toBe($team->id)
        ->and($request->name)->toBe(__('fleet::bookings.maintenance.name', ['vehicle' => 'GT-7710-24']))
        ->and($request->description)->toBe(e('Brake <b>noise</b>'));
});

/**
 * B5: the scheduled follow-up (VB6).
 */
it('marks a booking not picked up as no-show after the company\'s minutes, and frees the vehicle', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $patient = FleetHelper::enable(FleetHelper::company());
    CompanySetting::forCompany($patient->id)->forceFill(['company_id' => $patient->id, 'booking_no_show_minutes' => 120])->save();
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $otherVehicle = Vehicle::factory()->create(['company_id' => $patient->id]);
    $requester = bookingMember($company);
    $patientRequester = bookingMember($patient);

    $missed = approvedBooking($company, $vehicle, $requester, '-61 minutes', '+2 hours');
    $stillTime = approvedBooking($company, $vehicle, $requester, '+3 hours', '+4 hours');
    $waiting = approvedBooking($patient, $otherVehicle, $patientRequester, '-90 minutes', '+2 hours');

    $this->artisan('fleet:booking-follow-up')->assertSuccessful();

    expect($missed->fresh()->state)->toBe(BookingState::NO_SHOW)
        ->and($stillTime->fresh()->state)->toBe(BookingState::APPROVED)
        ->and($waiting->fresh()->state)->toBe(BookingState::APPROVED)
        ->and($requester->notifications()->count())->toBe(1)
        ->and(app(VehicleAvailability::class)->clashFor($vehicle, now(), now()->addHour()))->toBeNull();

    expect(app(VehicleBookingService::class)->markNoShows())->toBe(0);
});

it('reports a late return once, to the driver and the fleet keepers', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $requester = bookingMember($company);
    $keeper = bookingMember($company, ['manage_fleet_vehicle::booking']);
    $booking = approvedBooking($company, $vehicle, $requester, '-3 hours', '-10 minutes');
    $booking->forceFill(['state' => BookingState::IN_USE, 'odometer_out' => 100])->save();
    $service = app(VehicleBookingService::class);

    expect($service->reportLateReturns())->toBe(1)
        ->and($service->reportLateReturns())->toBe(0)
        ->and($booking->fresh()->state)->toBe(BookingState::IN_USE)
        ->and($booking->fresh()->late_return_notified_at)->not->toBeNull()
        ->and($requester->notifications()->count())->toBe(1)
        ->and($keeper->notifications()->count())->toBe(1);
});

it('leaves bookings of a company with Fleet switched off alone', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $requester = bookingMember($company);
    $booking = approvedBooking($company, $vehicle, $requester, '-2 hours', '+1 hour');
    FleetHelper::disable($company);

    expect(app(VehicleBookingService::class)->markNoShows())->toBe(0)
        ->and($booking->fresh()->state)->toBe(BookingState::APPROVED);
});

it('emails each notice too, with the names escaped (B5, VB7)', function () {
    Mail::fake();

    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'registration_no' => 'GR-<b>1</b>']);
    $approver = bookingMember($company, ['approve_fleet_vehicle::booking']);
    $requester = bookingMember($company);

    bookingRequest($requester, $vehicle);

    Mail::assertSent(BookingNoticeMail::class, function (BookingNoticeMail $mail) use ($approver): bool {
        return $mail->hasTo($approver->email)
            && $mail->title === __('fleet::bookings.notices.requested.title')
            && str_contains($mail->render(), 'GR-&lt;b&gt;1&lt;/b&gt;')
            && ! str_contains($mail->render(), 'GR-<b>1</b>');
    });
    Mail::assertNotSent(BookingNoticeMail::class, fn (BookingNoticeMail $mail): bool => $mail->hasTo($requester->email));
});

it('lets only a registered driver with a valid licence drive, where the company keeps drivers (B5, VB5)', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $driverUser = bookingMember($company);
    $expiredUser = bookingMember($company);
    $stranger = bookingMember($company);
    $driverEmployee = Employee::factory()->create(['company_id' => $company->id, 'user_id' => $driverUser->id]);
    $expiredEmployee = Employee::factory()->create(['company_id' => $company->id, 'user_id' => $expiredUser->id]);
    Employee::factory()->create(['company_id' => $company->id, 'user_id' => $stranger->id]);
    $driver = Driver::factory()->create(['company_id' => $company->id, 'employee_id' => $driverEmployee->id]);
    Driver::factory()->create(['company_id' => $company->id, 'employee_id' => $expiredEmployee->id, 'license_expires_at' => now()->addDay()->toDateString()]);

    expect(bookingRequest($driverUser, $vehicle)->driver_id)->toBe($driver->id);

    expectBookingRefusal(fn () => bookingRequest($stranger, $vehicle, '+2 days 09:00', '+2 days 12:00'), 'needs_driver', __('fleet::exceptions.booking.licence-required'));
    expectBookingRefusal(fn () => bookingRequest($expiredUser, $vehicle, '+3 days 09:00', '+3 days 12:00'), 'needs_driver',
        __('fleet::exceptions.booking.licence-expired', ['date' => now()->addDay()->format('d M Y')]));

    $withDriver = app(VehicleBookingService::class)->request($stranger, [
        'vehicle_id'   => $vehicle->id,
        'starts_at'    => now()->modify('+4 days 09:00'),
        'ends_at'      => now()->modify('+4 days 12:00'),
        'purpose'      => BookingPurpose::BANK->value,
        'reason'       => 'Bank run',
        'needs_driver' => true,
    ]);

    expect($withDriver->needs_driver)->toBeTrue()->and($withDriver->driver_id)->toBeNull();
});

it('texts a notice only when the company switched SMS on and has its own provider (B5, VB7)', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $approver = bookingMember($company, ['approve_fleet_vehicle::booking']);
    $requester = bookingMember($company);
    Employee::factory()->create(['company_id' => $company->id, 'user_id' => $approver->id, 'mobile_phone' => '+233244000111']);

    $sms = Mockery::mock(CompanySms::class);
    $sms->shouldReceive('send')->once()->with($company->id, '+233244000111', Mockery::type('string'))->andReturn(true);
    app()->instance(CompanySms::class, $sms);

    // Switched on but no provider of its own: nothing is sent (never MSG91).
    CompanySetting::forCompany($company->id)->forceFill(['company_id' => $company->id, 'booking_sms' => true])->save();
    bookingRequest($requester, $vehicle);

    $provider = new CompanySmsProvider;
    $provider->forceFill([
        'company_id'  => $company->id,
        'provider'    => 'mnotify_bms',
        'options'     => ['api_key' => 'test', 'sender_id' => 'DEKA'],
        'is_active'   => true,
        'verified_at' => now(),
    ])->save();

    bookingRequest($requester, $vehicle, '+2 days 09:00', '+2 days 12:00');
});

it('moves a booking only by a booking manager, and never onto a clash (B5)', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'registration_no' => 'GR-9001-26']);
    $requester = bookingMember($company);
    $keeper = bookingMember($company, ['manage_fleet_vehicle::booking']);
    $service = app(VehicleBookingService::class);
    $booking = approvedBooking($company, $vehicle, $requester, '+1 day 09:00', '+1 day 12:00');
    approvedBooking($company, $vehicle, $requester, '+2 days 09:00', '+2 days 12:00');

    expectBookingRefusal(fn () => $service->reschedule($booking, $requester, now()->modify('+3 days 09:00'), now()->modify('+3 days 10:00')),
        'state', __('fleet::exceptions.booking.not-rescheduler'));
    expectBookingRefusal(fn () => $service->reschedule($booking, $keeper, now()->modify('+2 days 11:00'), now()->modify('+2 days 13:00')),
        'vehicle_id', __('fleet::exceptions.booking.clash.booking', ['vehicle' => 'GR-9001-26']));

    $moved = $service->reschedule($booking, $keeper, now()->modify('+3 days 09:00'), now()->modify('+3 days 10:00'));

    expect($moved->starts_at->equalTo(now()->modify('+3 days 09:00')))->toBeTrue()
        ->and($moved->state)->toBe(BookingState::APPROVED)
        ->and($requester->notifications()->count())->toBe(1);
});

it('stores pick-up photos by their content under its own name, and refuses forged paths (B5)', function () {
    Storage::fake('public');

    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $requester = bookingMember($company);
    $colleague = bookingMember($company);
    $service = app(VehicleBookingService::class);
    $booking = approvedBooking($company, $vehicle, $requester);

    // Signed in, as on the pick-up dialog: company storage runs in the
    // person's company context.
    $this->actingAs($requester);

    $path = $service->storePhoto(UploadedFile::fake()->image('dashboard.jpg'), $booking, $requester);

    expect(VehicleBookingService::isPhotoPath($path))->toBeTrue()
        ->and($path)->not->toContain('dashboard');

    expectBookingRefusal(fn () => $service->storePhoto(UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo 1;'), $booking, $requester),
        'photos', __('fleet::exceptions.booking.photo-type'));
    expectBookingRefusal(fn () => $service->storePhoto(UploadedFile::fake()->image('x.jpg'), $booking, $colleague),
        'photos', __('fleet::exceptions.booking.not-handover'));

    expectBookingRefusal(fn () => $service->checkOut($booking, $requester, ['odometer' => 10, 'photos' => ['fleet/bookings/../../.env']]),
        'photos', __('fleet::exceptions.booking.photo-type'));
    expectBookingRefusal(fn () => $service->checkOut($booking, $requester, ['odometer' => 10, 'photos' => array_fill(0, 5, $path)]),
        'photos', __('fleet::exceptions.booking.photo-count', ['count' => VehicleBookingService::PHOTOS_PER_STAGE]));

    $booking = $service->checkOut($booking, $requester, ['odometer' => 10, 'photos' => [$path]]);

    expect($booking->photos_out)->toBe([$path]);
});

/**
 * 2026-12-20: the quarter-hour command starts a second copy of the
 * application, so the scheduler asks first whether a booking needs it.
 */
it('starts the follow-up command only when a booking needs it', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $service = app(VehicleBookingService::class);
    $booking = approvedBooking($company, $vehicle, bookingMember($company));

    expect($service->hasFollowUps())->toBeFalse();

    $this->travel(31)->minutes();
    expect($service->hasFollowUps())->toBeTrue();

    VehicleBooking::withoutGlobalScopes()->whereKey($booking->id)->update(['state' => BookingState::IN_USE->value]);
    expect($service->hasFollowUps())->toBeFalse();

    $this->travel(3)->hours();
    expect($service->hasFollowUps())->toBeTrue();

    $service->reportLateReturns();
    expect($service->hasFollowUps())->toBeFalse();
});

function bookingNeedingDriver(User $requester, Vehicle $vehicle, string $from = '+1 day 09:00', string $until = '+1 day 12:00'): VehicleBooking
{
    return app(VehicleBookingService::class)->request($requester, [
        'vehicle_id'   => $vehicle->id,
        'starts_at'    => now()->modify($from),
        'ends_at'      => now()->modify($until),
        'purpose'      => BookingPurpose::CLIENT_VISIT->value,
        'reason'       => 'Visit Kumasi customers',
        'needs_driver' => true,
    ]);
}

it('assigns a driver with no login on approval and texts them through the company provider', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $approver = bookingMember($company, ['approve_fleet_vehicle::booking']);
    $driver = Driver::factory()->create(['company_id' => $company->id, 'employee_id' => null, 'phone' => '+233244000333']);
    $booking = bookingNeedingDriver(bookingMember($company), $vehicle);

    CompanySetting::forCompany($company->id)->forceFill(['company_id' => $company->id, 'booking_sms' => true])->save();
    $provider = new CompanySmsProvider;
    $provider->forceFill([
        'company_id'  => $company->id,
        'provider'    => 'mnotify_bms',
        'options'     => ['api_key' => 'test', 'sender_id' => 'DEKA'],
        'is_active'   => true,
        'verified_at' => now(),
    ])->save();

    $sms = Mockery::mock(CompanySms::class);
    $sms->shouldReceive('send')->once()->with($company->id, '+233244000333', Mockery::type('string'))->andReturn(true);
    app()->instance(CompanySms::class, $sms);

    app(VehicleBookingService::class)->approve($booking, $approver, null, null, $driver->id);

    expect($booking->fresh()->state)->toBe(BookingState::APPROVED)
        ->and($booking->fresh()->driver_id)->toBe($driver->id);
});

it('refuses a driver of another company or an inactive one, and approves without a driver', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $other = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $approver = bookingMember($company, ['approve_fleet_vehicle::booking']);
    $booking = bookingNeedingDriver(bookingMember($company), $vehicle);
    $foreign = Driver::factory()->create(['company_id' => $other->id]);
    $inactive = Driver::factory()->create(['company_id' => $company->id, 'is_active' => false]);

    foreach ([$foreign, $inactive] as $driver) {
        expectBookingRefusal(
            fn () => app(VehicleBookingService::class)->approve($booking, $approver, null, null, $driver->id),
            'driver_id',
            __('fleet::exceptions.booking.driver-unknown'),
        );
    }

    expect($booking->fresh()->state)->toBe(BookingState::REQUESTED);

    app(VehicleBookingService::class)->approve($booking, $approver);

    expect($booking->fresh()->state)->toBe(BookingState::APPROVED)
        ->and($booking->fresh()->driver_id)->toBeNull();
});

it('refuses a driver already sent on an overlapping booking', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $approver = bookingMember($company, ['approve_fleet_vehicle::booking']);
    $driver = Driver::factory()->create(['company_id' => $company->id, 'name' => 'Ama Owusu']);
    $first = bookingNeedingDriver(bookingMember($company), Vehicle::factory()->create(['company_id' => $company->id]));
    $second = bookingNeedingDriver(bookingMember($company), Vehicle::factory()->create(['company_id' => $company->id]), '+1 day 11:00', '+1 day 14:00');

    app(VehicleBookingService::class)->approve($first, $approver, null, null, $driver->id);

    expect(app(VehicleBookingService::class)->freeDrivers($second)->pluck('id')->all())->not->toContain($driver->id);

    expectBookingRefusal(
        fn () => app(VehicleBookingService::class)->approve($second, $approver, null, null, $driver->id),
        'driver_id',
        __('fleet::exceptions.booking.driver-busy', ['driver' => 'Ama Owusu']),
    );

    expect($second->fresh()->state)->toBe(BookingState::REQUESTED);
});

it('refuses a driver on a self-drive booking', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $approver = bookingMember($company, ['approve_fleet_vehicle::booking']);
    // Requested before any driver record exists: VB5 checks the requester's
    // own licence only where the company keeps drivers.
    $booking = bookingRequest(bookingMember($company), $vehicle);
    $driver = Driver::factory()->create(['company_id' => $company->id]);

    expectBookingRefusal(
        fn () => app(VehicleBookingService::class)->approve($booking, $approver, null, null, $driver->id),
        'driver_id',
        __('fleet::exceptions.booking.driver-self-drive'),
    );
});

it('changes, clears and refuses the driver of a booking by the approve rules, only before pick-up', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $approver = bookingMember($company, ['approve_fleet_vehicle::booking']);
    $requester = bookingMember($company);
    // Requested before any driver record exists: VB5 checks a self-driver's
    // own licence only where the company keeps drivers.
    $selfDrive = bookingRequest(bookingMember($company), Vehicle::factory()->create(['company_id' => $company->id]), '+2 days 09:00', '+2 days 12:00');
    $first = Driver::factory()->create(['company_id' => $company->id, 'name' => 'Kofi Mensah']);
    $second = Driver::factory()->create(['company_id' => $company->id, 'name' => 'Efua Boateng']);
    $foreign = Driver::factory()->create(['company_id' => FleetHelper::enable(FleetHelper::company())->id]);
    $booking = bookingNeedingDriver($requester, Vehicle::factory()->create(['company_id' => $company->id]));
    $other = bookingNeedingDriver(bookingMember($company), Vehicle::factory()->create(['company_id' => $company->id]), '+1 day 10:00', '+1 day 11:00');
    $service = app(VehicleBookingService::class);

    $service->approve($booking, $approver, null, null, $first->id);
    $service->assignDriver($booking, $approver, $second->id);
    expect($booking->fresh()->driver_id)->toBe($second->id);

    // The same busy rule as approve: Efua is now on $booking.
    expectBookingRefusal(
        fn () => $service->assignDriver($other, $approver, $second->id),
        'driver_id',
        __('fleet::exceptions.booking.driver-busy', ['driver' => 'Efua Boateng']),
    );
    expectBookingRefusal(fn () => $service->assignDriver($booking, $approver, $foreign->id), 'driver_id', __('fleet::exceptions.booking.driver-unknown'));
    expectBookingRefusal(fn () => $service->assignDriver($booking, $requester, $first->id), 'state', __('fleet::exceptions.booking.not-approver'));

    $service->assignDriver($booking, $approver, null);
    expect($booking->fresh()->driver_id)->toBeNull();

    VehicleBooking::withoutGlobalScopes()->whereKey($booking->id)->update(['state' => BookingState::IN_USE->value]);
    expectBookingRefusal(fn () => $service->assignDriver($booking, $approver, $first->id), 'state', __('fleet::exceptions.booking.driver-change-closed'));

    expectBookingRefusal(fn () => $service->assignDriver($selfDrive, $approver, $first->id), 'driver_id', __('fleet::exceptions.booking.driver-self-drive'));
});

it('alerts the reviewer of a request and the requester of the decision on their phones', function () {
    config(['services.fcm.service_account' => json_encode(['project_id' => 'deka-test', 'client_email' => 'push@deka-test.iam.gserviceaccount.com', 'private_key' => 'unused'])]);
    Queue::fake([SendPushNotification::class]);

    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $approver = bookingMember($company, ['approve_fleet_vehicle::booking']);
    $requester = bookingMember($company);

    $booking = bookingRequest($requester, $vehicle);
    app(VehicleBookingService::class)->refuse($booking, $approver, 'Needed for the audit');

    $pushed = fn (string $type, User $user): bool => Queue::pushed(
        SendPushNotification::class,
        fn ($job): bool => $job->type === $type && $job->userIds === [$user->id] && $job->recordId === (string) $booking->id && $job->companyId === $company->id,
    )->isNotEmpty();

    expect($pushed('approval', $approver))->toBeTrue()
        ->and($pushed('booking', $requester))->toBeTrue();
});
