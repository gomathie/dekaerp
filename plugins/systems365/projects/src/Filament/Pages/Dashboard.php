<?php

namespace Systems365\Project\Filament\Pages;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Panel;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Systems365\Invoice\Filament\Pages\Overview;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Project\Filament\Widgets\StatsOverviewWidget;
use Systems365\Project\Filament\Widgets\TaskByStageChart;
use Systems365\Project\Filament\Widgets\TaskByStateChart;
use Systems365\Project\Filament\Widgets\TopAssigneesWidget;
use Systems365\Project\Filament\Widgets\TopProjectsWidget;
use Systems365\Project\Models\Project;
use Systems365\Project\Models\Tag;
use Systems365\Support\Enums\NavigationGroup;
use Systems365\Support\Filament\CompanyMembers;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Filament\Concerns\HasDashboardFilterBar;
use Systems365\Support\Filament\DashboardAccess;
use Systems365\Support\Filament\Forms\Components\DashboardDateRange;
use Systems365\Support\Filament\Forms\Components\DashboardFilters;

class Dashboard extends BaseDashboard
{
    use BaseDashboard\Concerns\HasFiltersForm;
    use ChecksPagePermission;
    use HasDashboardFilterBar;
    use HasPageShield;

    protected static string $routePath = 'project';

    protected static ?string $slug = 'project-dashboard';

    public static function getRouteName(?Panel $panel = null): string
    {
        return 'filament.admin.pages.project-dashboard';
    }

    protected static function getPagePermission(): ?string
    {
        return 'page_project_dashboard';
    }

    public static function getNavigationLabel(): string
    {
        return __('projects::filament/pages/dashboard.navigation.title');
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
                    Select::make('selectedProjects')
                        ->label(__('projects::filament/pages/dashboard.filters-form.project'))
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->options(fn () => Project::pluck('name', 'id'))
                        ->reactive(),
                    Select::make('selectedAssignees')
                        ->label(__('projects::filament/pages/dashboard.filters-form.assignees'))
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->options(fn () => CompanyMembers::options())
                        ->reactive(),
                    Select::make('selectedTags')
                        ->label(__('projects::filament/pages/dashboard.filters-form.tags'))
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->options(fn () => Tag::pluck('name', 'id'))
                        ->reactive(),
                    Select::make('selectedPartners')
                        ->label(__('projects::filament/pages/dashboard.filters-form.customer'))
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->options(fn () => Partner::pluck('name', 'id'))
                        ->reactive(),
                    // Dates come from the period bar only (user, 2026-11-25).
                    ...DashboardDateRange::keys(),
                ]),
            ]);
    }

    /** Projects' widgets read the older startDate / endDate keys. */
    protected function dashboardPeriodKeys(): array
    {
        return ['startDate', 'endDate'];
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
     * The Projects tab of the combined Overview (user, 2026-11-14: Projects,
     * Logistics and Recruitment join Accounting and Inventory there instead
     * of being separate top-bar dashboards).
     *
     * @return list<class-string>
     */
    public static function sectionWidgets(): array
    {
        return [
            StatsOverviewWidget::class,
            TaskByStageChart::class,
            TaskByStateChart::class,
            TopAssigneesWidget::class,
            TopProjectsWidget::class,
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
            $this->redirect(Overview::getUrl(['section' => 'projects']));
        }
    }

    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('projects')
            && static::hasPagePermission()
            // The user's dashboard switch (user, 2026-11-20).
            && DashboardAccess::mayViewDashboards();
    }
}
