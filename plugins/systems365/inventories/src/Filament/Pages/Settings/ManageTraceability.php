<?php

namespace Systems365\Inventory\Filament\Pages\Settings;

use Systems365\Inventory\Filament\Clusters\PluginSettings;
use Systems365\Inventory\Filament\Clusters\Settings\Pages\ManageTraceability as BaseManageTraceability;
use UnitEnum;

class ManageTraceability extends BaseManageTraceability
{
    protected static ?string $cluster = PluginSettings::class;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $slug = 'manage-traceability';
}
