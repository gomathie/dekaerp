<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Fleet\Enums\ContractPeriod;
use Systems365\Fleet\Enums\DocumentType;
use Systems365\Fleet\Models\Document;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Services\CompanyProvisioner as FleetProvisioner;
use Systems365\Fleet\Services\OdometerHistory;
use Systems365\Fleet\Services\VehicleLogService;
use Systems365\Logistics\Enums\ExpenseState;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Filament\Clusters\Reporting\Pages\VehicleCosts;
use Systems365\Logistics\Models\Expense;
use Systems365\Logistics\Models\ExpenseCategory;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\ContractPoster;
use Systems365\Partner\Models\Partner;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

/**
 * WP-15 (O2, O3, O14), §6b O1 and O5: Fleet's fuel, service and contract
 * costs reach Logistics as expenses on the WP-8 path, and the vehicle cost
 * report adds them up.
 */
beforeEach(function () {
    LogisticsHelper::install();

    URL::resolveMissingNamedRoutesUsing(fn (): string => '#');

    $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00'));

    // The shared categories the seeder provides; inserted directly when
    // missing, because a model save would stamp a company on them.
    foreach (['FUEL' => 'Fuel', 'REPAIRS' => 'Repairs', 'OTHER' => 'Other', 'SUBCONTRACTOR' => 'Subcontractor'] as $code => $name) {
        if (! ExpenseCategory::withoutGlobalScopes()->where('code', $code)->whereNull('company_id')->exists()) {
            DB::table('logistics_expense_categories')->insert([
                'code'              => $code,
                'name'              => $name,
                'is_active'         => true,
                'requires_receipt'  => false,
                'is_subcontracting' => $code === 'SUBCONTRACTOR',
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
        }
    }
});

function costVehicle($company): Vehicle
{
    return Vehicle::factory()->create(['company_id' => $company->id, 'registration_no' => 'GC-100-26', 'is_active' => true]);
}

function costTripOnTheRoad($company, Vehicle $vehicle, array $overrides = []): Trip
{
    $driver = Driver::factory()->create(['company_id' => $company->id, 'is_active' => true]);

    return Trip::create(array_merge([
        'company_id'      => $company->id,
        'state'           => TripState::IN_PROGRESS,
        'vehicle_id'      => $vehicle->id,
        'driver_id'       => $driver->id,
        'actual_start_at' => '2026-06-14 06:00',
        'odometer_start'  => 20000,
    ], $overrides));
}

it('books a fuel entry as a draft fuel expense on the trip that was on the road', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = costVehicle($company);
    $trip = costTripOnTheRoad($company, $vehicle);

    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_fuel::entry']);

    $entry = app(VehicleLogService::class)->recordFuel([
        'vehicle_id' => $vehicle->id,
        'filled_at'  => '2026-06-14 10:00',
        'fuel_type'  => 'diesel',
        'litres'     => 50,
        'amount'     => 600,
        'odometer'   => 20150,
        'station'    => 'Total Kasoa',
    ]);

    $expense = Expense::withoutGlobalScopes()->findOrFail($entry->expense_id);

    expect($expense->state)->toBe(ExpenseState::DRAFT)
        ->and($expense->company_id)->toBe($company->id)
        ->and($expense->vehicle_id)->toBe($vehicle->id)
        ->and($expense->trip_id)->toBe($trip->id)
        ->and((float) $expense->amount)->toBe(600.0)
        ->and($expense->category->code)->toBe('FUEL')
        ->and($expense->description)->toBe('Fuel: 50.00 L at Total Kasoa')
        ->and($entry->trip_id)->toBe($trip->id)
        ->and($trip->co2Kg())->toBe(134.0);
});

it('books a service as a repair expense payable to the garage', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = costVehicle($company);
    $garage = Partner::factory()->create(['company_id' => $company->id]);

    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_service::entry']);

    $entry = app(VehicleLogService::class)->recordService([
        'vehicle_id'  => $vehicle->id,
        'serviced_at' => '2026-06-12',
        'description' => 'Brake pads',
        'amount'      => 900,
        'vendor_id'   => $garage->id,
    ]);

    $expense = Expense::withoutGlobalScopes()->findOrFail($entry->expense_id);

    expect($expense->category->code)->toBe('REPAIRS')
        ->and($expense->payee_id)->toBe($garage->id)
        ->and($expense->trip_id)->toBeNull()
        ->and($expense->description)->toBe('Service: Brake pads');
});

it('books no expense for a company that uses fleet without logistics', function () {
    $company = LogisticsHelper::company();
    app(FleetProvisioner::class)->enable($company);
    $vehicle = costVehicle($company);

    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_fuel::entry']);

    $entry = app(VehicleLogService::class)->recordFuel([
        'vehicle_id' => $vehicle->id,
        'fuel_type'  => 'petrol',
        'litres'     => 30,
        'amount'     => 400,
    ]);

    expect($entry->expense_id)->toBeNull()
        ->and(Expense::withoutGlobalScopes()->count())->toBe(0);
});

it('refuses a fuel reading lower than the trip\'s start reading', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = costVehicle($company);
    costTripOnTheRoad($company, $vehicle);

    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_fuel::entry']);

    expect(fn () => app(VehicleLogService::class)->recordFuel([
        'vehicle_id' => $vehicle->id,
        'filled_at'  => '2026-06-14 10:00',
        'fuel_type'  => 'diesel',
        'litres'     => 50,
        'amount'     => 600,
        'odometer'   => 19990,
    ]))->toThrow(ValidationException::class, 'The odometer reading 19,990.0 km is lower than the last reading, 20,000.0 km on Jun 14, 2026 (Trip). Check the number.');

    expect(FuelEntry::withoutGlobalScopes()->count())->toBe(0)
        ->and(app(OdometerHistory::class)->timeline($vehicle)->pluck('source')->all())->toBe(['trip']);
});

it('posts one expense per contract period and does not post the same period twice', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = costVehicle($company);

    $contract = Document::create([
        'vehicle_id'       => $vehicle->id,
        'type'             => DocumentType::CONTRACT,
        'number'           => 'LEASE-9',
        'issued_at'        => '2026-04-15',
        'recurring_amount' => 2500,
        'period'           => ContractPeriod::MONTHLY,
    ]);

    $poster = app(ContractPoster::class);

    // April, May and June are due on 15 June.
    expect($poster->postDue())->toBe(3)
        ->and($poster->postDue())->toBe(0);

    $expenses = Expense::withoutGlobalScopes()->where('document_id', $contract->id)->orderBy('contract_period_start')->get();

    expect($expenses->pluck('contract_period_start')->map(fn ($date) => substr((string) $date, 0, 10))->all())
        ->toBe(['2026-04-15', '2026-05-15', '2026-06-15'])
        ->and($expenses->every(fn (Expense $expense): bool => $expense->state === ExpenseState::DRAFT && $expense->vehicle_id === $vehicle->id))->toBeTrue()
        ->and($contract->refresh()->next_post_at->toDateString())->toBe('2026-07-15');

    // A second run that reached the same period (overlap, retry) is told it
    // is already there by the unique key, and adds nothing.
    Document::withoutGlobalScopes()->whereKey($contract->id)->update(['next_post_at' => '2026-06-15']);

    expect($poster->postDue())->toBe(0)
        ->and(Expense::withoutGlobalScopes()->where('document_id', $contract->id)->count())->toBe(3)
        ->and($contract->refresh()->next_post_at->toDateString())->toBe('2026-07-15');
});

it('does not move next_post_at when the expense insert fails', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = costVehicle($company);

    $contract = Document::create([
        'vehicle_id'       => $vehicle->id,
        'type'             => DocumentType::CONTRACT,
        'issued_at'        => '2026-06-01',
        'recurring_amount' => 2500,
        'period'           => ContractPeriod::MONTHLY,
    ]);

    // No category to book it under: the period is refused, not consumed.
    ExpenseCategory::withoutGlobalScopes()->where('code', 'OTHER')->update(['is_active' => false]);

    expect(app(ContractPoster::class)->postDue())->toBe(0)
        ->and($contract->refresh()->next_post_at->toDateString())->toBe('2026-06-01')
        ->and(Expense::withoutGlobalScopes()->count())->toBe(0);
});

it('posts nothing for a company that has logistics switched off', function () {
    $company = LogisticsHelper::company();
    app(FleetProvisioner::class)->enable($company);
    $vehicle = costVehicle($company);

    Document::create([
        'vehicle_id'       => $vehicle->id,
        'type'             => DocumentType::CONTRACT,
        'issued_at'        => '2026-06-01',
        'recurring_amount' => 2500,
        'period'           => ContractPeriod::MONTHLY,
    ]);

    expect(app(ContractPoster::class)->postDue())->toBe(0);
});

it('adds up approved costs per vehicle, leaves drafts out and works out cost per km', function () {
    $mine = LogisticsHelper::enable(LogisticsHelper::company());
    $theirs = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = costVehicle($mine);
    $foreign = Vehicle::factory()->create(['company_id' => $theirs->id]);

    $category = fn (string $code): int => ExpenseCategory::withoutGlobalScopes()->where('code', $code)->whereNull('company_id')->value('id');

    $expense = fn (array $attributes) => Expense::factory()->create(array_merge([
        'company_id' => $mine->id,
        'vehicle_id' => $vehicle->id,
        'date'       => '2026-06-10',
        'state'      => ExpenseState::APPROVED,
    ], $attributes));

    $expense(['category_id' => $category('FUEL'), 'amount' => 600]);
    $expense(['category_id' => $category('REPAIRS'), 'amount' => 900, 'state' => ExpenseState::BILLED]);
    $expense(['category_id' => $category('SUBCONTRACTOR'), 'amount' => 300]);
    $expense(['category_id' => $category('FUEL'), 'amount' => 5000, 'state' => ExpenseState::DRAFT]);
    Expense::factory()->create(['company_id' => $theirs->id, 'vehicle_id' => $foreign->id, 'category_id' => $category('FUEL'), 'amount' => 777, 'date' => '2026-06-10', 'state' => ExpenseState::APPROVED]);

    FilamentHelper::actingAsCompanyUser($mine, ['page_logistics_vehicle_costs', 'view_financials_logistics_shipment']);

    $rows = VehicleCosts::compute(CarbonImmutable::parse('2026-06-01'), CarbonImmutable::parse('2026-06-15'));

    expect($rows[$vehicle->id])->toMatchArray([
        'fuel'           => 600.0,
        'services'       => 900.0,
        'subcontracting' => 300.0,
        'contracts'      => 0.0,
        'total'          => 1800.0,
    ])
        ->and($rows)->not->toHaveKey($foreign->id);

    Livewire::test(VehicleCosts::class)
        ->call('showReport')
        ->assertOk()
        ->assertCanSeeTableRecords([$vehicle])
        ->assertCanNotSeeTableRecords([$foreign]);
});

it('shows litres per 100 km from the fill-ups, and not measured with a single reading', function () {
    $mine = LogisticsHelper::enable(LogisticsHelper::company());
    $vehicle = costVehicle($mine);
    $once = Vehicle::factory()->create(['company_id' => $mine->id]);

    foreach ([[$vehicle, '2026-06-02 08:00', 60, 20000], [$vehicle, '2026-06-09 08:00', 45, 20300], [$once, '2026-06-03 08:00', 30, 500]] as [$car, $at, $litres, $odometer]) {
        FuelEntry::factory()->create(['vehicle_id' => $car->id, 'filled_at' => $at, 'litres' => $litres, 'odometer' => $odometer]);
    }

    FilamentHelper::actingAsCompanyUser($mine, ['page_logistics_vehicle_costs', 'view_financials_logistics_shipment']);

    $rows = VehicleCosts::compute(CarbonImmutable::parse('2026-06-01'), CarbonImmutable::parse('2026-06-15'));

    // 45 litres over 300 km; the same rule as Fleet's Fuel log.
    expect($rows[$vehicle->id]['consumption'])->toBe(15.0)
        ->and($rows[$once->id]['consumption'])->toBeNull()
        ->and(VehicleCosts::format('consumption', null))->toBe(__('logistics::vehicle-costs.report.not-measured'));
});

it('keeps the vehicle cost report behind view_financials, not the page permission alone', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    CompanyHelper::actingAsCompanyUser($company, ['page_logistics_vehicle_costs']);
    expect(VehicleCosts::canAccess())->toBeFalse();

    CompanyHelper::actingAsCompanyUser($company, ['page_logistics_vehicle_costs', 'view_financials_logistics_shipment']);
    expect(VehicleCosts::canAccess())->toBeTrue();
});

it('generates the vehicle cost report page permission', function () {
    FilamentHelper::bootAdminPanel();

    $generated = collect(FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all();

    expect($generated)->toContain('page_logistics_vehicle_costs');
});
