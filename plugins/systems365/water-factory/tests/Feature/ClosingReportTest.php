<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Pages\ClosingReport;
use Systems365\WaterFactory\Models\Bagger;
use Systems365\WaterFactory\Models\BaggerLine;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\ClosingReports;
use Systems365\WaterFactory\Services\FactoryDays;
use Systems365\WaterFactory\Services\FlowSetup;
use Systems365\WaterFactory\Services\GateLoading;
use Systems365\WaterFactory\Services\GateSales;

require_once __DIR__.'/../Helpers/GateHelper.php';

/**
 * Plan 13 GF-10: the daily closing report and bagger output and pay. The
 * figures equal the records; per-bag pay = bags x rate; fixed pay shows
 * output only.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    WaterFactoryHelper::install();
});

/** @return array<string, mixed> */
function reportFactory(): array
{
    $ready = gateFactory(2000);

    FilamentHelper::actingAsCompanyUser($ready['company'], ['page_water_factory_manage_settings']);
    app(FlowSetup::class)->apply($ready['company'], ['day_close' => true, 'truck_deliveries' => false]);
    FilamentHelper::actingAsCompanyUser($ready['company'], [
        GateSales::PERMISSION_SELL, GateSales::PERMISSION_LOAD, 'create_invoice_payment', FactoryDays::PERMISSION_CLOSE,
        'page_water_factory_closing_report',
    ]);

    return $ready;
}

function reportShift(array $ready, float $good, string $state = 'submitted', string $key = 'r-1', ?string $on = null): Shift
{
    return Shift::query()->forceCreate([
        'company_id' => $ready['company']->id, 'shift_key' => $key, 'produced_on' => $on ?? now()->toDateString(),
        'shift_name' => 'Day', 'product_id' => $ready['sachet']->id, 'good_bags' => $good, 'state' => $state,
    ]);
}

function baggerLine(Shift $shift, Bagger $bagger, int $finished): void
{
    BaggerLine::query()->forceCreate([
        'company_id' => $shift->company_id, 'shift_id' => $shift->id, 'bagger_id' => $bagger->id,
        'assigned' => $finished, 'finished' => $finished,
    ]);
}

it('reports the day with the same figures the close uses, and the stored figures once closed', function (): void {
    $ready = reportFactory();
    reportShift($ready, 500);
    $sale = gateSale($ready, 200);
    app(GateLoading::class)->load($sale, 200, 'r-load');

    $open = app(ClosingReports::class)->day($ready['company'], now());

    expect($open['closed'])->toBeFalse()
        ->and($open['figures'])->toEqual(app(FactoryDays::class)->figures($ready['company'], now()))
        ->and($open['sales_bags'])->toBe(200)
        ->and($open['sales_paid'])->toBe(500.0)
        ->and($open['loads_bags'])->toBe(200);

    app(FactoryDays::class)->close($ready['company'], now(), 290);
    $closed = app(ClosingReports::class)->day($ready['company'], now());

    expect($closed['closed'])->toBeTrue()
        ->and($closed['floor_count'])->toBe(290.0)
        ->and($closed['variance'])->toBe(-10.0)
        ->and($closed['differences'])->toHaveCount(1);
});

it('pays per-bag baggers bags x rate, shows fixed baggers output only, and leaves out drafts', function (): void {
    $ready = reportFactory();
    $company = $ready['company']->id;
    $perBag = Bagger::query()->forceCreate(['company_id' => $company, 'name' => 'Ama', 'pay_basis' => 'per_bag', 'rate_per_bag' => 0.05]);
    $fixed = Bagger::query()->forceCreate(['company_id' => $company, 'name' => 'Kwame', 'pay_basis' => 'fixed']);

    baggerLine(reportShift($ready, 0, 'submitted', 's-1'), $perBag, 200);
    baggerLine(reportShift($ready, 0, 'submitted', 's-2'), $perBag, 100);
    baggerLine(reportShift($ready, 0, 'submitted', 's-3'), $fixed, 150);
    baggerLine(reportShift($ready, 0, 'draft', 's-4'), $perBag, 999);
    baggerLine(reportShift($ready, 0, 'submitted', 's-5', now()->subMonths(2)->toDateString()), $perBag, 999);

    $perBag->delete();

    $rows = collect(app(ClosingReports::class)->baggers($ready['company'], now()->startOfMonth(), now()))->keyBy('bagger');

    expect($rows['Ama']['finished'])->toBe(300)
        ->and($rows['Ama']['shifts'])->toBe(2)
        ->and($rows['Ama']['pay'])->toBe(15.0)
        ->and($rows['Kwame']['finished'])->toBe(150)
        ->and($rows['Kwame']['pay'])->toBeNull();
});

it('keeps another company\'s baggers out', function (): void {
    $ready = reportFactory();
    $other = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $stranger = Bagger::query()->forceCreate(['company_id' => $other->id, 'name' => 'Other', 'pay_basis' => 'fixed']);
    // The other company's own shift and line: the model refuses a mixed one.
    $shift = Shift::query()->forceCreate([
        'company_id' => $other->id, 'shift_key' => 'x-1', 'produced_on' => now()->toDateString(),
        'shift_name' => 'Day', 'product_id' => $ready['sachet']->id, 'good_bags' => 0, 'state' => 'submitted',
    ]);
    baggerLine($shift, $stranger, 10);

    expect(app(ClosingReports::class)->baggers($ready['company'], now()->startOfMonth(), now()))->toBe([]);
});

it('opens only with its page permission, which Shield generates, and renders both PDFs', function (): void {
    $ready = reportFactory();

    expect(ClosingReport::canAccess())->toBeTrue();

    FilamentHelper::actingAsCompanyUser($ready['company'], []);
    expect(ClosingReport::canAccess())->toBeFalse();

    FilamentHelper::bootAdminPanel();
    $generated = collect(FilamentShield::getPages())->flatMap(fn (array $page): array => array_keys($page['permissions']))->all();
    expect($generated)->toContain('page_water_factory_closing_report');

    $day = view('water-factory::pdfs.day', ['report' => app(ClosingReports::class)->day($ready['company'], now()), 'company' => $ready['company']])->render();
    $pay = view('water-factory::pdfs.baggers', ['rows' => [], 'from' => '2026-12-01', 'to' => '2026-12-21', 'currency' => 'GH₵', 'company' => $ready['company']])->render();

    expect($day)->toContain(e($ready['company']->name))
        ->and($pay)->toContain(e($ready['company']->name));
});
