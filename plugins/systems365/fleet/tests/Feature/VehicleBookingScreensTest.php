<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;
use Systems365\Fleet\Enums\BookingPurpose;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource\Pages\BookingCalendar;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource\Pages\CreateVehicleBooking;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource\Pages\ListVehicleBookings;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource\Pages\ViewVehicle;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource\RelationManagers\BookingsRelationManager;
use Systems365\Fleet\Filament\OverviewCard;
use Systems365\Fleet\Filament\Widgets\BookingCalendarWidget;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\Contributions\DashboardCardRegistry;

require_once __DIR__.'/../Helpers/FleetHelper.php';

/**
 * Fleet plan B3 screens (mockup approved 2026-12-05): Book a vehicle offers
 * only free vehicles, My bookings shows a person their own, and Approve /
 * Refuse appear only to someone who may decide. Every button calls
 * VehicleBookingService, so the rules themselves are in VehicleBookingTest.
 */
beforeEach(function () {
    FleetHelper::install();
});

const STAFF_BOOKING_PERMISSIONS = ['view_any_fleet_vehicle::booking', 'view_fleet_vehicle::booking', 'create_fleet_vehicle::booking'];

function screenBooking(int $companyId, Vehicle $vehicle, User $requester, array $overrides = []): VehicleBooking
{
    return VehicleBooking::factory()->create([
        'company_id'   => $companyId,
        'vehicle_id'   => $vehicle->getKey(),
        'requester_id' => $requester->getKey(),
        'starts_at'    => now()->modify('+1 day 09:00'),
        'ends_at'      => now()->modify('+1 day 12:00'),
        ...$overrides,
    ]);
}

it('books a free vehicle from the form and never offers a taken one', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $free = Vehicle::factory()->create(['company_id' => $company->id, 'registration_no' => 'GR-5501-26']);
    $taken = Vehicle::factory()->create(['company_id' => $company->id, 'registration_no' => 'GR-5502-26']);
    $lorry = Vehicle::factory()->create(['company_id' => $company->id, 'registration_no' => 'GR-5503-26', 'is_bookable' => false]);
    $someone = User::factory()->create();
    screenBooking($company->id, $taken, $someone, ['state' => BookingState::APPROVED]);

    $user = FilamentHelper::actingAsCompanyUser([$company], STAFF_BOOKING_PERMISSIONS);

    $page = Livewire::test(CreateVehicleBooking::class)
        ->fillForm([
            'starts_at' => now()->modify('+1 day 10:00')->format('Y-m-d H:i'),
            'ends_at'   => now()->modify('+1 day 11:00')->format('Y-m-d H:i'),
        ]);

    $options = $page->instance()->form->getComponent('vehicle_id')->getOptions();

    expect($options)->toHaveKey($free->id)
        ->not->toHaveKey($taken->id)
        ->not->toHaveKey($lorry->id);

    $page->fillForm([
        'purpose'    => BookingPurpose::BANK->value,
        'reason'     => 'Deposit at the bank',
        'vehicle_id' => $free->id,
    ])
        ->call('create')
        ->assertHasNoFormErrors()
        // U149: back on My bookings, where the new request is listed.
        ->assertRedirect(VehicleBookingResource::getUrl('index', ['tab' => 'mine']));

    $booking = VehicleBooking::query()->where('vehicle_id', $free->id)->firstOrFail();

    expect($booking->state)->toBe(BookingState::REQUESTED)
        ->and($booking->requester_id)->toBe($user->id)
        ->and($booking->company_id)->toBe($company->id);
});

it('shows a staff member their own bookings only, with no approve button', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $user = FilamentHelper::actingAsCompanyUser([$company], STAFF_BOOKING_PERMISSIONS);
    $colleague = User::factory()->create();

    $mine = screenBooking($company->id, $vehicle, $user);
    $theirs = screenBooking($company->id, $vehicle, $colleague, ['starts_at' => now()->modify('+2 days 09:00'), 'ends_at' => now()->modify('+2 days 10:00')]);

    Livewire::test(ListVehicleBookings::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs])
        ->assertTableActionHidden('approve', $mine)
        ->assertTableActionVisible('cancelBooking', $mine)
        // U147: "18 Dec 2026, 09:00", as in the booking notices; no seconds.
        ->assertSee($mine->starts_at->format('d M Y, H:i'))
        ->assertDontSee($mine->starts_at->format('H:i:s'));
});

it('says there are no vehicle bookings yet in plain words when the list is empty (U151)', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser([$company], STAFF_BOOKING_PERMISSIONS);

    Livewire::test(ListVehicleBookings::class)
        ->assertSee(__('fleet::bookings.empty.heading'))
        ->assertDontSee('No Vehicle bookings');
});

it('lets an approver approve a request from the review list, and refuses a blank refusal reason', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $requester = User::factory()->create(['is_active' => true]);
    $requester->allowedCompanies()->sync([$company->id]);
    FilamentHelper::actingAsCompanyUser([$company], [...STAFF_BOOKING_PERMISSIONS, 'approve_fleet_vehicle::booking']);

    $first = screenBooking($company->id, $vehicle, $requester);
    $second = screenBooking($company->id, $vehicle, $requester, ['starts_at' => now()->modify('+3 days 09:00'), 'ends_at' => now()->modify('+3 days 10:00')]);

    Livewire::test(ListVehicleBookings::class)
        ->assertCanSeeTableRecords([$first, $second])
        ->callTableAction('approve', $first, ['vehicle_id' => $vehicle->id])
        ->assertHasNoTableActionErrors()
        ->callTableAction('refuse', $second, ['reason' => ''])
        ->assertNotified(__('fleet::exceptions.booking.refusal-reason'));

    expect($first->fresh()->state)->toBe(BookingState::APPROVED)
        ->and($second->fresh()->state)->toBe(BookingState::REQUESTED);
});

it('shows the vehicle\'s Bookings tab with the distance driven to reviewers only (B5)', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $someone = User::factory()->create();
    $trip = screenBooking($company->id, $vehicle, $someone, [
        'state'        => BookingState::RETURNED,
        'starts_at'    => now()->subDays(2),
        'ends_at'      => now()->subDays(2)->addHours(3),
        'odometer_out' => 1000,
        'odometer_in'  => 1142.5,
    ]);

    FilamentHelper::actingAsCompanyUser([$company], [...STAFF_BOOKING_PERMISSIONS, 'view_any_fleet_vehicle', 'view_fleet_vehicle']);

    expect(BookingsRelationManager::canViewForRecord($vehicle, ViewVehicle::class))->toBeFalse();

    FilamentHelper::actingAsCompanyUser([$company], [...STAFF_BOOKING_PERMISSIONS, 'view_any_fleet_vehicle', 'view_fleet_vehicle', 'approve_fleet_vehicle::booking']);

    expect(BookingsRelationManager::canViewForRecord($vehicle, ViewVehicle::class))->toBeTrue();

    Livewire::test(BookingsRelationManager::class, ['ownerRecord' => $vehicle, 'pageClass' => ViewVehicle::class])
        ->assertCanSeeTableRecords([$trip])
        ->assertSee('142.5 km');
});

it('shows the calendar read only, with a person\'s own bookings unless they review (B5)', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $someone = User::factory()->create();
    $theirs = screenBooking($company->id, $vehicle, $someone, ['state' => BookingState::APPROVED]);

    $staff = FilamentHelper::actingAsCompanyUser([$company], STAFF_BOOKING_PERMISSIONS);
    $mine = screenBooking($company->id, $vehicle, $staff, [
        'starts_at' => now()->modify('+2 days 09:00'),
        'ends_at'   => now()->modify('+2 days 12:00'),
    ]);
    $window = ['start' => now()->toIso8601String(), 'end' => now()->addWeek()->toIso8601String()];

    Livewire::test(BookingCalendar::class)->assertOk();

    $widget = Livewire::test(BookingCalendarWidget::class);
    $ids = collect($widget->instance()->fetchEvents($window))->pluck('id')->all();

    expect($ids)->toBe([$mine->id]);

    // A forged click on someone else's booking finds nothing; a drag by
    // someone who may not move bookings is put back and changes nothing.
    expect(fn () => $widget->instance()->onEventClick(['id' => $theirs->id]))->toThrow(ModelNotFoundException::class);
    expect($widget->instance()->onEventDrop([
        'id'    => $mine->id,
        'start' => now()->addMonth()->toIso8601String(),
        'end'   => now()->addMonth()->addHour()->toIso8601String(),
    ], [], [], [], null, null))->toBeTrue()
        ->and($mine->fresh()->starts_at->equalTo($mine->starts_at))->toBeTrue();

    FilamentHelper::actingAsCompanyUser([$company], [...STAFF_BOOKING_PERMISSIONS, 'approve_fleet_vehicle::booking']);

    $ids = collect(Livewire::test(BookingCalendarWidget::class)->instance()->fetchEvents($window))->pluck('id')->sort()->values()->all();

    expect($ids)->toBe(collect([$theirs->id, $mine->id])->sort()->values()->all());
});

it('lets a booking manager move a booking by dragging it on the calendar (B5)', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $someone = User::factory()->create();
    $booking = screenBooking($company->id, $vehicle, $someone, ['state' => BookingState::APPROVED]);

    FilamentHelper::actingAsCompanyUser([$company], [...STAFF_BOOKING_PERMISSIONS, 'manage_fleet_vehicle::booking']);

    $from = now()->modify('+3 days 14:00')->startOfMinute();
    $revert = Livewire::test(BookingCalendarWidget::class)->instance()->onEventDrop([
        'id'    => $booking->id,
        'start' => $from->toIso8601String(),
        'end'   => $from->copy()->addHours(2)->toIso8601String(),
    ], [], [], [], null, null);

    expect($revert)->toBeFalse()
        ->and($booking->fresh()->starts_at->equalTo($from))->toBeTrue()
        ->and($booking->fresh()->ends_at->equalTo($from->copy()->addHours(2)))->toBeTrue();
});

it('shows requests waiting, vehicles out and late returns on the Overview to reviewers of that company only (B6)', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $other = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $foreignVehicle = Vehicle::factory()->create(['company_id' => $other->id]);
    $someone = User::factory()->create();

    screenBooking($company->id, $vehicle, $someone);
    screenBooking($company->id, $vehicle, $someone, ['state' => BookingState::IN_USE, 'starts_at' => now()->subHours(5), 'ends_at' => now()->subHour(), 'checked_out_at' => now()->subHours(5)]);
    screenBooking($company->id, $vehicle, $someone, ['state' => BookingState::IN_USE, 'starts_at' => now()->subHour(), 'ends_at' => now()->addHours(2), 'checked_out_at' => now()->subHour()]);
    // Another company's: never counted.
    screenBooking($other->id, $foreignVehicle, $someone);
    screenBooking($other->id, $foreignVehicle, $someone, ['state' => BookingState::IN_USE, 'starts_at' => now()->subHours(5), 'ends_at' => now()->subHour(), 'checked_out_at' => now()->subHours(5)]);

    expect(DashboardCardRegistry::has('fleet'))->toBeTrue();

    FilamentHelper::actingAsCompanyUser([$company], STAFF_BOOKING_PERMISSIONS);

    expect(OverviewCard::visible())->toBeFalse()
        ->and(OverviewCard::attention())->toBe([]);

    FilamentHelper::actingAsCompanyUser([$company], [...STAFF_BOOKING_PERMISSIONS, 'approve_fleet_vehicle::booking']);

    $card = OverviewCard::data();

    expect(OverviewCard::visible())->toBeTrue()
        ->and(array_column($card['items'], 'value'))->toBe(['1', '2', '1'])
        ->and(array_column(OverviewCard::attention(), 'count'))->toBe([1, 1]);

    FleetHelper::disable($company);

    expect(OverviewCard::visible())->toBeFalse();
});
