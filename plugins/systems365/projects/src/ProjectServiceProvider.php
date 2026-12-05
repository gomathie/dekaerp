<?php

namespace Systems365\Project;

use Filament\Panel;
use Systems365\Chatter\Services\ChatterCleanupService;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\Project\Filament\Pages\Dashboard as ProjectDashboard;
use Systems365\Project\Models\Project;
use Systems365\Project\Models\Task;
use Systems365\Support\Filament\Contributions\DashboardCardRegistry;

class ProjectServiceProvider extends PackageServiceProvider
{
    public static string $name = 'projects';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasRoute('api')
            ->hasTranslations()
            ->hasMigrations([
                '2024_12_12_074920_create_projects_project_stages_table',
                '2024_12_12_074929_create_projects_projects_table',
                '2024_12_12_074930_create_projects_milestones_table',
                '2024_12_12_100227_create_projects_user_project_favorites_table',
                '2024_12_12_100230_create_projects_tags_table',
                '2024_12_12_100232_create_projects_project_tag_table',
                '2024_12_12_101340_create_projects_task_stages_table',
                '2024_12_12_101344_create_projects_tasks_table',
                '2024_12_12_101350_create_projects_task_users_table',
                '2024_12_12_101352_create_projects_task_tag_table',
                '2024_12_18_145142_add_columns_to_analytic_records_table',
                '2025_09_24_062711_remove_tags_column_from_projects_tasks_table',
            ])
            ->runsMigrations()
            ->hasSettings([
                '2024_12_16_094021_create_project_task_settings',
                '2024_12_16_094021_create_project_time_settings',
            ])
            ->runsSettings()
            ->hasSeeder('Systems365\\Project\\Database\Seeders\\DatabaseSeeder')
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->runsMigrations()
                    ->runsSeeders();
            })
            ->hasUninstallCommand(function (UninstallCommand $command) {
                $command->endWith(function () {
                    ChatterCleanupService::purgeForModels([Project::class, Task::class]);
                });
            })
            ->icon('projects');
    }

    public function packageBooted(): void
    {
        // The Projects card on the Overview (2026-11-13). Keyed: re-booting replaces it.
        DashboardCardRegistry::card(
            'projects',
            fn (): bool  => Filament\OverviewCard::visible(),
            fn (): array => Filament\OverviewCard::data(),
            sort: 20,
        );

        // A Projects tab on the Overview, next to Accounting and Inventory
        // (user, 2026-11-14). Invoices owns the Overview and Projects does not
        // depend on it, so only when it is installed.
        if (class_exists(OverviewRegistry::class)) {
            OverviewRegistry::register(
                'projects',
                fn (): string => __('projects::filament/pages/dashboard.navigation.title'),
                ProjectDashboard::sectionWidgets(),
                fn (): array => [],
                fn (): bool  => ProjectDashboard::canAccess(),
                sort: 50,
            );
        }
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(ProjectPlugin::make());
        });
    }
}
