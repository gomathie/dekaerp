<?php

namespace Systems365\Project\Filament\Pages\Settings;

use Systems365\Project\Filament\Clusters\PluginSettings;
use Systems365\Project\Filament\Clusters\Settings\Pages\ManageTasks as BaseManageTasks;
use UnitEnum;

class ManageTasks extends BaseManageTasks
{
    protected static ?string $cluster = PluginSettings::class;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $slug = 'manage-tasks';
}
