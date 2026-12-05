<?php

namespace Systems365\Project\Filament\Pages\Settings;

use Systems365\Project\Filament\Clusters\PluginSettings;
use Systems365\Project\Filament\Clusters\Settings\Pages\ManageTime as BaseManageTime;
use UnitEnum;

class ManageTime extends BaseManageTime
{
    protected static ?string $cluster = PluginSettings::class;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $slug = 'manage-time';
}
