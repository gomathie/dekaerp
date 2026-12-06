<?php

namespace Systems365\Purchase\Filament\Admin\Pages\Settings;

use Systems365\Purchase\Filament\Admin\Clusters\PluginSettings;
use Systems365\Purchase\Filament\Admin\Clusters\Settings\Pages\ManageProducts as BaseManageProducts;
use UnitEnum;

class ManageProducts extends BaseManageProducts
{
    protected static ?string $cluster = PluginSettings::class;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $slug = 'manage-products';
}
