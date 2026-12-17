<?php

namespace Systems365\Support\Filament\Clusters\Settings\Support;

use Systems365\Support\Filament\Contributions\AbstractSchemaRegistry;

/**
 * Sections other plugins add to Settings › Integrations (slot `sections`).
 *
 * The page is in `support`, the base plugin, while each service belongs to
 * the plugin that uses it (Geoapify to Logistics), so support never names
 * a plugin above it. Mirrors CompanySchemaRegistry.
 */
class IntegrationSchemaRegistry extends AbstractSchemaRegistry
{
    protected static function scope(): string
    {
        return 'integrations';
    }
}
