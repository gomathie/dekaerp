<?php

namespace Systems365\Fleet\Filament;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Systems365\Fleet\Enums\TelematicsProvider;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Models\TelematicsRun;
use Systems365\Support\Filament\Clusters\Settings\Support\CompanyIntegrations;

/**
 * Each company's GPS platform on Settings › Integrations (owner,
 * 2026-12-16), judged by its latest sync run. Status and time only: a run's
 * error reason is a code shown on the company's own Fleet settings page.
 */
class CompanyIntegrationRows
{
    public static function register(): void
    {
        CompanyIntegrations::register('fleet.telematics', static fn (): array => static::rows());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function rows(): array
    {
        // The provider boots where Fleet is not installed.
        if (! Schema::hasTable('fleet_company_settings') || ! Schema::hasTable('fleet_telematics_runs')) {
            return [];
        }

        // Past the company scope (the page lists every client) and the casts,
        // so a provider value no longer offered cannot break the list.
        $settings = CompanySetting::withoutGlobalScopes()
            ->whereNotNull('telematics_provider')
            ->toBase()
            ->get(['company_id', 'telematics_provider']);

        if ($settings->isEmpty()) {
            return [];
        }

        $latestRuns = TelematicsRun::withoutGlobalScopes()
            ->whereIn('id', TelematicsRun::withoutGlobalScopes()
                ->whereIn('company_id', $settings->pluck('company_id'))
                ->selectRaw('max(id)')
                ->groupBy('company_id'))
            ->toBase()
            ->get(['company_id', 'status', 'started_at', 'finished_at'])
            ->keyBy('company_id');

        return $settings
            ->map(function (object $setting) use ($latestRuns): array {
                $run = $latestRuns->get($setting->company_id);

                return [
                    'company_id'    => (int) $setting->company_id,
                    'service'       => 'gps',
                    'service_label' => __('fleet::company-integrations.gps.service'),
                    'provider'      => TelematicsProvider::tryFrom((string) $setting->telematics_provider)?->getLabel() ?? (string) $setting->telematics_provider,
                    'set_where'     => __('fleet::company-integrations.gps.set-where'),
                    'status'        => match ($run?->status) {
                        TelematicsRun::STATUS_FAILED => CompanyIntegrations::FAILING,
                        null                         => CompanyIntegrations::WAITING,
                        default                      => CompanyIntegrations::WORKING,
                    },
                    'checked_at' => $run ? Carbon::parse($run->finished_at ?? $run->started_at) : null,
                ];
            })
            ->values()
            ->all();
    }
}
