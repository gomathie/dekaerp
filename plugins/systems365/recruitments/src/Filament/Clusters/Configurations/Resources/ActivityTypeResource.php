<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources;

use Systems365\Recruitment\Filament\Clusters\Configurations;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityTypeResource\Pages\CreateActivityType;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityTypeResource\Pages\EditActivityType;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityTypeResource\Pages\ListActivityTypes;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityTypeResource\Pages\ViewActivityType;
use Systems365\Recruitment\Models\ActivityType;
use Systems365\Support\Filament\Resources\ActivityTypeResource as BaseActivityTypeResource;

class ActivityTypeResource extends BaseActivityTypeResource
{
    protected static ?string $model = ActivityType::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $cluster = Configurations::class;

    protected static bool $shouldRegisterNavigation = true;

    public static ?string $pluginName = 'recruitments';

    public static function getNavigationGroup(): string
    {
        return __('recruitments::filament/clusters/configurations/resources/activity-type.navigation.group');
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListActivityTypes::route('/'),
            'create' => CreateActivityType::route('/create'),
            'edit'   => EditActivityType::route('/{record}/edit'),
            'view'   => ViewActivityType::route('/{record}'),
        ];
    }
}
