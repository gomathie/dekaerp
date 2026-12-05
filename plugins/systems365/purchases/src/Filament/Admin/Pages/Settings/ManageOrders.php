<?php

namespace Systems365\Purchase\Filament\Admin\Pages\Settings;

use Systems365\Purchase\Filament\Admin\Clusters\PluginSettings;
use Systems365\Purchase\Filament\Admin\Clusters\Settings\Pages\ManageOrders as BaseManageOrders;
use UnitEnum;

class ManageOrders extends BaseManageOrders
{
    protected static ?string $cluster = PluginSettings::class;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $slug = 'manage-orders';
}
