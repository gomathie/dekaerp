<?php

namespace Systems365\TimeOff\Filament\Pages;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Enums\NavigationGroup;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\TimeOff\Filament\Widgets\OverviewCalendarWidget;

class Overview extends BaseDashboard
{
    use ChecksPagePermission;
    use HasPageShield;

    protected static string $routePath = 'time-off';

    protected static ?string $slug = 'time-off-overview';

    public static function getRouteName(?Panel $panel = null): string
    {
        return 'filament.admin.pages.time-off-overview';
    }

    protected static ?int $navigationSort = 2;

    protected static function getPagePermission(): ?string
    {
        return 'page_time_off_overview';
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public function getTitle(): string
    {
        return __('time-off::filament/pages/overview.navigation.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('time-off::filament/pages/overview.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::TimeOff;
    }

    public function getWidgets(): array
    {
        return [
            OverviewCalendarWidget::class,
        ];
    }

    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('time-off')
            && static::hasPagePermission();
    }
}
