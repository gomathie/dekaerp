<?php

namespace Systems365\Logistics\Filament\Pages;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;
use Systems365\Invoice\Filament\Pages\Overview;
use Systems365\Logistics\Filament\Widgets\FleetStatsWidget;
use Systems365\Logistics\Filament\Widgets\ShipmentStatsWidget;
use Systems365\Logistics\Filament\Widgets\UnbilledRevenueWidget;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Support\Enums\NavigationGroup;
use Systems365\Support\Filament\DashboardAccess;

/**
 * The Logistics dashboard.
 *
 * Its own page rather than the panel's main dashboard: the widgets are
 * discovered by the plugin, so they also reach the main dashboard, but a
 * company that runs logistics wants them together and in one place.
 *
 * Access needs the page permission *and* the per-company switch. Each widget
 * repeats its own guard, so the page never has to decide which of them a given
 * user may see - the finance widget hides itself from anyone without
 * view_financials, here as everywhere else.
 */
class Dashboard extends BaseDashboard
{
    use HasPageShield;

    protected static string $routePath = 'logistics';

    protected static ?string $slug = 'logistics-dashboard';

    public static function getRouteName(?Panel $panel = null): string
    {
        return 'filament.admin.pages.logistics-dashboard';
    }

    protected static ?int $navigationSort = 10;

    protected static string $lang = 'logistics::filament/pages/dashboard';

    protected static function getPagePermission(): ?string
    {
        return 'page_logistics_dashboard';
    }

    /**
     * The page permission is checked here explicitly, not by delegating to
     * HasPageShield.
     *
     * A canAccess() defined on the class wins over the one the trait provides,
     * so `parent::canAccess()` here reaches Filament's Page::canAccess(), which
     * returns true - the Shield check would be skipped and the page would open
     * for anyone. Same shape as the UnbilledCharges page for the same reason.
     */
    public static function canAccess(): bool
    {
        return (auth()->user()?->can('page_logistics_dashboard') ?? false)
            && LogisticsAccess::enabledForCurrent()
            // The user's dashboard switch (user, 2026-11-20).
            && DashboardAccess::mayViewDashboards();
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Dashboard;
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        // Text only, like the other dashboard-bar entries (user, 2026-11-15).
        return null;
    }

    public function getTitle(): string
    {
        return __(static::$lang.'.title');
    }

    public function getWidgets(): array
    {
        return static::sectionWidgets();
    }

    /**
     * The Logistics tab of the combined Overview (user, 2026-11-14). Each
     * widget keeps its own guard, so the finance one still hides itself.
     *
     * @return list<class-string>
     */
    public static function sectionWidgets(): array
    {
        return [
            ShipmentStatsWidget::class,
            FleetStatsWidget::class,
            UnbilledRevenueWidget::class,
        ];
    }

    /** Out of the menu when the Overview exists; old links open its tab. */
    public static function shouldRegisterNavigation(): bool
    {
        return ! Overview::isAvailable();
    }

    public function mount(): void
    {
        if (Overview::isAvailable()) {
            $this->redirect(Overview::getUrl(['section' => 'logistics']));
        }
    }
}
