<?php

namespace Systems365\Attendance\Filament;

use Illuminate\Support\Facades\Blade;
use Systems365\Attendance\Support\AttendanceAccess;
use Systems365\Employee\Models\Employee;
use Systems365\PluginManager\Package;
use Systems365\Support\Filament\Contributions\DashboardBannerRegistry;
use Systems365\Support\Services\CompanyContext;

/**
 * Attendance's part of the dashboard welcome banner.
 *
 * `support` owns the banner and must not reference this plugin, so the clock
 * control and the work location are contributed through the banner registry.
 * The key is stable, which makes a repeated `packageBooted()` a replacement
 * rather than a second copy.
 */
class AttendanceBannerContribution
{
    public const SECTION = 'attendances.clock';

    public static function register(): void
    {
        DashboardBannerRegistry::section(static::SECTION, function (): string {
            if (! static::isAvailable() || ! static::appliesToViewer()) {
                return '';
            }

            return Blade::render("@livewire('attendance-clock')");
        });

        DashboardBannerRegistry::location(fn (): ?string => static::isAvailable() ? static::workLocation() : null);
    }

    /**
     * Checked per request, inside the banner closures (2026-11-12). The
     * provider boots whether or not the plugin is installed, so these closures
     * ran on every dashboard and queried employees_employees even where that
     * table did not exist - one missing table took down every dashboard's
     * banner. Not in register(): installing or uninstalling changes the answer
     * while the application is running.
     */
    public static function isAvailable(): bool
    {
        return Package::isPluginInstalled('attendances')
            && Package::isPluginInstalled('employees');
    }

    /**
     * The control is drawn only where it can actually be used: attendance
     * switched on for the company being worked in and an employee record there.
     */
    public static function appliesToViewer(): bool
    {
        $user = filament()->auth()->user();
        $companyId = app(CompanyContext::class)->currentId();

        if (! $user || ! $companyId || ! AttendanceAccess::enabledFor($companyId)) {
            return false;
        }

        return Employee::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('company_id', $companyId)
            ->exists();
    }

    protected static function workLocation(): ?string
    {
        $user = filament()->auth()->user();
        $companyId = app(CompanyContext::class)->currentId();

        if (! $user || ! $companyId) {
            return null;
        }

        $employee = Employee::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('company_id', $companyId)
            ->first();

        // Shown to the person themselves, never to a manager.
        return $employee?->workLocation?->name;
    }
}
