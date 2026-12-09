<?php

use Systems365\Logistics\Enums\ShipmentEventType;
// The Support type, not the Logistics one: `InheritsParentCompany` moved to
// Support on 2026-09-29 and raises the shared exception, while `Expense` still
// raises the Logistics subclass from its own check. Asserting the parent class
// covers both, and would keep covering them if either side moved again.
use Systems365\Logistics\Models\Expense;
use Systems365\Logistics\Models\ShipmentEvent;
use Systems365\Logistics\Models\ShipmentLine;
use Systems365\Logistics\Models\Stop;
use Systems365\Logistics\Models\Trip;
use Systems365\Support\Exceptions\CompanyMismatchException;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

beforeEach(function () {
    LogisticsHelper::install();
});

it('numbers shipments and trips per company, each starting at one', function () {
    $a = LogisticsHelper::enable(LogisticsHelper::company());
    $b = LogisticsHelper::enable(LogisticsHelper::company());
    $year = now()->format('y');

    $a1 = LogisticsHelper::shipment($a);
    $a2 = LogisticsHelper::shipment($a);
    $b1 = LogisticsHelper::shipment($b);

    // Hyphenated since 2026-10-21: a document number travels into filenames,
    // URLs and barcodes, and a slash is invalid in all three. Since 2026-12-07
    // (owner: "INV-260411 where the 26 is the year") the year has two digits
    // and the counter follows it directly: SHP-260001, no longer SHP-2026-00001.
    expect($a1->name)->toBe("SHP-{$year}0001")
        ->and($a2->name)->toBe("SHP-{$year}0002")
        ->and($b1->name)->toBe("SHP-{$year}0001")
        ->and(Trip::factory()->create(['company_id' => $a->id])->name)->toBe("TRP-{$year}0001");
});

it('gives child records the company of their shipment, not the session company', function () {
    $a = LogisticsHelper::enable(LogisticsHelper::company());
    $b = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = LogisticsHelper::shipment($b);

    // The session is in company A while a company-B shipment is being filled in.
    CompanyHelper::actingAsCompanyUser([$a, $b], [], [$a->id, $b->id]);

    $line = ShipmentLine::create(['shipment_id' => $shipment->id, 'description' => 'Pallets']);
    $stop = Stop::factory()->create(['shipment_id' => $shipment->id]);

    expect($line->company_id)->toBe($b->id)
        ->and($stop->company_id)->toBe($b->id);
});

it('refuses a child record whose company differs from its shipment', function () {
    $a = LogisticsHelper::enable(LogisticsHelper::company());
    $b = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = LogisticsHelper::shipment($b);

    expect(fn () => ShipmentLine::create([
        'shipment_id' => $shipment->id,
        'description' => 'Pallets',
        'company_id'  => $a->id,
    ]))->toThrow(CompanyMismatchException::class);
});

it('refuses an expense linked to another company’s shipment', function () {
    $a = LogisticsHelper::enable(LogisticsHelper::company());
    $b = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = LogisticsHelper::shipment($b);

    expect(fn () => Expense::factory()->create([
        'company_id'  => $a->id,
        'shipment_id' => $shipment->id,
    ]))->toThrow(CompanyMismatchException::class);
});

it('keeps shipment events append-only', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = LogisticsHelper::shipment($company);

    $event = ShipmentEvent::create([
        'shipment_id' => $shipment->id,
        'type'        => ShipmentEventType::CREATED,
    ]);

    expect($event->company_id)->toBe($company->id)
        ->and($event->occurred_at)->not->toBeNull()
        ->and(fn () => $event->update(['notes' => 'changed']))->toThrow(LogicException::class);
});
