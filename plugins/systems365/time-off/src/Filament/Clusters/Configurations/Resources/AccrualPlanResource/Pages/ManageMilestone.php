<?php

namespace Systems365\TimeOff\Filament\Clusters\Configurations\Resources\AccrualPlanResource\Pages;

use BackedEnum;
use Filament\Resources\Pages\ManageRelatedRecords;
use Systems365\Support\Traits\HasRecordNavigationTabs;
use Systems365\TimeOff\Filament\Clusters\Configurations\Resources\AccrualPlanResource;
use Systems365\TimeOff\Traits\LeaveAccrualPlan;

class ManageMilestone extends ManageRelatedRecords
{
    use HasRecordNavigationTabs;
    use LeaveAccrualPlan;

    protected static string $resource = AccrualPlanResource::class;

    protected static string $relationship = 'leaveAccrualLevels';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-bolt';

    public static function getNavigationLabel(): string
    {
        return __('time-off::filament/clusters/configurations/resources/accrual-plan/pages/manage-milestone.navigation.label');
    }
}
