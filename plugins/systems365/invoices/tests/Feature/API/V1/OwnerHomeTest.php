<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\Invoice\Filament\Widgets\RevenueOverTimeWidget;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Enums\PermissionType;
use Systems365\Support\Filament\Contributions\HomeBlockRegistry;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../../accounts/tests/Helpers/AccountHelper.php';

/**
 * `GET attention` and `GET dashboard/today` for the mobile app (2026-12-19):
 * the web Overview's own items and figures, by the Overview's own rules.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('invoices');
    PluginAccess::flush();
    URL::resolveMissingNamedRoutesUsing(fn () => '#');
    AccountHelper::actingAsAdmin();

    $this->company = AccountHelper::company();
});

afterEach(function (): void {
    OverviewRegistry::forget('test-section');
});

function homeInvoice(float $price, array $overrides = []): Move
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, AccountHelper::partner(), overrides: array_merge([
        'currency_id' => test()->company->currency_id,
    ], $overrides));

    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: $price);

    return AccountHelper::post($invoice)->refresh();
}

/** The cash chart borrows "Revenue over time"'s own permission. */
function cashChartPermission(): string
{
    return array_key_first(FilamentShield::getWidgets()[RevenueOverTimeWidget::class]['permissions']);
}

/** Sign in as the app does: a real token, and nobody on the web guard. */
function ownerToken(?array $permissions = null, array $switches = []): string
{
    $permissions ??= ['page_invoice_invoices', cashChartPermission()];

    $user = CompanyHelper::actingAsCompanyUser(test()->company, $permissions);
    $user->forceFill(['resource_permission' => PermissionType::GLOBAL, ...$switches])->saveQuietly();

    return SecurityHelper::appToken($user, ['read']);
}

function ownerHome(string $route, string $token, ?Company $company = null): TestResponse
{
    return test()->withToken($token)
        ->withHeaders(['X-Company-Id' => (string) ($company ?? test()->company)->id])
        ->getJson(route('admin.api.v1.'.$route));
}

it('lists the Overview\'s open items by a stable name, without a web address', function (): void {
    homeInvoice(300, ['invoice_date' => now()->subDays(60), 'invoice_date_due' => now()->subDays(30)]);

    $items = collect(ownerHome('attention', ownerToken())->assertOk()->json('data'))->keyBy('id');

    expect($items)->toHaveKey('overdue_invoices')
        ->and($items['overdue_invoices']['type'])->toBe('overdue_invoices')
        ->and($items['overdue_invoices']['count'])->toBe(1)
        ->and(array_keys($items['overdue_invoices']))->toBe(['id', 'type', 'label', 'count']);
});

it('sends approval items to the approvals screen and drops an item without a name', function (): void {
    OverviewRegistry::register('test-section', fn (): string => 'Test', [], fn (): array => [], fn (): bool => true, sort: 1, attention: fn (): array => [
        ['key' => 'purchase_orders_to_approve', 'label' => 'To approve', 'count' => 2, 'url' => 'https://secret.example', 'tone' => 'warning'],
        ['label' => 'Nameless', 'count' => 1, 'url' => null, 'tone' => 'info'],
    ]);

    $response = ownerHome('attention', ownerToken())->assertOk();
    $items = collect($response->json('data'));

    expect($items->firstWhere('id', 'purchase_orders_to_approve')['type'])->toBe('approvals')
        ->and($items->pluck('label'))->not->toContain('Nameless')
        ->and($response->getContent())->not->toContain('secret.example');
});

it('gives today\'s figures as the Overview computes them', function (): void {
    homeInvoice(500);
    $paid = homeInvoice(120);
    AccountHelper::pay($paid);

    $data = ownerHome('dashboard.today', ownerToken())->assertOk()->json('data');

    expect($data['currency'])->toBe($this->company->currency->name)
        ->and($data['owed_to_you'])->toBe('500.00')
        ->and($data['cash_in'])->toBe('120.00')
        ->and($data['cash_out'])->toBe('0.00')
        ->and($data)->toHaveKey('as_of');
});

it('gives yesterday\'s sales and cash from today\'s own closures over yesterday, never a balance', function (): void {
    $asked = [];

    OverviewRegistry::register('test-section', fn (): string => 'Test', [], fn (): array => [], fn (): bool => true, sort: 1, today: function (Carbon $start, Carbon $end) use (&$asked): array {
        $asked[] = [$start->toDateTimeString(), $end->toDateTimeString()];

        return ['sales' => $start->isToday() ? 40.0 : 25.5, 'owed_to_you_test' => 9.0];
    });

    $data = ownerHome('dashboard.today', ownerToken())->assertOk()->json('data');

    expect($data['sales'])->toBe('40.00')
        ->and($data['yesterday']['sales'])->toBe('25.50')
        ->and($data['yesterday'])->not->toHaveKey('owed_to_you_test')
        ->and($data['yesterday'])->not->toHaveKey('owed_to_you')
        ->and($asked)->toContain([now()->subDay()->startOfDay()->toDateTimeString(), now()->subDay()->endOfDay()->toDateTimeString()]);
});

it('sends a module\'s Home block only when it may be seen, and never one that fails', function (): void {
    HomeBlockRegistry::block('test-shown', fn (int $companyId): bool => $companyId === test()->company->id, fn (int $companyId, Carbon $today, Carbon $yesterday): array => ['day' => $today->toDateString(), 'before' => $yesterday->toDateString()]);
    HomeBlockRegistry::block('test-hidden', fn (): bool => false, fn (): array => ['secret' => 1]);
    HomeBlockRegistry::block('test-broken', fn (): bool => true, fn (): array => throw new RuntimeException('boom'));

    try {
        $data = ownerHome('dashboard.today', ownerToken())->assertOk()->json('data');
    } finally {
        HomeBlockRegistry::forget('test-shown');
        HomeBlockRegistry::forget('test-hidden');
        HomeBlockRegistry::forget('test-broken');
    }

    expect($data['test-shown'])->toBe(['day' => today()->toDateString(), 'before' => today()->subDay()->toDateString()])
        ->and($data)->not->toHaveKey('test-hidden')
        ->and($data)->not->toHaveKey('test-broken');
});

it('leaves out the money of someone whose money switch is off', function (): void {
    OverviewRegistry::register('test-section', fn (): string => 'Test', [], fn (): array => [], fn (): bool => true, sort: 1);

    $data = ownerHome('dashboard.today', ownerToken(switches: ['can_see_money_figures' => false]))->assertOk()->json('data');

    expect(array_keys($data))->toBe(['currency', 'as_of']);
});

it('leaves out cash for someone who may not see the cash chart', function (): void {
    $data = ownerHome('dashboard.today', ownerToken(['page_invoice_invoices']))->assertOk()->json('data');

    expect($data)->not->toHaveKey('cash_in')
        ->and($data)->not->toHaveKey('cash_out')
        ->and($data)->toHaveKey('owed_to_you');
});

it('refuses someone with no dashboard, or whose dashboard switch is off', function (): void {
    ownerHome('attention', ownerToken(['view_any_invoice_invoice']))->assertForbidden();
    ownerHome('dashboard.today', ownerToken(switches: ['can_see_dashboard' => false]))->assertForbidden();
});

it('never counts another company\'s invoices, and refuses its company id', function (): void {
    $theirs = homeInvoice(700, ['invoice_date' => now()->subDays(60), 'invoice_date_due' => now()->subDays(30)]);
    $other = CompanyHelper::asNobody(fn () => Company::factory()->create());
    DB::table('accounts_account_moves')->where('id', $theirs->id)->update(['company_id' => $other->id]);

    $token = ownerToken();

    expect(collect(ownerHome('attention', $token)->json('data'))->pluck('id'))->not->toContain('overdue_invoices')
        ->and(ownerHome('dashboard.today', $token)->json('data.owed_to_you'))->toBe('0.00');

    ownerHome('attention', $token, $other)->assertForbidden();
});
