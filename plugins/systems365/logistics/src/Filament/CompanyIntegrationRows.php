<?php

namespace Systems365\Logistics\Filament;

use Illuminate\Support\Facades\Schema;
use Systems365\Logistics\Enums\RoutingSource;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Support\Filament\Clusters\Settings\Support\CompanyIntegrations;

/**
 * Each company's route-planning service on Settings › Integrations (owner,
 * 2026-12-16). Only companies that chose a map service are listed (typed
 * kilometres are no connection). The address and any key stay on the
 * company's Logistics settings; nothing records a passed test, so the row
 * says Working with no time.
 */
class CompanyIntegrationRows
{
    public static function register(): void
    {
        CompanyIntegrations::register('logistics.routing', static fn (): array => static::rows());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function rows(): array
    {
        // The provider boots where Logistics is not installed.
        if (! Schema::hasTable('logistics_company_settings')) {
            return [];
        }

        // Past the company scope and the casts, as in Fleet's rows.
        return CompanySetting::withoutGlobalScopes()
            ->whereNotNull('routing_provider')
            ->where('routing_provider', '!=', RoutingSource::MANUAL->value)
            ->toBase()
            ->get(['company_id', 'routing_provider'])
            ->map(fn (object $setting): array => [
                'company_id'    => (int) $setting->company_id,
                'service'       => 'routing',
                'service_label' => __('logistics::company-integrations.routing.service'),
                'provider'      => RoutingSource::tryFrom((string) $setting->routing_provider)?->getLabel() ?? (string) $setting->routing_provider,
                'set_where'     => __('logistics::company-integrations.routing.set-where'),
                'status'        => CompanyIntegrations::WORKING,
                'checked_at'    => null,
            ])
            ->values()
            ->all();
    }
}
