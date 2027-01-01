<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Systems365\Account\Models\CompanySetting;
use Systems365\Account\Services\QuickPayment;
use Systems365\WaterFactory\Models\Difference;
use Systems365\WaterFactory\Models\GateDriver;
use Systems365\WaterFactory\Services\DifferenceDecisions;
use Systems365\WaterFactory\Services\FactoryDays;
use Systems365\WaterFactory\Services\FlowSetup;
use Systems365\WaterFactory\Services\GateCollections;
use Systems365\WaterFactory\Services\GateSales;

require_once __DIR__.'/../../../Helpers/GateHelper.php';

/**
 * Plan 13 GF-11: the phone API for the gate, security's money, the day and
 * differences, with the §8a names agreed with the app agent. Each endpoint
 * goes through the web's service; a replayed Idempotency-Key answers 200 with
 * the same row; another company's id is not found.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    WaterFactoryHelper::install();
});

const PHONE_ALL = [
    GateSales::PERMISSION_SELL, GateSales::PERMISSION_LOAD, 'create_invoice_payment',
    GateCollections::PERMISSION_RECORD, GateCollections::PERMISSION_HANDOVER, 'view_any_water_factory_gate::collection',
    FactoryDays::PERMISSION_CLOSE, 'view_any_water_factory_factory::day',
    DifferenceDecisions::PERMISSION, 'view_any_water_factory_difference',
];

/** @return array<string, mixed> */
function phoneFactory(array $permissions = PHONE_ALL): array
{
    $ready = gateFactory(1000);

    FilamentHelper::actingAsCompanyUser($ready['company'], ['page_water_factory_manage_settings']);
    app(FlowSetup::class)->apply($ready['company'], ['security_collections' => true, 'day_close' => true, 'truck_deliveries' => false]);

    CompanySetting::withoutGlobalScopes()
        ->firstOrNew(['company_id' => $ready['company']->id])
        ->forceFill(['write_off_account_id' => array_key_first(QuickPayment::expenseAccounts($ready['company']->id))])
        ->save();

    $ready['user'] = CompanyHelper::actingAsCompanyUser($ready['company'], $permissions);
    $ready['token'] = SecurityHelper::appToken($ready['user']);

    return $ready;
}

function phone(array $ready, string $method, string $route, array $body = [], array $parameters = [], ?string $key = null): TestResponse
{
    return test()->withToken($ready['token'])
        ->withHeaders(array_filter(['X-Company-Id' => (string) $ready['company']->id, 'Idempotency-Key' => $key]))
        ->json($method, route('admin.api.v1.water-factory.'.$route, $parameters), $body);
}

it('makes a gate sale once and answers a replay with the same sale', function (): void {
    $ready = phoneFactory();
    $body = ['product_id' => $ready['sachet']->id, 'quantity' => 100, 'payment' => 'cash', 'journal_id' => $ready['cash'], 'driver' => ['name' => 'Kofi'], 'registration' => 'GR 1'];

    $first = phone($ready, 'POST', 'gate.sales.store', $body, key: 'sale-a')->assertCreated();
    $again = phone($ready, 'POST', 'gate.sales.store', $body, key: 'sale-a')->assertOk();

    expect($again->json('data.id'))->toBe($first->json('data.id'))
        ->and($first->json('data.quantity'))->toBe('100')
        ->and($first->json('data.payment'))->toBe('paid')
        ->and($first->json('data.invoice.name'))->toBeString()->not->toBe('')
        ->and(phone($ready, 'GET', 'gate.sales.index', ['filter' => ['to_load' => 1]])->json('data.0.invoice.id'))->toBe($first->json('data.invoice.id'));

    phone($ready, 'POST', 'gate.sales.loads.store', ['quantity' => 40], ['sale' => $first->json('data.id')], 'load-a')->assertCreated();

    expect(phone($ready, 'GET', 'gate.sales.index', ['filter' => ['to_load' => 1]])->json('data.0.remaining'))->toBe('60');
});

it('refuses a write without an Idempotency-Key', function (): void {
    $ready = phoneFactory();

    phone($ready, 'POST', 'gate.sales.store', ['product_id' => $ready['sachet']->id, 'quantity' => 1, 'payment' => 'cash', 'journal_id' => $ready['cash']])
        ->assertStatus(422);
});

it('loads without an invoice, lists it as waiting, and invoices it from the phone', function (): void {
    $ready = phoneFactory();

    $load = phone($ready, 'POST', 'gate.loads.store', ['product_id' => $ready['sachet']->id, 'quantity' => 30, 'driver' => ['name' => 'Ama']], key: 'nl-a')->assertCreated();

    $waiting = phone($ready, 'GET', 'gate.loads.index', ['filter' => ['invoice' => 'waiting']])->assertOk();
    expect($waiting->json('data.0.id'))->toBe($load->json('data.id'))
        ->and($waiting->json('data.0.driver_name'))->toBe('Ama')
        ->and($waiting->json('data.0.product.id'))->toBe($ready['sachet']->id);

    phone($ready, 'POST', 'gate.loads.invoice', ['journal_id' => $ready['cash']], ['load' => $load->json('data.id')], 'inv-a')
        ->assertCreated()
        ->assertJsonPath('data.payment_state', 'paid');
});

it('records gate money, hands it over short, and lets the manager charge the holder once', function (): void {
    $ready = phoneFactory();

    $money = phone($ready, 'POST', 'gate.collections.store', ['amount' => 300, 'method' => 'cash'], key: 'c-a')->assertCreated();
    expect(phone($ready, 'GET', 'gate.collections.index', ['mine' => 1])->json('meta.total_held'))->toBe('300.00');

    phone($ready, 'POST', 'handovers.store', ['collection_ids' => [$money->json('data.id')], 'counted' => 280, 'journal_id' => $ready['cash']], key: 'h-a')
        ->assertCreated()
        ->assertJsonPath('data.difference', '20.00');

    $open = phone($ready, 'GET', 'differences.index')->assertOk();
    expect($open->json('data.0.kind'))->toBe('money_short')
        ->and($open->json('data.0.amount'))->toBe('20.00')
        ->and($open->json('data.0.person.id'))->toBe($ready['user']->id);

    $id = $open->json('data.0.id');
    phone($ready, 'POST', 'differences.decide', ['decision' => 'charge', 'reason' => 'Short'], ['difference' => $id], 'd-a')
        ->assertCreated()
        ->assertJsonPath('data.state', 'charged')
        ->assertJsonPath('data.charged_to.id', $ready['user']->id);

    phone($ready, 'POST', 'differences.decide', ['decision' => 'charge', 'reason' => 'Short'], ['difference' => $id], 'd-a')->assertOk();
    phone($ready, 'POST', 'differences.decide', ['decision' => 'write_off', 'reason' => 'Again'], ['difference' => $id], 'd-b')->assertStatus(422);
});

it('shows the day and closes it once', function (): void {
    $ready = phoneFactory();

    phone($ready, 'GET', 'days.today')->assertOk()->assertJsonPath('data.state', 'open')->assertJsonPath('data.uom', 'bags');

    $date = now()->toDateString();
    phone($ready, 'POST', 'days.close', ['floor_count' => 0], ['date' => $date], 'day-a')->assertCreated()->assertJsonPath('data.state', 'closed');
    phone($ready, 'POST', 'days.close', ['floor_count' => 5], ['date' => $date], 'day-b')->assertOk()->assertJsonPath('data.floor_count', '0');
});

it('answers another company\'s sale or difference as not found, and refuses without the right', function (): void {
    $ready = phoneFactory();
    $other = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $stranger = Difference::query()->forceCreate([
        'company_id' => $other->id, 'kind' => 'money_short', 'source_type' => 'x', 'source_id' => 1, 'amount' => 5,
    ]);

    phone($ready, 'POST', 'differences.decide', ['decision' => 'write_off', 'reason' => 'x'], ['difference' => $stranger->id], 'x-a')->assertNotFound();
    phone($ready, 'POST', 'gate.sales.loads.store', ['quantity' => 1], ['sale' => 999999], 'x-b')->assertNotFound();

    $limited = phoneFactory([GateCollections::PERMISSION_RECORD]);
    phone($limited, 'POST', 'gate.sales.store', ['product_id' => $limited['sachet']->id, 'quantity' => 1, 'payment' => 'cash', 'journal_id' => $limited['cash']], key: 'x-c')
        ->assertForbidden();
});

it('tells the app who may close the day and decide differences', function (): void {
    $ready = phoneFactory();

    $flags = test()->withToken($ready['token'])->getJson(route('admin.api.v1.me'))->assertOk()->json('capabilities.'.$ready['company']->id);

    expect($flags['day_close'])->toBeTrue()->and($flags['differences'])->toBeTrue();
});

it('tells the app each gate duty from the flow part and the right, so a loader sees only loading', function (): void {
    $loader = phoneFactory([GateSales::PERMISSION_LOAD]);
    $flags = test()->withToken($loader['token'])->getJson(route('admin.api.v1.me'))->assertOk()->json('capabilities.'.$loader['company']->id);

    expect($flags['gate_loading'])->toBeTrue()
        ->and($flags['gate_sale'])->toBeFalse()
        ->and($flags['invoice_waiting'])->toBeFalse()
        ->and($flags['handover'])->toBeFalse();

    $office = phoneFactory();
    $flags = test()->withToken($office['token'])->getJson(route('admin.api.v1.me'))->assertOk()->json('capabilities.'.$office['company']->id);

    expect($flags['gate_sale'])->toBeTrue()
        ->and($flags['invoice_waiting'])->toBeTrue()
        ->and($flags['gate_collections'])->toBeTrue()
        ->and($flags['handover'])->toBeTrue();
});

it('refuses mobile money without a load and takes the time money was taken offline, within the phone window', function (): void {
    $ready = phoneFactory();
    $taken = now()->subHours(3)->startOfMinute();

    // Mobile Money without a load is refused when recorded (2026-12-22):
    // it is posted only against a load's invoice and could never be handed
    // over. The message also proves `mobile_money` reached the service as
    // `momo`; an unmapped method gets a different refusal.
    phone($ready, 'POST', 'gate.collections.store', ['amount' => 50, 'method' => 'mobile_money', 'reference' => 'MM-1'], key: 'mm-0')
        ->assertStatus(422)
        ->assertJsonPath('message', __('water-factory::exceptions.momo-needs-load'));

    $row = phone($ready, 'POST', 'gate.collections.store', ['amount' => 50, 'method' => 'cash', 'collected_at' => $taken->toIso8601String()], key: 'mm-a')
        ->assertCreated();

    expect(Carbon\Carbon::parse($row->json('data.collected_at'))->equalTo($taken))->toBeTrue();

    phone($ready, 'POST', 'gate.collections.store', ['amount' => 50, 'method' => 'cash', 'collected_at' => now()->subDays(4)->toIso8601String()], key: 'mm-b')
        ->assertStatus(422)
        ->assertJsonPath('message', __('water-factory::api.collected-at-range'));
});

it('opens the gate form to a loader who holds only the load right', function (): void {
    $ready = phoneFactory([GateSales::PERMISSION_LOAD]);

    phone($ready, 'GET', 'gate.form-options')->assertOk();

    $nobody = phoneFactory([GateCollections::PERMISSION_RECORD]);
    phone($nobody, 'GET', 'gate.form-options')->assertForbidden();
});

it('answers drivers with the agreed row: customer and last vehicle, never the raw record', function (): void {
    $ready = phoneFactory();
    $customer = DB::table('partners_partners')->insertGetId([
        'name' => 'Kofi Stores', 'company_id' => $ready['company']->id, 'account_type' => 'company', 'created_at' => now(), 'updated_at' => now(),
    ]);
    GateDriver::query()->forceCreate([
        'company_id'                => $ready['company']->id, 'name' => 'Ama Driver', 'customer_id' => $customer,
        'last_vehicle_registration' => 'GR 123', 'last_seen_at' => now(),
    ]);

    $row = phone($ready, 'GET', 'gate.drivers', [], ['filter' => ['search' => 'Ama']])->assertOk()->json('data.0');

    expect(array_keys($row))->toBe(['id', 'name', 'phone', 'customer', 'last_vehicle', 'last_seen_at'])
        ->and($row['customer'])->toBe(['id' => $customer, 'name' => 'Kofi Stores'])
        ->and($row['last_vehicle'])->toBe('GR 123');
});

it('lists a buyer\'s drivers newest first, and nothing for another company\'s customer', function (): void {
    $otherCompany = WaterFactoryHelper::company();
    $ready = phoneFactory();
    $customer = DB::table('partners_partners')->insertGetId([
        'name' => 'Kofi Stores', 'company_id' => $ready['company']->id, 'account_type' => 'company', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $foreign = DB::table('partners_partners')->insertGetId([
        'name' => 'Other Stores', 'company_id' => $otherCompany->id, 'account_type' => 'company', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $driver = fn (int $companyId, string $name, ?int $customerId, $seen) => DB::table('water_factory_gate_drivers')->insertGetId([
        'company_id' => $companyId, 'name' => $name, 'customer_id' => $customerId, 'last_seen_at' => $seen, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $older = $driver($ready['company']->id, 'Ama Old', $customer, now()->subDays(3));
    $newer = $driver($ready['company']->id, 'Yaw New', $customer, now());
    $driver($ready['company']->id, 'Ama Elsewhere', null, now());
    $driver($otherCompany->id, 'Foreign Driver', $foreign, now());

    $ids = fn (array $filter) => collect(phone($ready, 'GET', 'gate.drivers', [], ['filter' => $filter])->assertOk()->json('data'))->pluck('id')->all();

    expect($ids(['customer_id' => $customer]))->toBe([$newer, $older])
        ->and($ids(['customer_id' => $customer, 'search' => 'Ama']))->toBe([$older])
        ->and($ids(['customer_id' => $foreign]))->toBe([]);
});

it('opens the driver list to a seller or a loader, and to nobody else', function (): void {
    phone(phoneFactory([GateSales::PERMISSION_SELL]), 'GET', 'gate.drivers', [], ['filter' => ['search' => 'Ama']])->assertOk();
    phone(phoneFactory([GateSales::PERMISSION_LOAD]), 'GET', 'gate.drivers', [], ['filter' => ['search' => 'Ama']])->assertOk();
    phone(phoneFactory([GateCollections::PERMISSION_RECORD]), 'GET', 'gate.drivers', [], ['filter' => ['search' => 'Ama']])->assertForbidden();
});
