<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Enums\ContractPeriod;
use Systems365\Fleet\Enums\DocumentType;
use Systems365\Fleet\Filament\Widgets\ExpiringDocumentsWidget;
use Systems365\Fleet\Models\Document;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleAssignment;
use Systems365\Fleet\Services\AssignmentLog;
use Systems365\Fleet\Services\DocumentChecker;

require_once __DIR__.'/../Helpers/FleetHelper.php';

/**
 * WP-14 (docs/planned/07-logistics-plan.md, "WP-14 detail"): vehicle and
 * driver papers, contracts (O1) and the driver history (O4), on Fleet's own,
 * without Logistics. The dispatch side is pinned in logistics
 * Documents/DocumentCheckTest.
 */
beforeEach(function () {
    FleetHelper::install();

    URL::resolveMissingNamedRoutesUsing(fn (): string => '#');

    $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00'));
});

/**
 * Asserts the closure fails validation with exactly this message.
 */
function expectDocumentRefusal(Closure $call, string $message): void
{
    try {
        $call();
    } catch (ValidationException $exception) {
        expect(collect($exception->errors())->flatten()->all())->toContain($message);

        return;
    }

    test()->fail('Expected a refusal with: '.$message);
}

it('keeps the driver\'s licence date in step with the licence document', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_document', 'update_fleet_document']);

    $driver = Driver::factory()->create(['company_id' => $company->id, 'license_expires_at' => '2026-01-01']);

    $licence = Document::factory()->forDriver($driver)->create(['expires_at' => '2028-03-31']);

    expect($driver->refresh()->license_expires_at->toDateString())->toBe('2028-03-31')
        ->and($driver->isLicenseExpired())->toBeFalse();

    $licence->update(['expires_at' => '2026-06-01']);

    expect($driver->refresh()->license_expires_at->toDateString())->toBe('2026-06-01')
        ->and($driver->isLicenseExpired())->toBeTrue();
});

it('refuses a driver document typed as vehicle insurance', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_document']);

    $driver = Driver::factory()->create(['company_id' => $company->id]);

    expectDocumentRefusal(
        fn () => Document::create(['driver_id' => $driver->id, 'type' => DocumentType::INSURANCE]),
        'This type of document does not belong to that vehicle or driver.',
    );
});

it('refuses a document for both a vehicle and a driver', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_document']);

    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $driver = Driver::factory()->create(['company_id' => $company->id]);

    expectDocumentRefusal(
        fn () => Document::create(['vehicle_id' => $vehicle->id, 'driver_id' => $driver->id, 'type' => DocumentType::INSURANCE]),
        'Choose one vehicle or one driver for this document.',
    );
});

it('files the document under the vehicle\'s company, not the session\'s', function () {
    $active = FleetHelper::enable(FleetHelper::company());
    $other = FleetHelper::enable(FleetHelper::company());

    // Member of both, working in the first.
    CompanyHelper::actingAsCompanyUser([$active, $other], ['create_fleet_document'], activeIds: [$active->id]);

    $vehicle = Vehicle::factory()->create(['company_id' => $other->id]);

    $document = Document::create(['vehicle_id' => $vehicle->id, 'type' => DocumentType::INSURANCE, 'expires_at' => '2027-01-01']);

    expect($document->company_id)->toBe($other->id);
});

it('hides another company\'s documents', function () {
    $mine = FleetHelper::enable(FleetHelper::company());
    $theirs = FleetHelper::enable(FleetHelper::company());

    $own = Document::factory()->create(['vehicle_id' => Vehicle::factory()->create(['company_id' => $mine->id])->id]);
    $foreign = Document::factory()->create(['vehicle_id' => Vehicle::factory()->create(['company_id' => $theirs->id])->id]);

    CompanyHelper::actingAsCompanyUser($mine, ['view_any_fleet_document']);

    expect(Document::query()->pluck('id')->all())->toContain($own->id)->not->toContain($foreign->id)
        ->and(app(DocumentChecker::class)->summary()['expired'])->toBe(0);
});

it('does not treat a missing document as an expired one', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'is_active' => true]);

    CompanyHelper::actingAsCompanyUser($company, ['view_any_fleet_document']);

    expect(app(DocumentChecker::class)->issues($vehicle, null))->toBe([])
        ->and(app(DocumentChecker::class)->summary($company->id))->toMatchArray(['expired' => 0, 'missing' => 1]);
});

it('does not warn about a document with no expiry date, and counts only the newest paper of a type', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id, 'registration_no' => 'GE-55-26']);

    Document::factory()->create(['vehicle_id' => $vehicle->id, 'type' => DocumentType::PERMIT, 'expires_at' => null]);
    Document::factory()->create(['vehicle_id' => $vehicle->id, 'type' => DocumentType::INSURANCE, 'expires_at' => '2026-05-01']);
    Document::factory()->create(['vehicle_id' => $vehicle->id, 'type' => DocumentType::ROADWORTHINESS, 'expires_at' => '2026-06-30']);

    $issues = app(DocumentChecker::class)->issues($vehicle, null);

    expect(collect($issues)->pluck('message')->all())->toBe([
        'Vehicle GE-55-26: Insurance expired on May 1, 2026.',
        'Vehicle GE-55-26: Roadworthiness expires on Jun 30, 2026.',
    ]);

    // Renewed: the newer insurance replaces the expired one.
    Document::factory()->create(['vehicle_id' => $vehicle->id, 'type' => DocumentType::INSURANCE, 'expires_at' => '2027-05-01']);

    expect(app(DocumentChecker::class)->expired($vehicle, null))->toBe([]);
});

it('hides the expiring-documents widget when fleet is off', function () {
    $company = FleetHelper::company();
    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_document']);

    expect(ExpiringDocumentsWidget::canView())->toBeFalse();

    FleetHelper::enable($company);

    expect(ExpiringDocumentsWidget::canView())->toBeTrue();
});

it('hides the recurring amount without view_financials, and refuses it on save', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_document', 'update_fleet_document']);

    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);

    expectDocumentRefusal(
        fn () => Document::create([
            'vehicle_id'       => $vehicle->id,
            'type'             => DocumentType::CONTRACT,
            'recurring_amount' => 1500,
            'period'           => ContractPeriod::MONTHLY,
        ]),
        'You may not set or change contract amounts.',
    );
});

it('starts a contract on its first period in the company currency', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['create_fleet_document', Document::FINANCIALS_PERMISSION]);

    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);

    $contract = Document::create([
        'vehicle_id'       => $vehicle->id,
        'type'             => DocumentType::CONTRACT,
        'issued_at'        => '2026-06-01',
        'recurring_amount' => 1500,
        'period'           => ContractPeriod::MONTHLY,
    ]);

    expect($contract->next_post_at->toDateString())->toBe('2026-06-01')
        ->and($contract->currency_id)->toBe($company->currency_id);

    expectDocumentRefusal(
        fn () => $contract->update(['recurring_amount' => 0]),
        'The amount per period must be more than zero.',
    );
});

it('refuses a second open driver on the same vehicle', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle', 'update_fleet_vehicle']);

    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $first = Driver::factory()->create(['company_id' => $company->id, 'name' => 'Kofi Mensah']);
    $second = Driver::factory()->create(['company_id' => $company->id]);

    $log = app(AssignmentLog::class);
    $log->assign($vehicle, $first);

    expectDocumentRefusal(fn () => $log->assign($vehicle, $second), 'Kofi Mensah is still driving this vehicle. End that first.');
});

it('a planned driver does not become the open assignment', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle', 'update_fleet_vehicle']);

    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $driver = Driver::factory()->create(['company_id' => $company->id]);

    $log = app(AssignmentLog::class);
    $planned = $log->plan($vehicle, $driver, now()->addWeek());

    expect($planned->is_planned)->toBeTrue()
        ->and($log->openFor($vehicle))->toBeNull();

    $started = $log->start($planned);

    expect($log->openFor($vehicle)?->id)->toBe($started->id)
        ->and(VehicleAssignment::query()->count())->toBe(1);
});

it('refuses a driver of another company on the vehicle', function () {
    $company = FleetHelper::enable(FleetHelper::company());
    $other = FleetHelper::enable(FleetHelper::company());
    $vehicle = Vehicle::factory()->create(['company_id' => $company->id]);
    $foreign = Driver::factory()->create(['company_id' => $other->id]);

    FilamentHelper::actingAsCompanyUser($company, ['view_any_fleet_vehicle', 'update_fleet_vehicle']);

    expect(fn () => app(AssignmentLog::class)->assign($vehicle, $foreign))->toThrow(Exception::class);

    expect(VehicleAssignment::withoutGlobalScopes()->count())->toBe(0);
});
