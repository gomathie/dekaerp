<?php

namespace Systems365\Recruitment;

use Filament\Panel;
use Systems365\Chatter\Services\ChatterCleanupService;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\Recruitment\Filament\Pages\Recruitments as RecruitmentDashboard;
use Systems365\Recruitment\Models\Applicant;
use Systems365\Recruitment\Models\Candidate;
use Systems365\Support\Filament\Contributions\DashboardCardRegistry;

class RecruitmentServiceProvider extends PackageServiceProvider
{
    public static string $name = 'recruitments';

    public static string $viewNamespace = 'recruitments';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasTranslations()
            ->hasMigrations([
                '2025_01_06_133002_create_recruitments_stages_table',
                '2025_01_07_053021_create_recruitments_stages_jobs_table',
                '2025_01_09_071817_create_recruitments_degrees_table',
                '2025_01_09_082748_create_recruitments_refuse_reasons_table',
                '2025_01_09_095909_create_recruitments_applicant_categories_table',
                '2025_01_09_125852_create_recruitments_candidates_table',
                '2025_01_10_045048_create_recruitments_candidate_applicant_categories_table',
                '2025_01_10_082944_create_recruitments_candidate_skills_table',
                '2025_01_10_115422_create_recruitments_applicants_table',
                '2025_01_13_072547_create_recruitments_applicant_interviewers_table',
                '2025_01_13_075926_create_recruitments_applicant_applicant_categories_table',
                '2025_01_14_080159_add_is_default_column_stages_table',
                '2025_01_14_143102_add_columns_to_employees_job_positions_table',
                '2025_01_16_081327_create_recruitments_job_position_interviewers_table',
            ])
            ->runsMigrations()
            ->hasDependencies([
                'employees',
            ])
            ->hasSeeder('Systems365\\Recruitment\\Database\Seeders\\DatabaseSeeder')
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->installDependencies()
                    ->runsMigrations()
                    ->runsSeeders();
            })
            ->hasUninstallCommand(function (UninstallCommand $command) {
                $command->endWith(function () {
                    ChatterCleanupService::purgeForModels([Applicant::class, Candidate::class]);
                });
            })
            ->icon('recruitments');
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(RecruitmentPlugin::make());
        });
    }

    public function packageBooted(): void
    {
        // The Recruitment card on the Overview (2026-11-13). Keyed: re-booting replaces it.
        DashboardCardRegistry::card(
            'recruitment',
            fn (): bool  => Filament\OverviewCard::visible(),
            fn (): array => Filament\OverviewCard::data(),
            sort: 30,
        );

        // A Recruitment tab on the Overview (user, 2026-11-14), only when
        // Invoices, which owns the Overview, is installed.
        if (class_exists(OverviewRegistry::class)) {
            OverviewRegistry::register(
                'recruitment',
                fn (): string => __('recruitments::filament/pages/recruitment.navigation.title'),
                RecruitmentDashboard::sectionWidgets(),
                fn (): array => [],
                fn (): bool  => RecruitmentDashboard::canAccess(),
                sort: 60,
            );
        }
    }
}
