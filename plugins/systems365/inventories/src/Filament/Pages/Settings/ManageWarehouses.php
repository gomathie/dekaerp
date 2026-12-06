<?php

namespace Systems365\Inventory\Filament\Pages\Settings;

use Systems365\Inventory\Filament\Clusters\PluginSettings;
use Systems365\Inventory\Filament\Clusters\Settings\Pages\ManageWarehouses as BaseManageWarehouses;
use UnitEnum;

class ManageWarehouses extends BaseManageWarehouses
{
    protected static ?string $cluster = PluginSettings::class;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $slug = 'manage-warehouses';
}
