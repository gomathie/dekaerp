<?php

namespace Systems365\Sale\Filament\Pages\Settings;

use Systems365\Sale\Filament\Clusters\PluginSettings;
use Systems365\Sale\Filament\Clusters\Settings\Pages\ManageInvoice as BaseManageInvoice;
use UnitEnum;

class ManageInvoice extends BaseManageInvoice
{
    protected static ?string $cluster = PluginSettings::class;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $slug = 'manage-invoicing';
}
