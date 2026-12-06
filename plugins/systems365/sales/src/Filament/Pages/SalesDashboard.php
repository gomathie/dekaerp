<?php

namespace Systems365\Sale\Filament\Pages;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Widgets\Widget;
use Illuminate\Contracts\Support\Htmlable;
use Systems365\Invoice\Filament\Pages\Overview;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Product\Models\Category;
use Systems365\Sale\Filament\Widgets\MonthlySalesChart;
use Systems365\Sale\Filament\Widgets\OrderActivityWidget;
use Systems365\Sale\Filament\Widgets\QuotationOutcomeChart;
use Systems365\Sale\Filament\Widgets\RevenueByCategoryChart;
use Systems365\Sale\Filament\Widgets\SalesPersonPerformanceChart;
use Systems365\Sale\Filament\Widgets\TopCustomersTable;
use Systems365\Sale\Filament\Widgets\TopProductsTable;
use Systems365\Sale\Filament\Widgets\TopQuotationsTable;
use Systems365\Sale\Filament\Widgets\TopSalesOrdersTable;
use Systems365\Sale\Models\Product;
use Systems365\Sale\Models\Team;
use Systems365\Support\Enums\NavigationGroup;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Filament\Concerns\HasDashboardFilterBar;
use Systems365\Support\Filament\Concerns\ListsCompanyMembers;
use Systems365\Support\Filament\DashboardAccess;
use Systems365\Support\Filament\Forms\Components\DashboardDateRange;
use Systems365\Support\Filament\Forms\Components\DashboardFilters;
use Systems365\Support\Models\Country;

class SalesDashboard extends BaseDashboard
{
    use BaseDashboard\Concerns\HasFiltersForm;
    use ChecksPagePermission;
    use HasDashboardFilterBar;
    use HasPageShield;
    use ListsCompanyMembers;

    protected static string $routePath = 'sales';

    /**
     * The name PermissionManager generates for this page (plugin key "sale"
     * from the namespace). Pinned by SalesDashboardTest against
     * FilamentShield::getPages().
     */
    protected static function getPagePermission(): ?string
    {
        return 'page_sale_sales_dashboard';
    }

    /**
     * Module switch (SAAS-05) plus the page permission. This replaces
     * HasPageShield::canAccess(), so the permission half must be checked here
     * (ChecksPagePermission explains why). Also decides the Sales section of
     * the combined Overview.
     */
    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('sales')
            && static::hasPagePermission()
            // The user's dashboard switch (user, 2026-11-20).
            && DashboardAccess::mayViewMoney();
    }

    /**
     * Replaced in the menu by the combined Overview (user, 2026-11-11). The
     * page stays so old links work: it opens the Overview with the Sales
     * section chosen.
     */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function mount(): void
    {
        $this->redirect(Overview::getUrl(['section' => 'sales']));
    }

    public static function getNavigationLabel(): string
    {
        return __('sales::filament/pages/sales-dashboard.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Dashboard;
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                DashboardFilters::make([
                    // Dates come from the period bar only (user, 2026-11-25).
                    ...DashboardDateRange::keys(),
                    Select::make('products')
                        ->label(__('sales::filament/pages/sales-dashboard.filters.products'))
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->options(fn () => Product::pluck('name', 'id')),
                    Select::make('categories')
                        ->label(__('sales::filament/pages/sales-dashboard.filters.categories'))
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->options(fn () => Category::pluck('name', 'id')),
                    ...static::sectionFilterFields(),
                ], showUsd: true),
            ]);
    }

    /** Sales' widgets read the older startDate / endDate keys. */
    protected function dashboardPeriodKeys(): array
    {
        return ['startDate', 'endDate'];
    }

    /**
     * The filters only Sales has. Also shown on the Overview page when the
     * Sales section alone is chosen, so both pages build them here.
     *
     * @return array<int, Select>
     */
    public static function sectionFilterFields(): array
    {
        return [
            Select::make('countries')
                ->label(__('sales::filament/pages/sales-dashboard.filters.countries'))
                ->multiple()
                ->searchable()
                ->preload()
                ->options(fn () => Country::pluck('name', 'id')),
            Select::make('teams')
                ->label(__('sales::filament/pages/sales-dashboard.filters.teams'))
                ->multiple()
                ->searchable()
                ->preload()
                ->options(fn () => Team::pluck('name', 'id')),
            Select::make('salesPersons')
                ->label(__('sales::filament/pages/sales-dashboard.filters.sales-persons'))
                ->multiple()
                ->searchable()
                ->preload()
                ->options(fn () => static::companyMemberOptions()),
        ];
    }

    public function getWidgetsContentComponent(): Component
    {
        return parent::getWidgetsContentComponent()
            ->extraAttributes([
                'data-dashboard-widgets' => 'true',
                'wire:loading.class'     => 'dashboard-widgets--loading',
                'wire:target'            => 'filters',
            ]);
    }

    /**
     * @return array<class-string<Widget>>
     */
    public function getWidgets(): array
    {
        return static::sectionWidgets();
    }

    /**
     * The widgets this dashboard shows, also used by its Overview section.
     *
     * @return list<class-string<Widget>>
     */
    public static function sectionWidgets(): array
    {
        // DB-4 (approved mockup, 2026-11-23): the headline widget carries
        // the key figures (it reads Sales and Average sale through
        // SaleStatsOverview, which keeps its permission), then the monthly
        // chart, three breakdowns and the lists two to a row.
        return [
            MonthlySalesChart::class,
            RevenueByCategoryChart::class,
            SalesPersonPerformanceChart::class,
            QuotationOutcomeChart::class,
            // DB-9 (2026-11-24): where the period's orders are now.
            OrderActivityWidget::class,
            TopProductsTable::class,
            TopCustomersTable::class,
            TopSalesOrdersTable::class,
            TopQuotationsTable::class,
        ];
    }
}
