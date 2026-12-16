<?php

use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Systems365\Fleet\Enums\DocumentType;
use Systems365\Fleet\Models\Document;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleAssignment;
use Systems365\Fleet\Services\AssignmentLog;
use Systems365\Logistics\Enums\DocumentCheck;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Exceptions\TripNotDispatchable;
use Systems365\Logistics\Filament\Clusters\Configurations\Pages\ManageCompanySettings;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\DispatchService;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

/**
 * WP-14 (docs/planned/07-logistics-plan.md, "WP-14 detail", D17): expired
 * vehicle and driver papers warn by default and block only when the
 * company chooses; a trip's driver is the vehicle's open assignment (O4).
 */
beforeEach(function () {
    LogisticsHelper::install();

    $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00'));
});

function documentTrip($company, ?string $insuranceExpires = '2026-06-01'): Trip
{
    $vehicle = Vehicle::factory()->create([
        'company_id'      => $company->id,
        'registration_no' => 'GR-4455-26',
        'is_active'       => true,
    ]);

    if ($insuranceExpires !== 'none') {
        Document::factory()->create([
            'vehicle_id' => $vehicle->id,
            'type'       => DocumentType::INSURANCE,
            'expires_at' => $insuranceExpires,
        ]);
    }

    $driver = Driver::factory()->create([
        'company_id'         => $company->id,
        'name'               => 'Yaw Boateng',
        'is_active'          => true,
        'license_expires_at' => now()->addYear(),
    ]);

    return Trip::create([
        'company_id' => $company->id,
        'state'      => TripState::ASSIGNED,
        'vehicle_id' => $vehicle->id,
        'driver_id'  => $driver->id,
    ]);
}

it('warns and still dispatches a trip whose vehicle insurance is expired', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $trip = documentTrip($company);

    CompanyHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip']);

    $service = app(DispatchService::class);

    expect(CompanySetting::forCompany($company->id)->document_check)->toBe(DocumentCheck::WARN)
        ->and($service->warnings($trip))->toBe(['Vehicle GR-4455-26: Insurance expired on Jun 1, 2026.']);

    $service->dispatch($trip);

    expect($trip->refresh()->state)->toBe(TripState::DISPATCHED);
});

it('blocks dispatch when the company\'s document check is block and the insurance is expired', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $trip = documentTrip($company);

    CompanySetting::forCompany($company->id)->forceFill(['document_check' => DocumentCheck::BLOCK])->save();

    CompanyHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip']);

    $service = app(DispatchService::class);

    // Blocking replaces the warning: warning as well would say "you may".
    expect($service->documentWarnings($trip))->toBe([]);

    expect(fn () => $service->dispatch($trip))->toThrow(
        TripNotDispatchable::class,
        'This trip cannot leave: Vehicle GR-4455-26: Insurance expired on Jun 1, 2026. Renew it, or ask an administrator to switch document checks to warn.',
    );

    expect($trip->refresh()->state)->toBe(TripState::ASSIGNED);
});

it('still warns about a paper expiring soon when the company blocks', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $trip = documentTrip($company, insuranceExpires: '2026-06-30');

    CompanySetting::forCompany($company->id)->forceFill(['document_check' => DocumentCheck::BLOCK])->save();

    CompanyHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip']);

    $service = app(DispatchService::class);

    expect($service->warnings($trip))->toBe(['Vehicle GR-4455-26: Insurance expires on Jun 30, 2026.']);

    $service->dispatch($trip);

    expect($trip->refresh()->state)->toBe(TripState::DISPATCHED);
});

it('does not block dispatch for a document with no expiry date', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $trip = documentTrip($company, insuranceExpires: null);

    CompanySetting::forCompany($company->id)->forceFill(['document_check' => DocumentCheck::BLOCK])->save();
    CompanyHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip']);

    app(DispatchService::class)->dispatch($trip);

    expect($trip->refresh()->state)->toBe(TripState::DISPATCHED);
});

it('does not treat a missing document as an expired one', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $trip = documentTrip($company, insuranceExpires: 'none');

    CompanySetting::forCompany($company->id)->forceFill(['document_check' => DocumentCheck::BLOCK])->save();
    CompanyHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip']);

    $service = app(DispatchService::class);

    expect($service->warnings($trip))->toBe([]);

    $service->dispatch($trip);

    expect($trip->refresh()->state)->toBe(TripState::DISPATCHED);
});

it('reads the document check of the trip\'s company, not the session\'s', function () {
    $mine = LogisticsHelper::enable(LogisticsHelper::company());
    $theirs = LogisticsHelper::enable(LogisticsHelper::company());
    $trip = documentTrip($theirs);

    CompanySetting::forCompany($theirs->id)->forceFill(['document_check' => DocumentCheck::BLOCK])->save();

    CompanyHelper::actingAsCompanyUser([$mine, $theirs], ['dispatch_logistics_trip'], activeIds: [$mine->id, $theirs->id]);

    expect(fn () => app(DispatchService::class)->dispatch($trip))->toThrow(TripNotDispatchable::class);
});

it('records the trip\'s driver as the vehicle\'s open assignment when the trip starts', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $trip = documentTrip($company, insuranceExpires: '2027-01-01');

    CompanyHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip', 'complete_logistics_trip']);

    $service = app(DispatchService::class);
    $service->dispatch($trip);
    $service->start($trip->refresh());

    $open = app(AssignmentLog::class)->openFor($trip->vehicle);

    expect($open?->driver_id)->toBe($trip->driver_id)
        ->and($open?->trip_id)->toBe($trip->id)
        ->and($open?->company_id)->toBe($company->id);
});

it('closes that assignment when the trip completes', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $trip = documentTrip($company, insuranceExpires: '2027-01-01');

    CompanyHelper::actingAsCompanyUser($company, ['dispatch_logistics_trip', 'complete_logistics_trip']);

    $service = app(DispatchService::class);
    $service->dispatch($trip);
    $service->start($trip->refresh());

    $this->travel(3)->hours();

    $service->complete($trip->refresh());

    $row = VehicleAssignment::withoutGlobalScopes()->where('trip_id', $trip->id)->sole();

    expect($row->ended_at)->not->toBeNull()
        ->and(app(AssignmentLog::class)->openFor($trip->vehicle))->toBeNull();
});

it('saves the document check per company', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $other = LogisticsHelper::enable(LogisticsHelper::company());

    FilamentHelper::actingAsCompanyUser($company, ['page_logistics_manage_company_settings']);

    Livewire::test(ManageCompanySettings::class)
        ->assertFormSet(['document_check' => DocumentCheck::WARN])
        ->fillForm(['document_check' => DocumentCheck::BLOCK->value])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(CompanySetting::forCompany($company->id)->document_check)->toBe(DocumentCheck::BLOCK)
        ->and(CompanySetting::forCompany($other->id)->document_check)->toBe(DocumentCheck::WARN);
});
