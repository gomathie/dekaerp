<?php

namespace Systems365\Manufacturing\Filament\Pages\Settings;

use Systems365\Manufacturing\Filament\Clusters\PluginSettings;
use Systems365\Manufacturing\Filament\Clusters\Settings\Pages\ManageOperations as BaseManageOperations;
use UnitEnum;

class ManageOperations extends BaseManageOperations
{
    protected static ?string $cluster = PluginSettings::class;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $slug = 'manage-operations';
}
