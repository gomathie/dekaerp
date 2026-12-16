<?php

namespace Systems365\WaterFactory\Support;

use Illuminate\Support\Facades\Schema;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Models\Scopes\CompanyScope;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Exceptions\WaterFactoryNotEnabledException;
use Systems365\WaterFactory\Models\CompanySetting;

/**
 * The per-company water factory switch: the company's grant (company_plugin)
 * and its own switch, both required. Checked by clusters, pages and every
 * service that writes workspace records, because the super-admin
 * Gate::before skips policies.
 */
class WaterFactoryAccess
{
    public const PLUGIN = 'water-factory';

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
            throw WaterFactoryNotEnabledException::forCompany($companyId);
        }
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

        if (! Schema::hasTable('water_factory_company_settings')) {
            return $this->enabled = [];
        }

        return $this->enabled = CompanySetting::withoutGlobalScope(CompanyScope::class)
            ->pluck('is_enabled', 'company_id')
            ->map(fn ($value): bool => (bool) $value)
            ->all();
    }
}
