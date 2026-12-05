<?php

namespace Systems365\Purchase\Filament\Admin\Pages;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Systems365\Invoice\Filament\Pages\Overview;
use Systems365\Partner\Models\Partner;
use Systems365\Product\Models\Category;
use Systems365\Product\Models\Product;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Filament\Admin\Widgets\PurchaseTrendWidget;
use Systems365\Purchase\Filament\Admin\Widgets\TopOrdersWidget;
use Systems365\Purchase\Filament\Admin\Widgets\TopPurchasedProductsWidget;
use Systems365\Purchase\Filament\Admin\Widgets\TopRfqsWidget;
use Systems365\Purchase\Filament\Admin\Widgets\TopVendorsWidget;
use Systems365\Purchase\Filament\Admin\Widgets\VendorSpendChart;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Support\PurchasesAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\NavigationGroup;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Filament\Concerns\HasDashboardFilterBar;
use Systems365\Support\Filament\DashboardAccess;
use Systems365\Support\Filament\Forms\Components\DashboardDateRange;
use Systems365\Support\Filament\Forms\Components\DashboardFilters;
use Systems365\Support\Models\Country;

class Purchases extends BaseDashboard
{
    use BaseDashboard\Concerns\HasFiltersForm;
    use ChecksPagePermission;
    use HasDashboardFilterBar;
    use HasPageShield;

    protected static string $routePath = 'purchase';

    /**
     * The name PermissionManager generates for this page (plugin key
     * "purchase" from the namespace). Pinned by PurchaseDashboardTest against
     * FilamentShield::getPages().
     */
    protected static function getPagePermission(): ?string
    {
        return 'page_purchase_purchases';
    }

    /**
     * Module switch (SAAS-05) plus the page permission. This replaces
     * HasPageShield::canAccess(), so the permission half must be checked here
     * (ChecksPagePermission explains why).
     */
    public static function canAccess(): bool
    {
        return PurchasesAccess::enabledForCurrent()
            && static::hasPagePermission()
            // The user's dashboard switch (user, 2026-11-20).
            && DashboardAccess::mayViewMoney();
    }

    /**
     * Replaced in the menu by the combined Overview (user, 2026-11-11). The
     * page stays so old links work: it opens the Overview with the Purchases
     * section chosen. Its permission still decides that section.
     */
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function mount(): void
    {
        $this->redirect(Overview::getUrl(['section' => 'purchases']));
    }

    public static function getNavigationLabel(): string
    {
        return __('purchases::filament/admin/pages/dashboard.navigation.title');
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
        return $form->schema([
            DashboardFilters::make([
                // Dates come from the period bar only (user, 2026-11-25).
                ...DashboardDateRange::keys('start_date', 'end_date'),

                Select::make('product_id')
                    ->label(__('purchases::filament/admin/pages/dashboard.filters.product'))
                    ->options(fn () => Product::pluck('name', 'id')->toArray())
                    ->multiple()
                    ->searchable()
                    ->placeholder(__('purchases::filament/admin/pages/dashboard.filters.all-products'))
                    ->live(),

                Select::make('category_id')
                    ->label(__('purchases::filament/admin/pages/dashboard.filters.category'))
                    ->options(fn () => Category::pluck('name', 'id')->toArray())
                    ->multiple()
                    ->searchable()
                    ->placeholder(__('purchases::filament/admin/pages/dashboard.filters.all-categories'))
                    ->live(),

                ...static::sectionFilterFields(),
            ], showUsd: true),
        ]);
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

    public function getWidgets(): array
    {
        return static::sectionWidgets();
    }

    /**
     * The filters only Purchases has. Also shown on the Overview page when
     * the Purchases section alone is chosen, so both pages build them here.
     *
     * @return array<int, Select>
     */
    public static function sectionFilterFields(): array
    {
        return [
            Select::make('country_id')
                ->label(__('purchases::filament/admin/pages/dashboard.filters.country'))
                ->options(fn () => Country::pluck('name', 'id')->toArray())
                ->multiple()
                ->searchable()
                ->placeholder(__('purchases::filament/admin/pages/dashboard.filters.all-countries'))
                ->live(),

            Select::make('partner_id')
                ->label(__('purchases::filament/admin/pages/dashboard.filters.vendor'))
                ->options(fn () => Partner::where('supplier_rank', '>', 0)->pluck('name', 'id')->toArray())
                ->multiple()
                ->searchable()
                ->placeholder(__('purchases::filament/admin/pages/dashboard.filters.all-vendors'))
                ->live(),

            // Only buyers on this company's orders: Order is company-scoped,
            // so other tenants' staff never appear.
            Select::make('buyer_id')
                ->label(__('purchases::filament/admin/pages/dashboard.filters.buyer'))
                ->options(fn () => User::whereIn('id', Order::distinct()->pluck('user_id')->filter())
                    ->pluck('name', 'id')
                    ->toArray())
                ->multiple()
                ->searchable()
                ->placeholder(__('purchases::filament/admin/pages/dashboard.filters.all-buyers'))
                ->live(),

            Select::make('state')
                ->label(__('purchases::filament/admin/pages/dashboard.filters.state'))
                ->options(OrderState::options())
                ->multiple()
                ->searchable()
                ->placeholder(__('purchases::filament/admin/pages/dashboard.filters.all-states'))
                ->live(),
        ];
    }

    /**
     * The widgets this dashboard shows, also used by its Overview section.
     *
     * @return list<class-string>
     */
    public static function sectionWidgets(): array
    {
        // DB-4 (approved mockup, 2026-11-23): the headline widget carries
        // the key figures (Confirmed orders through PurchaseStatsWidget,
        // which keeps its permission), then the trend beside vendor spend,
        // then the lists two to a row.
        return [
            PurchaseTrendWidget::class,
            VendorSpendChart::class,
            TopOrdersWidget::class,
            TopRfqsWidget::class,
            TopPurchasedProductsWidget::class,
            TopVendorsWidget::class,
        ];
    }
}
