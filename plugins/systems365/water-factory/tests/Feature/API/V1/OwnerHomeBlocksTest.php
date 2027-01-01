<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Systems365\Inventory\Enums\LotQualityState;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Support\Models\Company;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Models\GateSale;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\ClosingReports;
use Systems365\WaterFactory\Services\FlowSetup;
use Systems365\WaterFactory\Services\GateCollections;
use Systems365\WaterFactory\Services\GateLoading;
use Systems365\WaterFactory\Services\GateSales;

require_once __DIR__.'/../../../Helpers/GateHelper.php';

/**
 * The owner's Home in the mobile app (2026-12-30): the factory and gate
 * blocks on `GET dashboard/today`, from the closing report's own rule, only
 * for someone who may open the matching web page, and only that company's.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    TestBootstrapHelper::ensurePluginInstalled('invoices');
    WaterFactoryHelper::install();
    PluginAccess::flush();
});

const HOME_PAGES = ['page_invoice_invoices', 'page_water_factory_factory_reports', 'page_water_factory_closing_report'];

/** @return array<string, mixed> */
function homeFactory(): array
{
    $ready = gateFactory(2000);

    FilamentHelper::actingAsCompanyUser($ready['company'], ['page_water_factory_manage_settings']);
    app(FlowSetup::class)->apply($ready['company'], ['security_collections' => true, 'truck_deliveries' => false]);
    FilamentHelper::actingAsCompanyUser($ready['company'], [
        GateSales::PERMISSION_SELL, GateSales::PERMISSION_LOAD, 'create_invoice_payment', GateCollections::PERMISSION_RECORD,
    ]);

    // Yesterday: 300 bags made, a 40-bag sale loaded.
    homeShift($ready, 300, 'y-1', now()->subDay()->toDateString());
    $old = gateSale($ready, 40, key: 'y-sale');
    app(GateLoading::class)->load($old, 40, 'y-load');
    GateSale::withoutGlobalScopes()->whereKey($old->id)->update(['created_at' => now()->subDay()]);
    GateLoad::withoutGlobalScopes()->where('gate_sale_id', $old->id)->update(['business_date' => now()->subDay()->toDateString()]);

    // Today: 500 bags made, a 100-bag sale (2.50 a bag) with 60 loaded, money held.
    homeShift($ready, 500, 't-1', now()->toDateString());
    $sale = gateSale($ready, 100, key: 't-sale');
    app(GateLoading::class)->load($sale, 60, 't-load');
    app(GateCollections::class)->record($ready['company'], ['amount' => 75, 'method' => 'cash'], 'h-1');

    DB::table('inventories_lots')->where('id', $ready['oldLot']->id)->update(['quality_state' => LotQualityState::HELD->value]);

    return $ready;
}

function homeShift(array $ready, float $good, string $key, string $on): Shift
{
    return Shift::query()->forceCreate([
        'company_id' => $ready['company']->id, 'shift_key' => $key, 'produced_on' => $on,
        'shift_name' => 'Day '.$key, 'product_id' => $ready['sachet']->id, 'good_bags' => $good, 'state' => 'submitted',
    ]);
}

function homeToday(array $ready, array $permissions, ?Company $company = null): TestResponse
{
    $user = CompanyHelper::actingAsCompanyUser($ready['company'], $permissions);

    return test()->withToken(SecurityHelper::appToken($user, ['read']))
        ->withHeaders(['X-Company-Id' => (string) ($company ?? $ready['company'])->id])
        ->getJson(route('admin.api.v1.dashboard.today'));
}

it('shows the factory and the gate beside yesterday, with the closing report\'s figures', function (): void {
    $ready = homeFactory();

    $data = homeToday($ready, HOME_PAGES)->assertOk()->json('data');
    $report = app(ClosingReports::class)->day($ready['company'], now());

    expect($data['factory'])->toBe([
        'produced'     => ['today' => '500', 'yesterday' => '300'],
        'uom'          => 'bags',
        'stock'        => (string) (int) round($report['figures']['expected']),
        'held_batches' => 1,
    ])->and($data['gate'])->toBe([
        'sales'           => ['today' => '250.00', 'yesterday' => '100.00'],
        'loads'           => ['today' => '60', 'yesterday' => '40'],
        'waiting_invoice' => 0,
        'money_held'      => '75.00',
    ]);
});

it('leaves the blocks out without the page permission or with the factory switched off', function (): void {
    $ready = homeFactory();

    $data = homeToday($ready, ['page_invoice_invoices'])->assertOk()->json('data');

    expect($data)->not->toHaveKey('factory')->and($data)->not->toHaveKey('gate');

    WaterFactoryHelper::disable($ready['company']);

    $data = homeToday($ready, HOME_PAGES)->assertOk()->json('data');

    expect($data)->not->toHaveKey('factory')->and($data)->not->toHaveKey('gate');
});

it('leaves the gate out when the company does not sell at the gate', function (): void {
    $ready = homeFactory();

    FilamentHelper::actingAsCompanyUser($ready['company'], ['page_water_factory_manage_settings']);
    app(FlowSetup::class)->apply($ready['company'], ['gate_sales' => false, 'security_collections' => false, 'truck_deliveries' => true]);

    $data = homeToday($ready, HOME_PAGES)->assertOk()->json('data');

    expect($data)->toHaveKey('factory')->and($data)->not->toHaveKey('gate');
});

it('never counts another company\'s production, sales or money', function (): void {
    $ready = homeFactory();
    $other = CompanyHelper::asNobody(fn () => Company::factory()->create());

    Shift::withoutGlobalScopes()->where('company_id', $ready['company']->id)->update(['company_id' => $other->id]);
    GateSale::withoutGlobalScopes()->where('company_id', $ready['company']->id)->update(['company_id' => $other->id]);
    GateLoad::withoutGlobalScopes()->where('company_id', $ready['company']->id)->update(['company_id' => $other->id]);
    DB::table('water_factory_gate_collections')->where('company_id', $ready['company']->id)->update(['company_id' => $other->id]);
    DB::table('inventories_lots')->where('id', $ready['oldLot']->id)->update(['company_id' => $other->id]);

    $data = homeToday($ready, HOME_PAGES)->assertOk()->json('data');

    expect($data['factory']['produced'])->toBe(['today' => '0', 'yesterday' => '0'])
        ->and($data['factory']['held_batches'])->toBe(0)
        ->and($data['gate']['sales'])->toBe(['today' => '0.00', 'yesterday' => '0.00'])
        ->and($data['gate']['loads'])->toBe(['today' => '0', 'yesterday' => '0'])
        ->and($data['gate']['money_held'])->toBe('0.00');

    homeToday($ready, HOME_PAGES, $other)->assertForbidden();
});
