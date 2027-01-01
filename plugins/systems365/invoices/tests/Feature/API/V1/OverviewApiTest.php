<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\Invoice\Filament\Widgets\OverviewBoard;
use Systems365\Invoice\Filament\Widgets\RevenueOverTimeWidget;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Enums\PermissionType;
use Systems365\Support\Filament\Contributions\DashboardCardRegistry;
use Systems365\Support\Models\Company;
use Systems365\Support\Support\WebSession;

require_once __DIR__.'/../../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../../accounts/tests/Helpers/AccountHelper.php';

/**
 * `GET dashboard/overview` for the mobile app (2026-12-29): the web Overview
 * board, group by group, read through the board's own reader
 * (OverviewBoard::boardFor()), so the app never shows a figure the web does
 * not.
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

function boardInvoice(float $price, array $overrides = []): Move
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, AccountHelper::partner(), overrides: array_merge([
        'currency_id' => test()->company->currency_id,
    ], $overrides));

    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: $price);

    return AccountHelper::post($invoice)->refresh();
}

/** @return array{0: string, 1: mixed} token and user */
function boardOwner(?array $permissions = null, array $switches = []): array
{
    // The cash chart borrows "Revenue over time"'s permission; Shield may not
    // name it yet in the very first test of a run, which then has no chart.
    $permissions ??= array_values(array_filter(['page_invoice_invoices', array_key_first(FilamentShield::getWidgets()[RevenueOverTimeWidget::class]['permissions'] ?? [])]));

    $user = CompanyHelper::actingAsCompanyUser(test()->company, $permissions);
    $user->forceFill(['resource_permission' => PermissionType::GLOBAL, ...$switches])->saveQuietly();

    return [SecurityHelper::appToken($user, ['read']), $user];
}

function boardApi(string $token, array $query = [], ?Company $company = null): TestResponse
{
    return test()->withToken($token)
        ->withHeaders(['X-Company-Id' => (string) ($company ?? test()->company)->id])
        ->getJson(route('admin.api.v1.dashboard.overview', $query));
}

it('answers the board in pinned keys, with no web address', function (): void {
    OverviewRegistry::register('test-section', fn (): string => 'Test', [], fn (): array => [], fn (): bool => true, sort: 1, attention: fn (): array => [
        ['key' => 'test_item', 'label' => 'Look', 'count' => 1, 'url' => 'https://secret.example', 'tone' => 'warning'],
    ]);
    boardInvoice(300);

    [$token] = boardOwner();
    $response = boardApi($token)->assertOk();
    $data = $response->json('data');

    expect(array_keys($data))->toBe(['group', 'groups', 'period', 'figures', 'attention', 'money', 'charts'])
        ->and($data['group'])->toBe('all')
        ->and($data['groups'][0]['key'])->toBe('all')
        ->and(collect($data['attention'])->pluck('id'))->toContain('test_item')
        ->and($response->getContent())->not->toContain('secret.example')
        ->and($response->getContent())->not->toContain('/admin/');

    foreach ($data['figures'] as $figure) {
        expect(array_keys($figure))->toBe(['key', 'section', 'module', 'label', 'value', 'note', 'tone', 'trend']);
    }
});

it('shows the same figures as the web board for the same person', function (): void {
    boardInvoice(450);

    [$token, $user] = boardOwner();
    $groups = boardApi($token)->json('data.groups');

    foreach ($groups as $group) {
        $api = boardApi($token, ['group' => $group['key']])->assertOk()->json('data.figures');

        $web = WebSession::during($user, function () use ($group): array {
            $filters = $group['key'] === 'all' ? [] : ['sections' => $group['sections']];
            $board = Livewire::test(OverviewBoard::class, ['pageFilters' => $filters])->viewData('kpis');

            return $group['key'] === 'all'
                ? OverviewBoard::groupFigures(OverviewBoard::boardFor($filters)['panels'], DashboardCardRegistry::visible($filters), [])
                : $board;
        });

        expect(array_map(fn (array $f): array => [$f['label'], $f['value']], $api))
            ->toBe(array_map(fn (array $f): array => [$f['label'], $f['value']], $web));
    }
});

it('lists only the groups the web shows, and refuses any other', function (): void {
    [$token] = boardOwner();
    $keys = collect(boardApi($token)->json('data.groups'))->pluck('key')->all();

    expect($keys)->toBe(['all', ...array_keys(WebSession::during(auth()->user(), fn (): array => OverviewRegistry::groups()))]);

    boardApi($token, ['group' => 'nonsense'])->assertNotFound();
});

it('sends no money to someone whose money switch is off', function (): void {
    OverviewRegistry::register('test-section', fn (): string => 'Test', [], fn (): array => [], fn (): bool => true, sort: 1);
    boardInvoice(900);

    [$token] = boardOwner(switches: ['can_see_money_figures' => false]);
    $data = boardApi($token)->assertOk()->json('data');

    expect($data['money'])->toBeNull()
        ->and(collect($data['figures'])->pluck('section')->intersect(['sales', 'purchases', 'invoices', 'expenses', 'accounting']))->toBeEmpty();
});

it('gives money in and out by the cash chart\'s own rule', function (): void {
    AccountHelper::pay(boardInvoice(120));

    [$token] = boardOwner();

    expect(boardApi($token)->json('data.money.in'))->toEqual(120.0)
        ->and(boardApi($token)->json('data.money.out'))->toEqual(0.0);
});

it('refuses someone whose dashboard switch is off, as dashboard/today does', function (): void {
    [$token] = boardOwner(switches: ['can_see_dashboard' => false]);

    boardApi($token)->assertForbidden();
});

it('never shows another company\'s figures, and refuses its company id', function (): void {
    AccountHelper::pay($theirs = boardInvoice(777));
    $other = CompanyHelper::asNobody(fn () => Company::factory()->create());
    DB::table('accounts_account_moves')->where('id', $theirs->id)->update(['company_id' => $other->id]);
    DB::table('accounts_account_payments')->where('company_id', $this->company->id)->update(['company_id' => $other->id]);

    [$token] = boardOwner();

    expect(boardApi($token)->json('data.money.in'))->toEqual(0.0);

    boardApi($token, [], $other)->assertForbidden();
});

it('refuses a period that ends before it starts', function (): void {
    [$token] = boardOwner();

    boardApi($token, ['start_date' => '2026-12-10', 'end_date' => '2026-12-01'])->assertUnprocessable();
});
