<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources;

use Filament\Tables\Table;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\ActivityPlanResource as BaseActivityPlanResource;
use Systems365\Recruitment\Filament\Clusters\Configurations;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityPlanResource\Pages\EditActivityPlan;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityPlanResource\Pages\ListActivityPlans;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityPlanResource\Pages\ViewActivityPlan;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\ActivityPlanResource\Tables\ActivityPlansTable;
use Systems365\Recruitment\Models\ActivityPlan;

class ActivityPlanResource extends BaseActivityPlanResource
{
    protected static ?string $model = ActivityPlan::class;

    protected static ?string $cluster = Configurations::class;

    public static function getNavigationGroup(): string
    {
        return __('recruitments::filament/clusters/configurations/resources/activity-plan.navigation.group');
    }

    public static function table(Table $table): Table
    {
        return ActivityPlansTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListActivityPlans::route('/'),
            'edit'   => EditActivityPlan::route('/{record}/edit'),
            'view'   => ViewActivityPlan::route('/{record}'),
        ];
    }
}
