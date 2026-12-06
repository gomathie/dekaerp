<?php

namespace Systems365\Accounting\Filament\Pages\Settings;

use Systems365\Accounting\Filament\Clusters\PluginSettings;
use Systems365\Accounting\Filament\Clusters\Settings\Pages\ManageProducts as BaseManageProducts;
use UnitEnum;

class ManageProducts extends BaseManageProducts
{
    protected static ?string $cluster = PluginSettings::class;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $slug = 'manage-products';
}
