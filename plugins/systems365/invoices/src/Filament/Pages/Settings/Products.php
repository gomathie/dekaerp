<?php

namespace Systems365\Invoice\Filament\Pages\Settings;

use Systems365\Invoice\Filament\Clusters\PluginSettings;
use Systems365\Invoice\Filament\Clusters\Settings\Pages\Products as BaseProducts;
use UnitEnum;

class Products extends BaseProducts
{
    protected static ?string $cluster = PluginSettings::class;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $slug = 'products';
}
