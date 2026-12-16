<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Models\VehicleDowntime;
use Systems365\Logistics\Enums\OffRoadCheck;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Filament\Clusters\Configurations\Pages\ManageCompanySettings;
use Systems365\Logistics\Filament\Clusters\Reporting\Pages\FleetUtilisation;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\FleetKpis;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

/*
 * WP-25. The clock is fixed at 2026-06-15 12:00 and the period is 1 to 10
 * June: ten whole days (240 hours) in the past. Every vehicle is created
 * with created_at in January, set explicitly: the fleet counts a vehicle
 * only from the day it was recorded, and the factory would otherwise date it
 * "now", after the period.
 */
beforeEach(function () {
    LogisticsHelper::install();

    $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00:00'));
});

function wp25Vehicle($company, array $overrides = []): Vehicle
{
    return Vehicle::factory()->create(array_merge([
        'company_id'  => $company->id,
        'is_active'   => true,
        'capacity_kg' => 1000,
        'capacity_m3' => 0,
        'created_at'  => '2026-01-01 00:00:00',
    ], $overrides));
}

function wp25Trip($company, Vehicle $vehicle, string $start, ?string $end, array $overrides = []): Trip
{
    return Trip::create(array_merge([
        'company_id'      => $company->id,
        'vehicle_id'      => $vehicle->id,
        'state'           => TripState::COMPLETED,
        'actual_start_at' => $start,
        'actual_end_at'   => $end,
        // Null unless a test is about distance: "no reading" is the case
        // the rule must not count as 0 km.
        'odometer_start'  => null,
        'odometer_end'    => null,
    ], $overrides));
}

function wp25Kpis(?array $vehicleIds = null): array
{
    return app(FleetKpis::class)->forPeriod(
        CarbonImmutable::parse('2026-06-01'),
        CarbonImmutable::parse('2026-06-10'),
        $vehicleIds,
    );
}

it('counts availability from off-the-road time and utilisation from days with a trip', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = wp25Vehicle($company);

    // Two whole days off the road, and four hours on another day.
    VehicleDowntime::factory()->create(['vehicle_id' => $vehicle->id, 'starts_at' => '2026-06-01 00:00', 'ends_at' => '2026-06-03 00:00']);
    VehicleDowntime::factory()->create(['vehicle_id' => $vehicle->id, 'starts_at' => '2026-06-07 08:00', 'ends_at' => '2026-06-07 12:00']);

    wp25Trip($company, $vehicle, '2026-06-04 08:00', '2026-06-04 14:00');
    // Across midnight: two days deployed (K1).
    wp25Trip($company, $vehicle, '2026-06-05 22:00', '2026-06-06 02:00');
    // Cancelled: never counted.
    wp25Trip($company, $vehicle, '2026-06-08 08:00', '2026-06-08 18:00', ['state' => TripState::CANCELLED]);

    CompanyHelper::actingAsCompanyUser($company, []);

    $row = wp25Kpis()['vehicles'][$vehicle->id];

    // (240 - 48 - 4) / 240 hours.
    expect($row['availability'])->toBe(78.3)
        // The four-hour stop leaves 7 June available; 1 and 2 June are not.
        ->and($row['available_days'])->toBe(8)
        ->and($row['deployed_days'])->toBe(3)
        ->and($row['utilisation'])->toBe(37.5)
        ->and($row['trips'])->toBe(2);
});

it('measures productive time against the company working hours, 6 days of 10 hours by default', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = wp25Vehicle($company);

    $setting = CompanySetting::forCompany($company->id);

    expect($setting->working_days_per_week)->toBe(6)
        ->and((float) $setting->working_hours_per_day)->toBe(10.0);

    wp25Trip($company, $vehicle, '2026-06-04 08:00', '2026-06-04 14:00');

    CompanyHelper::actingAsCompanyUser($company, []);

    // 240 hours x 60/168 = 85.7 working hours; 6 of them on a trip.
    expect(wp25Kpis()['vehicles'][$vehicle->id]['productive_time'])->toBe(7.0);

    // The company's own hours, not a shared default.
    CompanySetting::forCompany($company->id)->forceFill([
        'working_days_per_week' => 5,
        'working_hours_per_day' => 8,
    ])->save();

    // 240 x 40/168 = 57.1 working hours.
    expect(wp25Kpis()['vehicles'][$vehicle->id]['productive_time'])->toBe(10.5);
});

it('takes the higher of the weight and volume load factor', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = wp25Vehicle($company, ['capacity_kg' => 1000, 'capacity_m3' => 10]);

    $trip = wp25Trip($company, $vehicle, '2026-06-04 08:00', '2026-06-04 14:00');
    $trip->shipments()->attach(LogisticsHelper::shipment($company, ['total_weight_kg' => 200, 'total_volume_m3' => 8])->id);

    CompanyHelper::actingAsCompanyUser($company, []);

    // 20 % by weight, 80 % by volume: a van full of light goods is full (K2).
    expect(wp25Kpis()['vehicles'][$vehicle->id]['load_factor'])->toBe(80.0);
});

it('works the fleet total out from the totals, never by averaging the rows', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $small = wp25Vehicle($company, ['capacity_kg' => 1000]);
    $large = wp25Vehicle($company, ['capacity_kg' => 9000]);

    wp25Trip($company, $small, '2026-06-04 08:00', '2026-06-04 14:00')
        ->shipments()->attach(LogisticsHelper::shipment($company, ['total_weight_kg' => 1000, 'total_volume_m3' => 0])->id);
    wp25Trip($company, $large, '2026-06-04 08:00', '2026-06-04 14:00')
        ->shipments()->attach(LogisticsHelper::shipment($company, ['total_weight_kg' => 900, 'total_volume_m3' => 0])->id);

    CompanyHelper::actingAsCompanyUser($company, []);

    $kpis = wp25Kpis();

    expect($kpis['vehicles'][$small->id]['load_factor'])->toBe(100.0)
        ->and($kpis['vehicles'][$large->id]['load_factor'])->toBe(10.0)
        // 1,900 kg of 10,000 kg offered, not (100 + 10) / 2.
        ->and($kpis['fleet']['load_factor'])->toBe(19.0);
});

it('estimates empty km from odometer gaps and counts a trip without readings as not measured', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = wp25Vehicle($company);
    $unread = wp25Vehicle($company);

    // Before the period: only its closing reading matters.
    wp25Trip($company, $vehicle, '2026-05-30 08:00', '2026-05-30 12:00', ['odometer_start' => 900, 'odometer_end' => 1000]);
    wp25Trip($company, $vehicle, '2026-06-02 08:00', '2026-06-02 12:00', ['odometer_start' => 1050, 'odometer_end' => 1150]);
    wp25Trip($company, $vehicle, '2026-06-04 08:00', '2026-06-04 12:00', ['odometer_start' => 1150, 'odometer_end' => 1300]);
    wp25Trip($company, $vehicle, '2026-06-06 08:00', '2026-06-06 12:00');

    wp25Trip($company, $unread, '2026-06-04 08:00', '2026-06-04 12:00');

    CompanyHelper::actingAsCompanyUser($company, []);

    $kpis = wp25Kpis();
    $row = $kpis['vehicles'][$vehicle->id];

    // 50 km repositioning of 300 km driven.
    expect($row['empty_km'])->toBe(50.0)
        ->and($row['loaded_km'])->toBe(250.0)
        ->and($row['empty_running'])->toBe(16.7)
        ->and($row['km'])->toBe(300.0)
        ->and($row['unmeasured_trips'])->toBe(1)
        ->and(FleetUtilisation::source('km', $row))->toBe('Odometer; 1 trips not measured');

    // No reading at all: not measured, never 0 km.
    expect($kpis['vehicles'][$unread->id]['km'])->toBeNull()
        ->and($kpis['vehicles'][$unread->id]['empty_running'])->toBeNull()
        ->and(FleetUtilisation::format('km', $kpis['vehicles'][$unread->id]['km']))->toBe('Not measured');
});

it('counts a picked-up booking day as deployed and its km as driven, never as empty running (Fleet B6)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = wp25Vehicle($company);

    wp25Trip($company, $vehicle, '2026-06-02 08:00', '2026-06-02 12:00', ['odometer_start' => 1000, 'odometer_end' => 1100]);
    wp25Trip($company, $vehicle, '2026-06-05 08:00', '2026-06-05 12:00', ['odometer_start' => 1200, 'odometer_end' => 1250]);

    $booking = fn (array $values): VehicleBooking => VehicleBooking::factory()->create(array_merge([
        'company_id'     => $company->id,
        'vehicle_id'     => $vehicle->id,
        'starts_at'      => '2026-06-03 08:00',
        'ends_at'        => '2026-06-03 18:00',
        'state'          => BookingState::RETURNED,
        'checked_out_at' => '2026-06-03 08:00',
        'checked_in_at'  => '2026-06-03 17:00',
        'odometer_out'   => 1120,
        'odometer_in'    => 1180,
    ], $values));

    // Driven between the two trips: 60 km of the 100 km gap.
    $booking([]);
    // Approved but never picked up: not deployed, no km.
    $booking(['starts_at' => '2026-06-08 08:00', 'ends_at' => '2026-06-08 18:00', 'state' => BookingState::APPROVED, 'checked_out_at' => null, 'checked_in_at' => null, 'odometer_out' => null, 'odometer_in' => null]);

    CompanyHelper::actingAsCompanyUser($company, []);

    $row = wp25Kpis()['vehicles'][$vehicle->id];

    expect($row['deployed_days'])->toBe(3)
        ->and($row['utilisation'])->toBe(30.0)
        ->and($row['bookings'])->toBe(1)
        ->and($row['booking_km'])->toBe(60.0)
        ->and($row['loaded_km'])->toBe(150.0)
        ->and($row['empty_km'])->toBe(40.0)
        ->and($row['km'])->toBe(250.0)
        ->and($row['empty_running'])->toBe(16.0)
        ->and($row['trips'])->toBe(2);
});

it('scores on time by the promised date and counts a shared shipment once for the fleet', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $first = wp25Vehicle($company);
    $second = wp25Vehicle($company);

    $onTime = LogisticsHelper::shipment($company, [
        'state'                => ShipmentState::DELIVERED,
        'expected_delivery_at' => '2026-06-05 18:00',
        'actual_delivery_at'   => '2026-06-05 10:00',
    ]);
    $late = LogisticsHelper::shipment($company, [
        'state'                => ShipmentState::DELIVERED,
        'expected_delivery_at' => '2026-06-04 10:00',
        'actual_delivery_at'   => '2026-06-05 10:00',
    ]);
    // Never promised: not scored (expected_delivery_at nulled explicitly,
    // the factory would otherwise promise a date).
    $unpromised = LogisticsHelper::shipment($company, [
        'state'                => ShipmentState::DELIVERED,
        'expected_delivery_at' => null,
        'actual_delivery_at'   => '2026-06-05 10:00',
    ]);

    wp25Trip($company, $first, '2026-06-04 08:00', '2026-06-05 12:00')
        ->shipments()->attach([$onTime->id, $late->id, $unpromised->id]);
    // A second leg of the on-time shipment, on another vehicle.
    wp25Trip($company, $second, '2026-06-05 08:00', '2026-06-05 09:00')
        ->shipments()->attach([$onTime->id]);

    CompanyHelper::actingAsCompanyUser($company, []);

    $kpis = wp25Kpis();

    expect($kpis['vehicles'][$first->id]['on_time_rate'])->toBe(50.0)
        ->and($kpis['vehicles'][$second->id]['on_time_rate'])->toBe(100.0)
        // One on time and one late delivery, not two on time.
        ->and($kpis['fleet']['on_time'])->toBe(1)
        ->and($kpis['fleet']['late'])->toBe(1)
        ->and($kpis['fleet']['on_time_rate'])->toBe(50.0);
});

it('never counts another company’s vehicles, trips or off-the-road periods', function () {
    $mine = LogisticsHelper::enable(LogisticsHelper::company());
    $theirs = LogisticsHelper::enable(LogisticsHelper::company());

    $ours = wp25Vehicle($mine);
    $foreign = wp25Vehicle($theirs);

    wp25Trip($mine, $ours, '2026-06-04 08:00', '2026-06-04 10:00');
    wp25Trip($theirs, $foreign, '2026-06-04 08:00', '2026-06-04 10:00');
    VehicleDowntime::factory()->create(['vehicle_id' => $foreign->id, 'starts_at' => '2026-06-01 00:00', 'ends_at' => '2026-06-10 00:00']);

    CompanyHelper::actingAsCompanyUser($mine, []);

    // Even when asked for the other company's vehicle by id.
    $kpis = wp25Kpis([$ours->id, $foreign->id]);

    expect(array_keys($kpis['vehicles']))->toBe([$ours->id])
        ->and($kpis['fleet']['trips'])->toBe(1)
        ->and($kpis['fleet']['availability'])->toBe(100.0);
});

it('leaves out an archived vehicle and a vehicle recorded after the period', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    $archived = wp25Vehicle($company, ['is_active' => false]);
    $later = wp25Vehicle($company, ['created_at' => '2026-06-12 00:00:00']);

    CompanyHelper::actingAsCompanyUser($company, []);

    $kpis = wp25Kpis();

    expect($kpis['vehicles'])->not->toHaveKey($archived->id)
        // Listed, but nothing to measure: it was not in the fleet yet.
        ->and($kpis['vehicles'][$later->id]['availability'])->toBeNull()
        ->and($kpis['fleet']['availability'])->toBeNull();
});

it('shows the report only to a holder of its permission in a company with Logistics', function () {
    $enabled = LogisticsHelper::enable(LogisticsHelper::company());
    $off = LogisticsHelper::company();

    CompanyHelper::actingAsCompanyUser($enabled, []);
    expect(FleetUtilisation::canAccess())->toBeFalse();

    CompanyHelper::actingAsCompanyUser($enabled, ['page_logistics_fleet_utilisation']);
    expect(FleetUtilisation::canAccess())->toBeTrue();

    CompanyHelper::actingAsCompanyUser($off, ['page_logistics_fleet_utilisation']);
    expect(FleetUtilisation::canAccess())->toBeFalse();
});

it('lists this company’s active vehicles with their figures once the report is generated', function () {
    $mine = LogisticsHelper::enable(LogisticsHelper::company());
    $theirs = LogisticsHelper::enable(LogisticsHelper::company());

    $ours = wp25Vehicle($mine);
    $foreign = wp25Vehicle($theirs);

    CompanyHelper::actingAsCompanyUser($mine, ['page_logistics_fleet_utilisation']);

    Livewire::test(FleetUtilisation::class)
        ->assertCanNotSeeTableRecords([$ours])
        ->call('showReport')
        ->assertOk()
        ->assertCanSeeTableRecords([$ours])
        ->assertCanNotSeeTableRecords([$foreign])
        ->assertSee('Whole fleet');
});

it('generates the fleet utilisation page permission', function () {
    // Every other test grants the name by hand; this one proves Shield makes
    // it, or the report could never be opened in production.
    FilamentHelper::bootAdminPanel();

    $generated = collect(FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all();

    expect($generated)->toContain('page_logistics_fleet_utilisation');
});

it('saves the off-the-road check and working hours per company', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $other = LogisticsHelper::enable(LogisticsHelper::company());

    FilamentHelper::actingAsCompanyUser($company, ['page_logistics_manage_company_settings']);

    Livewire::test(ManageCompanySettings::class)
        ->assertFormSet([
            'off_road_check'        => OffRoadCheck::WARN,
            'working_days_per_week' => 6,
        ])
        ->fillForm([
            'off_road_check'        => 'block',
            'working_days_per_week' => 5,
            'working_hours_per_day' => 8,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $setting = CompanySetting::forCompany($company->id);

    expect($setting->off_road_check->value)->toBe('block')
        ->and($setting->working_days_per_week)->toBe(5)
        ->and((float) $setting->working_hours_per_day)->toBe(8.0)
        // Another company keeps the defaults.
        ->and(CompanySetting::forCompany($other->id)->working_days_per_week)->toBe(6);

    Livewire::test(ManageCompanySettings::class)
        ->fillForm(['working_days_per_week' => 8])
        ->call('save')
        ->assertHasFormErrors(['working_days_per_week']);
});
