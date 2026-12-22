<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Forms\Components\Hidden;
use Filament\Pages\Dashboard;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move;
use Systems365\Invoice\Filament\Overview\InvoiceAttention;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\Invoice\Filament\Pages\Invoices;
use Systems365\Invoice\Filament\Pages\Overview;
use Systems365\Invoice\Filament\Widgets\BillStatsWidget;
use Systems365\Invoice\Filament\Widgets\InvoiceHeadlineWidget;
use Systems365\Invoice\Filament\Widgets\InvoiceStatsWidget;
use Systems365\Invoice\Filament\Widgets\OverviewBoard;
use Systems365\Invoice\Filament\Widgets\OverviewCashFlowChart;
use Systems365\Invoice\Filament\Widgets\OverviewHeadlineWidget;
use Systems365\Invoice\Filament\Widgets\OverviewModuleCards;
use Systems365\Invoice\Filament\Widgets\RevenueOverTimeWidget;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Support\Filament\Contributions\DashboardBannerContributions;
use Systems365\Support\Filament\Contributions\DashboardBannerRegistry;
use Systems365\Support\Filament\Contributions\DashboardCardRegistry;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('invoices');
    PluginAccess::flush();
});

afterEach(function (): void {
    foreach (['test-section', 'test-ops', 'test-ops-hidden', 'test-acc', 'test-chips'] as $key) {
        OverviewRegistry::forget($key);
    }
});

/**
 * Sales, Purchases and Invoices on one Overview page (user, 2026-11-11).
 * Pinned here: each section follows its own dashboard's access rule (module
 * switch plus page permission), the page needs no permission of its own,
 * and choosing a section limits the widgets to that section.
 */
it('shows the Invoices section only with the invoice dashboard permission and module', function (): void {
    $company = Company::factory()->create();

    CompanyHelper::actingAsCompanyUser($company, []);

    expect(array_key_exists('invoices', OverviewRegistry::visible()))->toBeFalse();

    CompanyHelper::actingAsCompanyUser($company, ['page_invoice_invoices']);

    expect(array_key_exists('invoices', OverviewRegistry::visible()))->toBeTrue()
        ->and(Overview::canAccess())->toBeTrue();

    $plugin = Plugin::query()->where('name', 'invoices')->firstOrFail();
    DB::table('company_plugin')->where('company_id', $company->getKey())->where('plugin_id', $plugin->getKey())->delete();
    PluginAccess::flush();

    expect(array_key_exists('invoices', OverviewRegistry::visible()))->toBeFalse();
});

it('limits the widgets to the chosen section and shows every visible section by default', function (): void {
    $company = Company::factory()->create();
    CompanyHelper::actingAsCompanyUser($company, ['page_invoice_invoices']);

    OverviewRegistry::register('test-section', fn (): string => 'Test', ['TestOnlyWidget'], fn (): array => [], fn (): bool => true, sort: 99);

    $page = new Overview;

    // Inverted 2026-11-13 (user): "All" is a summary, not every section's
    // widgets: one board (panels per module, chart, Needs attention, the
    // invoices to act on) and the module cards. It also kept 23 widgets in
    // one Livewire update (Sentry DEKAERP-16).
    $page->filters = [];
    expect($page->getWidgets())->toBe([OverviewBoard::class, OverviewModuleCards::class])
        ->and($page->getWidgets())->not->toContain('TestOnlyWidget');

    // Changed 2026-11-11 (user): "At a glance" comes first, then widgets are
    // grouped by kind across sections (charts, stats, lists).
    // Changed 2026-12-13 (DB-10, approved mockup): a tab holding Sales,
    // Purchases or Invoices leads with their board instead of "At a glance",
    // and the board's money in and out chart is not repeated below it.
    // Changed again 2026-12-13 (DB-10 refinement, user: "the dashboard design
    // in production is different from the approved artifact"): the tab opens
    // on its board alone; the section's own widgets come on request.
    $page->filters = ['sections' => ['invoices']];
    expect($page->getWidgets())->toBe([OverviewBoard::class]);

    $page->toggleAll();
    expect($page->getWidgets()[0])->toBe(OverviewBoard::class)
        ->and($page->getWidgets())->toContain(...array_diff(Invoices::sectionWidgets(), [OverviewCashFlowChart::class]))
        ->and($page->getWidgets())->not->toContain(OverviewHeadlineWidget::class, OverviewCashFlowChart::class, 'TestOnlyWidget');
    $page->toggleAll();

    $page->filters = ['sections' => ['test-section']];
    expect($page->getWidgets())->toBe([OverviewHeadlineWidget::class, 'TestOnlyWidget']);
});

/**
 * Relevant first (user, 2026-11-11): charts before detailed stat cards,
 * stat cards before lists, across all sections.
 */
it('orders the widgets: at a glance, charts, stats, then lists', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    $page = new Overview;
    $page->filters = ['sections' => ['invoices']];
    // Every widget of the tab, as after "Show every chart and list" (DB-10).
    $page->showAll = true;

    $kinds = array_map(fn (string $widget): string => match (true) {
        in_array($widget, [OverviewHeadlineWidget::class, OverviewBoard::class], true) => 'glance',
        is_subclass_of($widget, TableWidget::class)                                    => 'list',
        is_subclass_of($widget, StatsOverviewWidget::class)                            => 'stats',
        default                                                                        => 'chart',
    }, $page->getWidgets());

    $order = ['glance' => 0, 'chart' => 1, 'stats' => 2, 'list' => 3];
    $ranks = array_map(fn (string $kind): int => $order[$kind], $kinds);

    expect($ranks)->toBe(collect($ranks)->sort()->values()->all());
});

/**
 * All filters show by default (user, 2026-11-11). One Vendor filter must
 * filter both Bills (vendor_id) and Purchases (partner_id), and clearing it
 * must clear both, not be restored from the stale copy.
 */
it('copies a shared filter to every section name and clears all of them together', function (): void {
    $page = new Overview;
    $page->filters = ['vendor_id' => [5], 'partner_id' => null];

    $page->updatedFilters([5], 'vendor_id');
    expect($page->filters['partner_id'])->toBe([5]);

    $page->filters['vendor_id'] = [];
    $page->updatedFilters([], 'vendor_id');
    expect($page->filters['partner_id'])->toBe([]);

    expect(Overview::mirrorAliases(['countries' => [2]])['country_id'])->toBe([2]);
});

it('needs no permission of its own, so existing roles keep their dashboards', function (): void {
    FilamentHelper::bootAdminPanel();

    $generated = collect(FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all();

    expect($generated)->not->toContain('page_invoice_overview')
        // The section still answers to the old dashboard's permission.
        ->and($generated)->toContain('page_invoice_invoices')
        ->and(Invoices::shouldRegisterNavigation())->toBeFalse();
});

/**
 * Sentry DEKAERP-11 (2026-11-11): Filament stats and chart widgets refresh
 * every 5 seconds by default, so each open Overview re-ran every query 12
 * times a minute. Changed 2026-11-13 (user): the All tab may refresh every
 * 5 minutes; nothing may poll more often than that.
 */
it('never polls an overview widget more often than every 5 minutes', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    $page = new Overview;
    $page->filters = [];

    $widgets = array_merge($page->getWidgets(), array_filter(array_column(OverviewRegistry::visible(), 'headline')));

    foreach ($widgets as $widget) {
        $defaults = (new ReflectionClass($widget))->getDefaultProperties();

        if (array_key_exists('pollingInterval', $defaults) && $defaults['pollingInterval'] !== null) {
            expect((int) $defaults['pollingInterval'])->toBeGreaterThanOrEqual(300, $widget);
        }
    }
});

/**
 * Layout (user, 2026-11-11): four headline cards across, three charts across
 * on wide screens, and every headline card has an icon so the row reads at a
 * glance.
 *
 * Changed 2026-11-25 (user, approved mockup): "filters closed by default" was
 * a collapsed full-width section; it is now a Filters button in the period
 * row, pinned by "puts the period, the dates and a filters button on one
 * row" below. The collapsed assertion is gone with the section.
 */
it('shows four cards across and an icon on every card', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    expect((new Overview)->getColumns())->toBe(['md' => 2, 'xl' => 3])
        ->and((fn () => $this->getColumns())->call(new OverviewHeadlineWidget))->toBe(['default' => 2, 'lg' => 4]);

    $stats = app(InvoiceHeadlineWidget::class)->headlineStats([]);

    foreach ($stats as $stat) {
        expect($stat->getIcon())->not->toBeNull();
    }
});

/**
 * Sections are tabs above the filters (user, 2026-11-12), not a filter. A
 * tab picks one section or All, and only a section this user may see.
 *
 * Changed 2026-12-13 (DB-10): a tab is a group of sections; naming a section
 * opens its group, with only the sections this user may see. This user sees
 * Invoices alone, so the group holds Invoices alone.
 */
it('chooses one section from the tabs, and refuses a section the user may not see', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    $page = new Overview;
    $page->filters = [];

    $page->selectSection('invoices');
    expect($page->filters['sections'])->toBe(['invoices']);

    $page->selectSection('no-such-section');
    expect($page->filters['sections'])->toBe([]);

    $page->selectSection('invoices');
    $page->selectSection();
    expect($page->filters['sections'])->toBe([]);

    // The tabs show once there is more than one section to choose from.
    OverviewRegistry::register('test-section', fn (): string => 'Test', [], fn (): array => [], fn (): bool => true, sort: 99);
    FilamentHelper::bootAdminPanel();

    $this->get(Overview::getUrl())->assertOk()
        ->assertSee('wire:click="selectGroup(\'sales-purchases\')"', false)
        ->assertSee('wire:click="selectGroup(\'operations\')"', false)
        ->assertDontSee(__('invoices::filament/pages/overview.filters.sections').'</label>', false);
});

it('refuses the overview to a user who may see no section', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), []);

    expect(Overview::canAccess())->toBeFalse();
});

/**
 * Needs attention and the greeting's "today" line (user, 2026-11-13): one
 * source, only items with something to do, and at most three quick actions.
 */
it('lists only sections\' items that need someone, and the greeting reads the same list', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    OverviewRegistry::register(
        'test-section',
        fn (): string => 'Test',
        [],
        fn (): array => [],
        fn (): bool  => true,
        sort: 99,
        attention: fn (): array => [
            ['label' => '2 things late', 'count' => 2, 'url' => null, 'tone' => 'danger'],
            ['label' => 'nothing here', 'count' => 0, 'url' => null, 'tone' => 'info'],
        ],
        actions: fn (): array => [
            ['label' => 'A', 'url' => '#a', 'icon' => 'heroicon-m-plus'],
            ['label' => 'B', 'url' => '#b', 'icon' => 'heroicon-m-plus'],
            ['label' => 'C', 'url' => '#c', 'icon' => 'heroicon-m-plus'],
            ['label' => 'D', 'url' => '#d', 'icon' => 'heroicon-m-plus'],
        ],
    );

    $labels = array_column(OverviewRegistry::attentionItems(), 'label');

    expect($labels)->toContain('2 things late')
        ->and($labels)->not->toContain('nothing here')
        ->and(DashboardBannerRegistry::summaryPhrases())->toContain('2 things late')
        ->and(DashboardBannerRegistry::quickActions())->toHaveCount(3);
});

/**
 * U135: the greeting's chips and the board's Needs attention list showed the
 * same items twice on the Overview. There the banner keeps only its count;
 * another dashboard, with no list of its own, still shows the chips.
 */
it('keeps only the count in the greeting on the overview, and the chips elsewhere', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    OverviewRegistry::register(
        'test-chips',
        fn (): string => 'Test',
        [],
        fn (): array => [],
        fn (): bool  => true,
        sort: 99,
        attention: fn (): array => [['label' => 'U135 chip item', 'count' => 1, 'url' => null, 'tone' => 'danger']],
    );

    $showChips = fn (string $page): bool => ! DashboardBannerContributions::pageListsAttention([$page]);

    expect($showChips(Overview::class))->toBeFalse()
        ->and($showChips(Dashboard::class))->toBeTrue()
        ->and(view('support::dashboard-banner', ['showChips' => false])->render())->not->toContain('U135 chip item')
        ->and(view('support::dashboard-banner', ['showChips' => true])->render())->toContain('U135 chip item');
});

it('counts an overdue customer invoice in Needs attention', function (): void {
    $company = Company::factory()->create();
    CompanyHelper::actingAsCompanyUser($company, ['page_invoice_invoices', 'view_any_invoice_invoice']);

    $move = Move::factory()->create(['company_id' => $company->getKey()]);

    // Written past the model hooks, as InvoiceDashboardTest does: only the
    // columns Needs attention reads matter here.
    Move::withoutGlobalScopes()->whereKey($move->getKey())->update([
        'company_id'       => $company->getKey(),
        'move_type'        => MoveType::OUT_INVOICE,
        'state'            => MoveState::POSTED,
        'payment_state'    => 'not_paid',
        'invoice_date_due' => now()->subDays(3)->toDateString(),
        'creator_id'       => auth()->id(),
    ]);

    $overdue = collect(InvoiceAttention::items())->firstWhere('tone', 'warning');

    expect($overdue['count'])->toBe(1);
});

/**
 * "Across the company" cards (mockup approved 2026-11-13; user: the page must
 * render cleanly when a company does not have some modules). A card shows
 * only when its module is visible to this user; one failing card is left
 * out without taking the dashboard down.
 */
it('shows only the module cards the user may see, and survives a failing card', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    $registry = DashboardCardRegistry::class;

    $registry::card('test-visible', fn (): bool => true, fn (): array => ['label' => 'Shown', 'url' => null, 'items' => []]);
    $registry::card('test-hidden', fn (): bool => false, fn (): array => ['label' => 'Hidden', 'url' => null, 'items' => []]);
    $registry::card('test-broken', fn (): bool => true, fn (): array => throw new RuntimeException('query failed'));

    try {
        $labels = array_column($registry::visible(), 'label');

        expect($labels)->toContain('Shown')
            ->and($labels)->not->toContain('Hidden')
            ->and(count(array_filter($labels, fn (string $label): bool => $label === 'Shown')))->toBe(1);
    } finally {
        $registry::forget('test-visible');
        $registry::forget('test-hidden');
        $registry::forget('test-broken');
    }
});

/**
 * The All tab board (mockup approved 2026-11-13) renders for a user who
 * sees only Invoices: no Sales or Purchases panel, the money in/out chart,
 * Needs attention and the invoices to act on (user: "render cleanly when
 * certain modules are not active").
 */
it('renders the board with only the panels the user may see', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    FilamentHelper::bootAdminPanel();

    $board = Livewire\Livewire::test(OverviewBoard::class, ['pageFilters' => []])->assertOk();

    $data = (fn (): array => $this->getViewData())->call($board->instance());

    expect(array_keys($data['panels']))->toBe(['invoices'])
        ->and($data['panels']['invoices']['split'])->toHaveCount(3)
        ->and(array_keys($data['panels']['invoices']['list']['tabs']))->toBe(['overdue', 'soon', 'open']);
});

/**
 * TRACE365, 2026-11-19: money received today against an older invoice did
 * not show on today, because the chart grouped paid invoices by invoice
 * date. It now groups payments by the day they were made.
 */
it('charts money in and out on the day each payment was made', function (): void {
    $company = Company::factory()->create();
    CompanyHelper::actingAsCompanyUser($company, ['page_invoice_invoices']);

    $paid = fn (string $type, float $amount, string $date, string $state = 'paid') => DB::table('accounts_account_payments')->insert([
        'company_id'                     => $company->getKey(),
        'payment_type'                   => $type,
        'state'                          => $state,
        'date'                           => $date,
        'amount'                         => $amount,
        'amount_company_currency_signed' => $type === 'inbound' ? $amount : -$amount,
        'created_at'                     => now(),
        'updated_at'                     => now(),
    ]);

    $paid('inbound', 150, now()->toDateString());
    $paid('inbound', 50, now()->toDateString());
    $paid('inbound', 999, now()->toDateString(), 'draft');
    $paid('outbound', 40, now()->toDateString());

    $chart = new OverviewCashFlowChart;
    $chart->pageFilters = ['start_date' => now()->subDays(2)->toDateString(), 'end_date' => now()->toDateString()];

    $data = (fn (): array => $this->getData())->call($chart);

    expect($data['labels'])->toHaveCount(3)
        ->and($data['datasets'][0]['data'])->toBe([0.0, 0.0, 200.0])
        ->and($data['datasets'][1]['data'])->toBe([0.0, 0.0, 40.0]);
});

/**
 * Dashboard switches per user (user, 2026-11-20): "See dashboard" off hides
 * the Overview; "See money figures" off hides only the money sections.
 */
it('hides the overview or only its money sections by the user switches', function (): void {
    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company, ['page_invoice_invoices']);

    OverviewRegistry::register('test-section', fn (): string => 'Test', [], fn (): array => [], fn (): bool => true, 999);

    expect(array_keys(OverviewRegistry::visible()))->toContain('invoices', 'test-section');

    $user->forceFill(['can_see_money_figures' => false])->save();

    expect(array_keys(OverviewRegistry::visible()))->toContain('test-section')
        ->not->toContain('invoices');

    $user->forceFill(['can_see_dashboard' => false, 'can_see_money_figures' => true])->save();

    expect(OverviewRegistry::visible())->toBe([])
        ->and(Overview::canAccess())->toBeFalse()
        ->and(Invoices::canAccess())->toBeFalse();
});

/**
 * DB-4 (approved mockup, 2026-11-23): the period is a visible bar of
 * one-click presets that says what it is compared with. A key the bar does
 * not offer changes nothing, because the method is callable from the browser.
 *
 * Changed 2026-11-25 (user): the bar no longer writes the date picker's
 * text (date_range), because the picker left the Filters panel. The keys
 * the widgets read are unchanged.
 */
it('sets the period from the bar and says what it is compared with', function (): void {
    $this->travelTo(Carbon::parse('2026-11-23 10:00'));
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    $page = new Overview;
    $page->filters = [];

    $bar = fn (): array => (fn (): array => $this->dashboardFilterBarData())->call($page);

    expect($bar()['active'])->toBe('year-to-date')
        ->and($bar()['period'])->toBe('1 Jan – 23 Nov')
        ->and($bar()['previous'])->toBe('1 Jan 2025 – 23 Nov 2025');

    $page->selectPeriod('last-year');

    expect($page->filters['start_date'])->toBe('2025-01-01')
        ->and($page->filters['end_date'])->toBe('2025-12-31')
        ->and($page->filters)->not->toHaveKey('date_range')
        ->and($bar()['active'])->toBe('last-year')
        ->and($bar()['previous'])->toBe('1 Jan 2024 – 31 Dec 2024');

    $page->selectPeriod('everything');

    expect($page->filters['start_date'])->toBe('2025-01-01');

    $page->filters = ['start_date' => '2026-03-03', 'end_date' => '2026-03-09'];

    expect($bar()['active'])->toBeNull()
        ->and($bar()['previous'])->toBe('24 Feb – 2 Mar');
});

/**
 * One row (user, 2026-11-25, approved mockup: "if these 2 are basically
 * doing the same thing, why there"): the dates are set only from the period
 * bar, so the Filters panel has no date field of its own. The keys the
 * widgets read stay in the form, hidden, with the year to date by default.
 */
it('keeps the dates out of the filters panel', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 10:00'));
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    $fields = collect((new Overview)->getFiltersForm()->getFlatFields());
    $names = $fields->map(fn ($field): string => $field->getName())->values()->all();

    expect($names)->not->toContain('date_range')
        ->and($names)->toContain('start_date', 'end_date', 'product_id')
        ->and($fields->first(fn ($field): bool => $field->getName() === 'start_date'))->toBeInstanceOf(Hidden::class)
        ->and($fields->first(fn ($field): bool => $field->getName() === 'start_date')->getDefaultState())->toBe('2026-01-01');
});

/**
 * The page renders the row, not the old collapsible section: the period
 * chips, Custom dates and a Filters button that opens the panel.
 */
it('puts the period, the dates and a filters button on one row', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);
    FilamentHelper::bootAdminPanel();

    $this->get(Overview::getUrl())->assertOk()
        ->assertSee('data-dashboard-filter-bar', false)
        ->assertSee('wire:click="selectPeriod(\'year-to-date\')"', false)
        ->assertSee('aria-controls="deka-dash-bar-filters"', false)
        ->assertSee(__('support::filament/dashboard.custom-dates'))
        ->assertDontSee('filters.date_range', false);
});

/**
 * "Custom dates" writes the same two keys as a preset and leaves no preset
 * selected. The browser can send anything, so a reversed, impossible or
 * malformed range changes nothing.
 */
it('applies custom dates and leaves no preset selected', function (): void {
    $this->travelTo(Carbon::parse('2026-11-25 10:00'));
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    $page = new Overview;
    $page->filters = [];

    $bar = fn (): array => (fn (): array => $this->dashboardFilterBarData())->call($page);

    $page->applyCustomPeriod('2026-03-03', '2026-03-09');

    expect($page->filters['start_date'])->toBe('2026-03-03')
        ->and($page->filters['end_date'])->toBe('2026-03-09')
        ->and($bar()['active'])->toBeNull()
        ->and($bar()['period'])->toBe('3 Mar – 9 Mar');

    foreach ([['2026-03-10', '2026-03-01'], ['2026-02-31', '2026-03-01'], ['03/03/2026', '09/03/2026'], [['x'], null]] as [$start, $end]) {
        $page->applyCustomPeriod($start, $end);
    }

    expect($page->filters['start_date'])->toBe('2026-03-03')
        ->and($page->filters['end_date'])->toBe('2026-03-09');
});

/**
 * The Filters button counts the filters in use, not the dates, and names
 * them on hover. A filter known by two names on the Overview (Vendor:
 * vendor_id and partner_id) counts once. "Clear all" resets the filters,
 * keeps the period and the section tab, and clears every alias.
 */
it('counts the filters in use without the dates, and clears them all', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    $page = new Overview;
    $page->filters = ['sections' => ['invoices'], 'start_date' => '2026-03-03', 'end_date' => '2026-03-09'];

    $bar = fn (): array => (fn (): array => $this->dashboardFilterBarData())->call($page);

    expect($bar()['inUse'])->toBe([]);

    $page->filters = Overview::mirrorAliases(array_merge($page->filters, ['product_id' => [3], 'vendor_id' => [5]]));

    expect($bar()['inUse'])->toBe([
        __('invoices::filament/pages/overview.filters.product'),
        __('invoices::filament/pages/dashboard.filters.vendor'),
    ]);

    $page->clearDashboardFilters();

    expect($bar()['inUse'])->toBe([])
        ->and($page->filters['product_id'])->toBeNull()
        ->and($page->filters['vendor_id'])->toBeNull()
        ->and($page->filters['partner_id'])->toBeNull()
        ->and($page->filters['start_date'])->toBe('2026-03-03')
        ->and($page->filters['end_date'])->toBe('2026-03-09')
        ->and($page->filters['sections'])->toBe(['invoices']);
});

/**
 * DB-4 (approved mockup, 2026-11-23): the Invoices tab is key figures, money
 * in and out across the page, three breakdowns and two lists, on a
 * six-column grid. The separate count tiles are gone. A section that has
 * not opted in keeps three columns, so other modules' widgets keep their
 * width.
 */
it('lays the invoices tab out like the approved mockup, on six columns only there', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    OverviewRegistry::register('test-section', fn (): string => 'Test', ['TestOnlyWidget'], fn (): array => [], fn (): bool => true, sort: 99);

    $page = new Overview;

    $page->filters = ['sections' => ['invoices']];

    expect($page->getColumns())->toBe(['md' => 2, 'xl' => 6])
        ->and(Invoices::sectionWidgets()[0])->toBe(OverviewCashFlowChart::class)
        ->and(Invoices::sectionWidgets())->not->toContain(
            InvoiceStatsWidget::class,
            BillStatsWidget::class,
            RevenueOverTimeWidget::class,
        );

    $page->filters = ['sections' => ['test-section']];
    expect($page->getColumns())->toBe(['md' => 2, 'xl' => 3]);

    $page->filters = [];
    expect($page->getColumns())->toBe(['md' => 2, 'xl' => 3]);
});

/**
 * DB-4 (2026-11-23): Invoiced and Billed moved into the key figures, but
 * only for someone their own widgets admit. Moving a figure must not hand
 * it to a role that could not see it before.
 */
it('shows invoiced and billed among the key figures only to whoever their widgets admit', function (): void {
    FilamentHelper::bootAdminPanel();

    $company = Company::factory()->create();
    CompanyHelper::actingAsCompanyUser($company, ['page_invoice_invoices']);

    $labels = fn (): array => array_map(fn ($stat): string => (string) $stat->getLabel(), app(InvoiceHeadlineWidget::class)->headlineStats([]));

    expect($labels())->toBe(['To collect', 'To pay']);

    $widgets = FilamentShield::getWidgets();
    $permissions = array_map(
        fn (string $class): string => array_key_first($widgets[$class]['permissions']),
        [InvoiceStatsWidget::class, BillStatsWidget::class],
    );

    CompanyHelper::actingAsCompanyUser($company, ['page_invoice_invoices', ...$permissions]);

    expect($labels())->toBe(['Total Invoiced', 'To collect', 'Total Billed', 'To pay']);
});

/**
 * U69 (2026-11-23): an empty tab said nothing, and older figures looked
 * lost. The key figures row names the latest invoice when the period has
 * none, and says nothing when it has some.
 */
it('names the latest invoice above an empty period', function (): void {
    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company, ['page_invoice_invoices']);
    $user->forceFill(['resource_permission' => 'global'])->saveQuietly();

    $move = Move::factory()->create(['company_id' => $company->getKey()]);
    Move::withoutGlobalScopes()->whereKey($move->getKey())->update([
        'company_id'   => $company->getKey(),
        'move_type'    => MoveType::OUT_INVOICE,
        'state'        => MoveState::POSTED,
        'invoice_date' => '2025-06-10',
    ]);

    $headline = new OverviewHeadlineWidget;

    $headline->pageFilters = ['sections' => ['invoices'], 'start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->toDateString()];
    expect($headline->getDescription())->toContain('10 Jun 2025');

    $headline->pageFilters = ['sections' => ['invoices'], 'start_date' => '2025-01-01', 'end_date' => '2025-12-31'];
    expect($headline->getDescription())->toBeNull();
});

/**
 * DB-10 (user, 2026-12-13): after All, the Overview has one tab per group,
 * Sales & purchases, Operations and Accounting, in that order. A tab shows
 * only when the user may see a section inside it, and holds only those
 * sections. A module that names no group is operational.
 */
it('makes one tab per group, holding only the sections the user may see', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    OverviewRegistry::register('test-acc', fn (): string => 'Books', [], fn (): array => [], fn (): bool => true, sort: 98, group: OverviewRegistry::GROUP_ACCOUNTING);
    OverviewRegistry::register('test-ops', fn (): string => 'Depot', [], fn (): array => [], fn (): bool => true, sort: 99);
    OverviewRegistry::register('test-ops-hidden', fn (): string => 'Hidden', [], fn (): array => [], fn (): bool => false, sort: 100);

    expect(OverviewRegistry::groups())->toBe([
        OverviewRegistry::GROUP_SALES_PURCHASES => ['invoices'],
        OverviewRegistry::GROUP_OPERATIONS      => ['test-ops'],
        OverviewRegistry::GROUP_ACCOUNTING      => ['test-acc'],
    ])
        ->and(OverviewRegistry::groupOf('test-ops-hidden'))->toBeNull();

    $page = new Overview;
    $page->filters = [];

    $page->selectGroup(OverviewRegistry::GROUP_OPERATIONS);
    expect($page->filters['sections'])->toBe(['test-ops'])
        ->and($page->activeGroup())->toBe(OverviewRegistry::GROUP_OPERATIONS);

    // A group the user has nothing in, or a made-up one, means All.
    OverviewRegistry::forget('test-acc');
    $page->selectGroup(OverviewRegistry::GROUP_ACCOUNTING);
    expect($page->filters['sections'])->toBe([])
        ->and($page->activeGroup())->toBeNull();

    $page->selectGroup('no-such-group');
    expect($page->filters['sections'])->toBe([]);

    FilamentHelper::bootAdminPanel();

    $this->get(Overview::getUrl())->assertOk()
        ->assertSeeText(__('invoices::filament/pages/overview.groups.sales-purchases'))
        ->assertSee('wire:click="selectGroup(\'operations\')"', false)
        ->assertDontSee('wire:click="selectGroup(\'accounting\')"', false)
        // Each tab names the modules inside it.
        ->assertSeeText('Depot');
});

/**
 * DB-10: the money switch removes the money sections, so a group made only
 * of them has no tab at all instead of an empty page.
 */
it('hides a group whose sections the money switch removes', function (): void {
    $user = CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    OverviewRegistry::register('test-ops', fn (): string => 'Depot', [], fn (): array => [], fn (): bool => true, sort: 99);

    expect(array_keys(OverviewRegistry::groups()))->toBe([OverviewRegistry::GROUP_SALES_PURCHASES, OverviewRegistry::GROUP_OPERATIONS]);

    $user->forceFill(['can_see_money_figures' => false])->save();

    expect(array_keys(OverviewRegistry::groups()))->toBe([OverviewRegistry::GROUP_OPERATIONS]);
});

/**
 * DB-10: old dashboard links (?section=invoices) open the tab that holds the
 * section, with every section of that tab the user may see. A section the
 * user may not see leaves the page on All.
 */
it('opens the group of an old section link', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    OverviewRegistry::register('test-ops', fn (): string => 'Depot', [], fn (): array => [], fn (): bool => true, sort: 99);
    OverviewRegistry::register('test-ops-hidden', fn (): string => 'Hidden', [], fn (): array => [], fn (): bool => false, sort: 100);

    $open = function (string $section): Overview {
        request()->query->set('section', $section);

        $page = new Overview;
        $page->filters = [];
        $page->mount();

        return $page;
    };

    expect($open('test-ops')->filters['sections'])->toBe(['test-ops'])
        ->and($open('invoices')->activeGroup())->toBe(OverviewRegistry::GROUP_SALES_PURCHASES)
        ->and($open('test-ops-hidden')->filters['sections'] ?? [])->toBe([]);
});

/**
 * DB-10: the board on a group tab lists that group's Needs attention items
 * only; All keeps every section's. Six grid columns only when every section
 * in the tab is laid out on six.
 */
it('keeps a group tab to its own attention items and column layout', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    $item = fn (string $label): array => [['label' => $label, 'count' => 2, 'url' => null, 'tone' => 'warning']];

    OverviewRegistry::register('test-ops', fn (): string => 'Depot', ['TestOnlyWidget'], fn (): array => [], fn (): bool => true, sort: 99, attention: fn (): array => $item('Depot item'));
    OverviewRegistry::register('test-section', fn (): string => 'Shop', [], fn (): array => [], fn (): bool => true, sort: 98, attention: fn (): array => $item('Shop item'), columns: 6, group: OverviewRegistry::GROUP_SALES_PURCHASES);

    $labels = fn (?array $only): array => array_column(OverviewRegistry::attentionItems($only), 'label');

    expect($labels(['test-section']))->toBe(['Shop item'])
        ->and($labels(null))->toContain('Shop item', 'Depot item');

    $page = new Overview;

    $page->selectGroup(OverviewRegistry::GROUP_SALES_PURCHASES);
    expect($page->filters['sections'])->toBe(['invoices', 'test-section'])
        ->and($page->getColumns())->toBe(['md' => 2, 'xl' => 6]);

    $page->selectGroup(OverviewRegistry::GROUP_OPERATIONS);
    expect($page->getColumns())->toBe(['md' => 2, 'xl' => 3])
        ->and($page->getWidgets())->toBe([OverviewHeadlineWidget::class, 'TestOnlyWidget']);
});

/**
 * DB-10 refinement (2026-12-13, user: "the dashboard design in production is
 * different from the approved artifact"): a group tab with summary figures
 * opens on its board alone, drawn as in the mockup (Needs attention as chips,
 * one card per figure with its module), and its modules' own charts and lists
 * are rendered only after "Show every chart and list". Production had shipped
 * the board followed by every module widget.
 */
it('opens a group tab on its board alone and shows the other widgets on request', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    OverviewRegistry::register('test-ops', fn (): string => 'Depot', ['TestOnlyWidget'], fn (): array => [], fn (): bool => true, sort: 99,
        attention: fn (): array => [['label' => 'deliveries late', 'count' => 4, 'url' => null, 'tone' => 'warning']]);
    DashboardCardRegistry::card('test-ops', fn (): bool => true, fn (): array => [
        'label' => 'Depot',
        'url'   => null,
        'items' => [['label' => 'Late deliveries', 'value' => '4', 'tone' => 'warning'], ['label' => 'Backorders', 'value' => '1']],
    ]);

    try {
        $page = new Overview;
        $page->selectGroup(OverviewRegistry::GROUP_OPERATIONS);

        expect($page->getWidgets())->toBe([OverviewBoard::class]);

        $page->toggleAll();
        expect($page->getWidgets())->toBe([OverviewBoard::class, 'TestOnlyWidget']);

        // Another tab opens on its board again.
        $page->selectGroup(OverviewRegistry::GROUP_SALES_PURCHASES);
        expect($page->showAll)->toBeFalse();

        FilamentHelper::bootAdminPanel();

        Livewire\Livewire::test(OverviewBoard::class, ['pageFilters' => ['sections' => ['test-ops']]])
            ->assertOk()
            ->assertSeeText('Late deliveries')
            ->assertSeeText('Backorders 1')
            ->assertSeeText('deliveries late')
            ->assertSee('class="ovg-kpi"', false);

        // The page itself, opened on that tab, offers the rest of its widgets.
        request()->query->set('section', 'test-ops');

        $this->get(Overview::getUrl(['section' => 'test-ops']))->assertOk()
            ->assertSee('wire:click="toggleAll"', false)
            ->assertSeeText(__('invoices::filament/pages/overview.more.show', ['count' => 1]));
    } finally {
        DashboardCardRegistry::forget('test-ops');
        request()->query->remove('section');
    }
});

/**
 * A module card item marked `own_figure` gets a figure card of its own on a
 * group tab, with its own link; the items after it become its note. Before,
 * the Accounting tab held one card in a wide row (2026-12-13, user).
 */
it('gives a module card item its own figure card on a group tab when it asks for one', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    OverviewRegistry::register('test-ops', fn (): string => 'Depot', [], fn (): array => [], fn (): bool => true, sort: 99);
    DashboardCardRegistry::card('test-ops', fn (): bool => true, fn (): array => [
        'label' => 'Depot',
        'url'   => null,
        'items' => [
            ['label' => 'Stock on hand', 'value' => '120'],
            ['label' => 'Lines to check', 'value' => '3', 'tone' => 'warning', 'own_figure' => true, 'url' => 'https://example.test/check'],
            ['label' => 'Drafts', 'value' => '2'],
        ],
    ]);

    try {
        FilamentHelper::bootAdminPanel();

        $html = Livewire\Livewire::test(OverviewBoard::class, ['pageFilters' => ['sections' => ['test-ops']]])
            ->assertOk()
            ->assertSeeText('Stock on hand')
            ->assertSeeText('Lines to check')
            ->assertSeeText('Drafts 2')
            ->assertDontSeeText('Lines to check 3 ·')
            ->assertSee('https://example.test/check', false)
            ->html();

        expect(substr_count($html, 'class="ovg-kpi"'))->toBe(2);
    } finally {
        DashboardCardRegistry::forget('test-ops');
    }
});

/**
 * DB-10 charts row (approved mockup, user 2026-12-13: "build the area
 * charts"): a module that offers a six-month chart gets an area chart on its
 * group tab, and its first figure a sparkline of the same months. The All
 * tab draws no chart, so it must not run the module's chart queries.
 */
it('draws a module\'s six-month area chart on its group tab and never computes it on All', function () {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    $computed = 0;

    OverviewRegistry::register('test-ops', fn (): string => 'Depot', [], fn (): array => [], fn (): bool => true, sort: 99);
    DashboardCardRegistry::card('test-ops', fn (): bool => true, function () use (&$computed): array {
        return [
            'label' => 'Depot',
            'url'   => null,
            'items' => [['label' => 'Transfers today', 'value' => '6']],
            'chart' => function () use (&$computed): array {
                $computed++;

                return ['title' => 'Transfers done', 'summary' => '42 transfers done in 6 months', 'labels' => ['Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], 'values' => [4, 6, 5, 9, 8, 10]];
            },
        ];
    });

    try {
        FilamentHelper::bootAdminPanel();

        Livewire\Livewire::test(OverviewBoard::class, ['pageFilters' => ['sections' => []]])->assertOk();

        expect($computed)->toBe(0);

        Livewire\Livewire::test(OverviewBoard::class, ['pageFilters' => ['sections' => ['test-ops']]])
            ->assertOk()
            ->assertSee('class="ovg-chart"', false)
            ->assertSeeText('Transfers done')
            ->assertSeeText('42 transfers done in 6 months')
            ->assertSee('aria-label="Transfers done: Jul 4, Aug 6, Sep 5, Oct 9, Nov 8, Dec 10"', false)
            // Each month's value under its name and on hover (2026-12-14).
            ->assertSee('<span>Oct<b>9</b></span>', false)
            ->assertSee('<title>Dec: 10</title>', false)
            ->assertSee('class="ovg-spark"', false);

        expect($computed)->toBe(1);
    } finally {
        DashboardCardRegistry::forget('test-ops');
    }
});

/**
 * Superseded in part 2026-12-22 (owner: "keep the sales chart on the All
 * tab"): the All tab draws the Sales section's six-month chart, and only
 * that one. Every other module's chart still waits for its group tab.
 */
it('draws only the sales chart on All', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    OverviewTestSalesHeadline::$computed = 0;
    OverviewRegistry::register('sales', fn (): string => 'Sales', [], fn (): array => [], fn (): bool => true, sort: 98, headline: OverviewTestSalesHeadline::class);

    try {
        FilamentHelper::bootAdminPanel();

        Livewire\Livewire::test(OverviewBoard::class, ['pageFilters' => ['sections' => []]])
            ->assertOk()
            ->assertSee('class="ovb-chart-panel"', false)
            ->assertSeeText('Revenue by month');

        expect(OverviewTestSalesHeadline::$computed)->toBe(1);
    } finally {
        OverviewRegistry::forget('sales');
    }
});

class OverviewTestSalesHeadline
{
    public static int $computed = 0;

    /** @return array<string, mixed> */
    public function panel(array $filters): array
    {
        return [
            'label'  => 'Sales',
            'url'    => null,
            'detail' => null,
            'chart'  => function (): array {
                static::$computed++;

                return ['title' => 'Revenue by month', 'summary' => 'Six months', 'labels' => ['Nov', 'Dec'], 'values' => [10, 20], 'display' => ['10', '20']];
            },
        ];
    }
}

/**
 * A tab whose sections have neither a board panel nor a module card has
 * nothing to summarise, so it keeps "At a glance" and its widgets.
 */
it('keeps at a glance and the widgets on a tab with nothing to summarise', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_invoice_invoices']);

    OverviewRegistry::register('test-ops', fn (): string => 'Depot', ['TestOnlyWidget'], fn (): array => [], fn (): bool => true, sort: 99);

    expect(Overview::summarises(['test-ops']))->toBeFalse()
        ->and(Overview::summarises(['invoices']))->toBeTrue();

    $page = new Overview;
    $page->selectGroup(OverviewRegistry::GROUP_OPERATIONS);

    expect($page->getWidgets())->toBe([OverviewHeadlineWidget::class, 'TestOnlyWidget']);
});
