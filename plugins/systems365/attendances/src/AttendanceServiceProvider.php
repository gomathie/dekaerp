<?php

namespace Systems365\Attendance;

use Filament\Panel;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Systems365\Attendance\Console\Commands\AutoCheckOutAttendances;
use Systems365\Attendance\Filament\AttendanceBannerContribution;
use Systems365\Attendance\Livewire\ClockButton;
use Systems365\Attendance\Models\Attendance;
use Systems365\Attendance\Policies\AttendancePolicy;
use Systems365\Attendance\Services\AttendanceService;
use Systems365\Attendance\Services\CompanyProvisioner;
use Systems365\Attendance\Support\AttendanceAccess;
use Systems365\Attendance\Support\UninstallGuard;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\ScheduledWork;

class AttendanceServiceProvider extends PackageServiceProvider
{
    public static string $name = 'attendances';

    public static string $viewNamespace = 'attendances';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasTranslations()
            ->hasConfigFile('attendances')
            ->hasMigrations([
                '2026_11_11_000001_create_attendances_company_settings_table',
                '2026_11_11_000002_create_attendances_attendances_table',
                '2026_11_11_000003_create_attendances_corrections_table',
            ])
            ->runsMigrations()
            ->hasDependencies(['employees'])
            // Registered 2026-11-12 (Sentry DEKAERP-14): the scheduler below
            // ran attendances:auto-check-out every 15 minutes, but the command
            // was never registered, so forgotten check-outs were never closed.
            ->hasCommand(AutoCheckOutAttendances::class)
            ->hasSeeder('Systems365\\Attendance\\Database\\Seeders\\DatabaseSeeder')
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->installDependencies()
                    ->runsMigrations()
                    ->runsSeeders();
            })
            ->hasUninstallCommand(function (UninstallCommand $command): void {
                $command
                    ->startWith(function (): void {
                        UninstallGuard::ensureSafe();
                    })
                    ->endWith(function (): void {
                        AttendanceAccess::flush();
                    });
            })
            ->icon('attendance');
    }

    public function packageBooted(): void
    {
        Gate::policy(Attendance::class, AttendancePolicy::class);

        // Keyed registry entries, so a second boot replaces rather than duplicates.
        AttendanceBannerContribution::register();

        if ($this->app->bound('attendances.company_provisioning_registered')) {
            return;
        }

        // A static flag survives test application rebuilds while Eloquent's
        // event dispatcher does not, leaving later applications unprovisioned.
        $this->app->instance('attendances.company_provisioning_registered', true);

        Company::created(function (Company $company): void {
            // Provision only after the global install; the default-off row is
            // infrastructure and does not grant attendance to the new company.
            if (! Package::isPluginInstalled(static::$name) || ! Schema::hasTable('attendances_company_settings')) {
                return;
            }

            app(CompanyProvisioner::class)->provision($company);
        });
    }

    public function packageRegistered(): void
    {
        $this->app->scoped(AttendanceAccess::class);

        Livewire::component('attendance-clock', ClockButton::class);

        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(AttendancePlugin::make());
        });

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('attendances:auto-check-out')
                ->everyFifteenMinutes()
                ->withoutOverlapping()
                ->when(fn (): bool => Package::isPluginInstalled(static::$name)
                    && ScheduledWork::waiting(fn (): bool => app(AttendanceService::class)->hasOpenRows()));
        });
    }
}
