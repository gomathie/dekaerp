<?php

namespace Systems365\Accounting\Filament\Pages\Settings;

use Systems365\Accounting\Filament\Clusters\PluginSettings;
use Systems365\Accounting\Filament\Clusters\Settings\Pages\ManageTaxes as BaseManageTaxes;
use UnitEnum;

class ManageTaxes extends BaseManageTaxes
{
    protected static ?string $cluster = PluginSettings::class;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $slug = 'manage-taxes';
}
