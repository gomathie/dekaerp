<?php

namespace Systems365\Invoice\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Route;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\Invoice\Filament\Widgets\OverviewBoard;
use Systems365\Invoice\Filament\Widgets\OverviewCashFlowChart;
use Systems365\Invoice\Filament\Widgets\OverviewHeadlineWidget;
use Systems365\Invoice\Filament\Widgets\OverviewModuleCards;
use Systems365\Product\Models\Category;
use Systems365\Product\Models\Product;
use Systems365\Support\Enums\NavigationGroup;
use Systems365\Support\Filament\Concerns\HasDashboardFilterBar;
use Systems365\Support\Filament\Contracts\ShowsAttentionList;
use Systems365\Support\Filament\Contributions\DashboardCardRegistry;
use Systems365\Support\Filament\Forms\Components\DashboardDateRange;
use Systems365\Support\Filament\Forms\Components\DashboardFilters;
use Throwable;

/**
 * Sales, Purchases and Invoices on one page (user, 2026-11-11), replacing
 * the three dashboards in the menu. Their pages still exist and redirect
 * here with their section chosen, so old links keep working.
 *
 * Access has no permission of its own on purpose: a user may open the page
 * when they may see at least one section, and each section is decided by
 * its own dashboard's canAccess() (module switch plus that page's Shield
 * permission). A new permission would have hidden the page from every
 * existing role until someone ticked it.
 *
 * ShowsAttentionList (U135): the board lists Needs attention, so the greeting
 * banner above keeps only its count.
 */
class Overview extends BaseDashboard implements ShowsAttentionList
{
    use BaseDashboard\Concerns\HasFiltersForm;
    use HasDashboardFilterBar;

    protected static string $routePath = 'overview';

    protected static ?int $navigationSort = -10;

    /** Whether a group tab shows its modules' charts and lists under the board. */
    public bool $showAll = false;

    public static function canAccess(): bool
    {
        return OverviewRegistry::visible() !== [];
    }

    /**
     * Whether this page is registered on the panel. The class exists even
     * when Invoices is not installed, so a module redirecting here must ask
     * this, not class_exists(): otherwise its dashboard fails with "Route
     * [filament.admin.pages.overview] not defined" (caught by the Logistics
     * dashboard tests, 2026-11-15).
     */
    public static function isAvailable(): bool
    {
        try {
            return Route::has(static::getRouteName());
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Filters that mean the same thing but are named differently by each
     * section. The Overview shows one field per group and copies its value
     * to every name in the group, so one Vendor filter filters both
     * Purchases (partner_id) and Bills (vendor_id).
     *
     * @var list<list<string>>
     */
    protected const FILTER_ALIASES = [
        ['vendor_id', 'partner_id'],
        ['salesperson_id', 'salesPersons'],
        ['country_id', 'countries'],
    ];

    public function mount(): void
    {
        // An old dashboard link opens here on the tab that holds its section
        // (DB-10: ?section=sales opens Sales & purchases).
        $section = request()->query('section');

        if (is_string($section) && ($group = OverviewRegistry::groupOf($section)) !== null) {
            $this->filters = array_merge($this->filters ?? [], ['sections' => OverviewRegistry::groups()[$group]]);
        }

        $this->filters = static::mirrorAliases($this->filters ?? []);
    }

    /**
     * Livewire hook: copy the changed filter to its other names. It uses the
     * value that changed, not "the first one set", so clearing a filter
     * clears every name instead of being restored from a stale copy.
     */
    public function updatedFilters(mixed $value = null, ?string $key = null): void
    {
        // A multi-select may report "vendor_id.0"; the field is the first part.
        $field = $key === null ? null : explode('.', $key)[0];

        foreach (static::FILTER_ALIASES as $group) {
            if ($field !== null && in_array($field, $group, true)) {
                $current = $this->filters[$field] ?? null;

                foreach ($group as $name) {
                    $this->filters[$name] = $current;
                }
            }
        }
    }

    /** The index of the alias group a filter name belongs to, if any. */
    protected static function aliasGroupOf(string $name): ?int
    {
        foreach (static::FILTER_ALIASES as $index => $group) {
            if (in_array($name, $group, true)) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public static function mirrorAliases(array $filters): array
    {
        foreach (static::FILTER_ALIASES as $group) {
            $value = null;

            foreach ($group as $name) {
                if (! empty($filters[$name])) {
                    $value = $filters[$name];

                    break;
                }
            }

            foreach ($group as $name) {
                $filters[$name] = $value;
            }
        }

        return $filters;
    }

    public static function getNavigationLabel(): string
    {
        return __('invoices::filament/pages/overview.navigation.title');
    }

    public function getTitle(): string|Htmlable
    {
        return __('invoices::filament/pages/overview.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Dashboard;
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public function filtersForm(Schema $form): Schema
    {
        $sections = OverviewRegistry::visible();

        $extraFields = [];
        $shownGroups = [];

        // Every section's own filters, shown by default (user, 2026-11-11).
        // Filters that mean the same thing under different names appear once;
        // updatedFilters() copies the value to the other names.
        foreach ($sections as $section) {
            foreach (($section['filters'])() as $field) {
                $group = static::aliasGroupOf($field->getName());

                if ($group !== null) {
                    if (in_array($group, $shownGroups, true)) {
                        continue;
                    }

                    $shownGroups[] = $group;
                }

                $extraFields[] = $field;
            }
        }

        return $form->schema([
            DashboardFilters::make([
                // Dates come from the period bar only (user, 2026-11-25).
                ...DashboardDateRange::keys('start_date', 'end_date'),

                Select::make('product_id')
                    ->label(__('invoices::filament/pages/overview.filters.product'))
                    ->options(fn () => Product::pluck('name', 'id')->toArray())
                    ->multiple()
                    ->searchable()
                    ->placeholder(__('invoices::filament/pages/overview.filters.all-products'))
                    ->live(),

                Select::make('category_id')
                    ->label(__('invoices::filament/pages/overview.filters.category'))
                    ->options(fn () => Category::pluck('name', 'id')->toArray())
                    ->multiple()
                    ->searchable()
                    ->placeholder(__('invoices::filament/pages/overview.filters.all-categories'))
                    ->live(),

                ...$extraFields,
            ], showUsd: true),
        ]);
    }

    /**
     * Sections are tabs above the filters, not a filter (user, 2026-11-12,
     * matching the Accounting overview's journal tabs). One section or all;
     * the value stays a list in filters['sections'], so old dashboard links
     * (?section=) and getWidgets() are unchanged.
     *
     * Under the tabs, the shared period and filters row
     * (HasDashboardFilterBar, user 2026-11-25).
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('invoices::filament.pages.overview-sections')
                ->viewData(function (): array {
                    $visible = OverviewRegistry::visible();

                    // Each tab names the modules inside it, as in the
                    // approved mockup (DB-10, 2026-12-13).
                    return [
                        'groups' => array_map(fn (array $keys): array => [
                            'label'   => __('invoices::filament/pages/overview.groups.'.OverviewRegistry::groupOf($keys[0])),
                            'modules' => array_map(fn (string $key): array => [
                                'label'  => ($visible[$key]['label'])(),
                                'colour' => OverviewBoard::MODULE_COLOURS[$key] ?? '#94a3b8',
                            ], $keys),
                        ], OverviewRegistry::groups()),
                        'active' => $this->activeGroup(),
                        // One section only: its page is the whole Overview, no tabs.
                        'show'   => count($visible) > 1,
                    ];
                }),
            $this->getFiltersFormContentComponent(),
            $this->getWidgetsContentComponent(),
            View::make('invoices::filament.pages.overview-more')
                ->viewData(function (): array {
                    $sections = OverviewRegistry::visible();
                    $chosen = array_values(array_intersect((array) ($this->filters['sections'] ?? []), array_keys($sections)));
                    $more = 0;

                    foreach ($chosen as $key) {
                        $more += count(array_diff($sections[$key]['widgets'], [OverviewCashFlowChart::class]));
                    }

                    return [
                        'show'    => $chosen !== [] && $more > 0 && static::summarises($chosen),
                        'more'    => $more,
                        'showAll' => $this->showAll,
                    ];
                }),
        ]);
    }

    /** The open tab: the group of the chosen sections, or null for All. */
    public function activeGroup(): ?string
    {
        $first = ((array) ($this->filters['sections'] ?? []))[0] ?? null;

        return is_string($first) ? OverviewRegistry::groupOf($first) : null;
    }

    /**
     * Open a tab (DB-10). Only a group this user has a visible section in,
     * and only those sections; anything else means "All".
     */
    public function selectGroup(?string $group = null): void
    {
        $this->filters['sections'] = OverviewRegistry::groups()[$group ?? ''] ?? [];

        // Each tab opens on its board; the full set is asked for per tab.
        $this->showAll = false;
    }

    /** Kept for links and callers that still name one section: opens its group. */
    public function selectSection(?string $section = null): void
    {
        $this->selectGroup($section === null ? null : OverviewRegistry::groupOf($section));
    }

    /**
     * On phones only "At a glance" shows (user, 2026-11-11: the scroll was
     * too long; show what is needed). This button reveals the charts,
     * detailed stats and lists. Hidden on wider screens, where everything
     * shows (topbar CSS, `.dashboard-lists-toggle`).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('toggleLists')
                ->label(__('support::filament/dashboard.show-details'))
                ->icon('heroicon-o-chart-bar')
                ->color('gray')
                ->extraAttributes(['class' => 'dashboard-lists-toggle'])
                ->alpineClickHandler("document.querySelectorAll('[data-dashboard-widgets]').forEach(el => el.classList.toggle('dashboard-show-lists'))"),
        ];
    }

    /**
     * Three charts across on wide screens (user, 2026-11-11: "Monthly Sales
     * is too big"). Full-width widgets (At a glance, stat blocks, lists) still
     * span the row.
     *
     * @return int|array<string, int>
     */
    public function getColumns(): int|array
    {
        // A section laid out on six columns (DB-4: breakdowns three to a row,
        // lists two to a row) gets them only while its own tab is open.
        // On a group tab (DB-10) only when every section in it is laid out
        // on six, so no section's widgets come out at a sixth of the width.
        $sections = OverviewRegistry::visible();
        $chosen = array_values(array_intersect((array) ($this->filters['sections'] ?? []), array_keys($sections)));

        if ($chosen !== [] && collect($chosen)->every(fn (string $key): bool => ($sections[$key]['columns'] ?? 3) === 6)) {
            return ['md' => 2, 'xl' => 6];
        }

        return ['md' => 2, 'xl' => 3];
    }

    public function getWidgetsContentComponent(): Component
    {
        return parent::getWidgetsContentComponent()
            ->extraAttributes([
                'data-dashboard-widgets' => 'true',
                // Phone CSS hides everything but "At a glance" only on this
                // page, which has the Show details button to bring it back.
                'data-overview'          => 'true',
                'wire:loading.class'     => 'dashboard-widgets--loading',
                'wire:target'            => 'filters',
            ]);
    }

    /**
     * Most relevant first (user, 2026-11-11): the combined "At a glance"
     * figures, then every chosen section's charts, then their detailed stat
     * cards, then their lists. Grouped by kind across sections rather than
     * section by section, so the first screen shows all parts at once. Each
     * widget still applies its own canView().
     */
    public function getWidgets(): array
    {
        $sections = OverviewRegistry::visible();
        $chosen = array_values(array_intersect((array) ($this->filters['sections'] ?? []), array_keys($sections)));

        // "All" is a summary, not every module's charts stacked (user,
        // 2026-11-13, after Dribbble finance dashboards): the headline cards
        // with their trends, one money in/out chart, and Needs attention.
        // The module tabs keep the full sets. This also keeps a filter change
        // well under Livewire's per-request component limit: All used to
        // send 23 widgets in one update (Sentry DEKAERP-16).
        if ($chosen === [] && count($sections) > 1) {
            // Rebuilt from the approved mockup (2026-11-13): one board with a
            // panel per module (Sales, money in and out, Purchases, Needs
            // attention, Invoices), then every other module's key items. Two
            // Livewire components (plus the chart inside the board) instead
            // of 23. Only modules the company has and the user may see.
            return [
                OverviewBoard::class,
                OverviewModuleCards::class,
            ];
        }

        // A group tab with summary figures opens on its board alone, as in the
        // approved mockup (DB-10 refinement, 2026-12-13: production showed the
        // board and then every module widget, 20 and more, which is not the
        // page the user approved). The modules' own charts and lists stay one
        // click away (showAll), and are not rendered or queried until then.
        // A tab with nothing to summarise keeps "At a glance" and its widgets.
        if ($chosen !== [] && ! $this->showAll && static::summarises($chosen)) {
            return [OverviewBoard::class];
        }

        $charts = $stats = $tables = [];

        foreach ($sections as $key => $section) {
            if ($chosen !== [] && ! in_array($key, $chosen, true)) {
                continue;
            }

            foreach ($section['widgets'] as $widget) {
                match (true) {
                    is_subclass_of($widget, TableWidget::class)         => $tables[] = $widget,
                    is_subclass_of($widget, StatsOverviewWidget::class) => $stats[] = $widget,
                    default                                             => $charts[] = $widget,
                };
            }
        }

        // A group tab holding Sales, Purchases or Invoices leads with their
        // board, limited to the group (DB-10, approved mockup: the quote to
        // order meter and the Invoices & bills block). The board already
        // holds those sections' headline figures and the money in and out
        // chart, so neither is repeated below it.
        if ($chosen !== [] && static::summarises($chosen)) {
            $charts = array_values(array_filter($charts, fn (string $widget): bool => $widget !== OverviewCashFlowChart::class));

            return [OverviewBoard::class, ...$charts, ...$stats, ...$tables];
        }

        return [OverviewHeadlineWidget::class, ...$charts, ...$stats, ...$tables];
    }

    /**
     * Whether the board has something for these sections: a panel (Sales,
     * Purchases, Invoices) or a module card in DashboardCardRegistry.
     *
     * @param  list<string>  $sections
     */
    public static function summarises(array $sections): bool
    {
        foreach ($sections as $key) {
            if (in_array($key, OverviewBoard::SECTIONS, true) || DashboardCardRegistry::has($key)) {
                return true;
            }
        }

        return false;
    }

    /** "Show every chart and list" under a group tab's board. */
    public function toggleAll(): void
    {
        $this->showAll = ! $this->showAll;
    }
}
