<?php

namespace Systems365\Fleet\Support;

use Illuminate\Support\Facades\Schema;
use Systems365\Fleet\Exceptions\FleetNotEnabledException;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Models\Scopes\CompanyScope;
use Systems365\Support\Services\CompanyContext;

/**
 * The per-company Fleet switch: the company's grant (company_plugin) and its
 * own switch (fleet_company_settings), both required. Checked by the
 * policies and by every service that writes fleet records, because the
 * super-admin Gate::before skips policies.
 *
 * Bound as a scoped singleton (FleetServiceProvider): the flags live for one
 * request or queued job.
 */
class FleetAccess
{
    public const PLUGIN = 'fleet';

    /**
     * @var array<int, bool>|null
     */
    protected ?array $enabled = null;

    public static function enabledFor(?int $companyId): bool
    {
        if (! $companyId || ! PluginEntitlement::enabledForCompany(static::PLUGIN, $companyId)) {
            return false;
        }

        return app(static::class)->flags()[$companyId] ?? false;
    }

    /**
     * True when one of the user's active companies has Fleet on.
     */
    public static function enabledForCurrent(): bool
    {
        $context = app(CompanyContext::class);

        $ids = $context->activeIds();

        if ($ids === [] && $context->currentId()) {
            $ids = [$context->currentId()];
        }

        foreach ($ids as $id) {
            if (static::enabledFor((int) $id)) {
                return true;
            }
        }

        return false;
    }

    public static function ensureEnabled(?int $companyId): void
    {
        if (! static::enabledFor($companyId)) {
            throw FleetNotEnabledException::forCompany($companyId);
        }
    }

    /**
     * @return array<int, int>
     */
    public static function enabledCompanyIds(): array
    {
        return array_values(array_filter(
            array_keys(array_filter(app(static::class)->flags())),
            fn (int $id): bool => PluginEntitlement::enabledForCompany(static::PLUGIN, $id),
        ));
    }

    public static function flush(): void
    {
        app(static::class)->enabled = null;
    }

    /**
     * @return array<int, bool>
     */
    protected function flags(): array
    {
        if ($this->enabled !== null) {
            return $this->enabled;
        }

        if (! Schema::hasTable('fleet_company_settings')) {
            return $this->enabled = [];
        }

        // Readable for any company a record belongs to, not only the active
        // ones; only the boolean leaves this method.
        return $this->enabled = CompanySetting::withoutGlobalScope(CompanyScope::class)
            ->pluck('is_enabled', 'company_id')
            ->map(fn ($value): bool => (bool) $value)
            ->all();
    }
}
