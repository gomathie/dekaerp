<?php

namespace Systems365\Employee\Filament\Resources\EmployeeResource\Pages;

use Filament\Resources\Pages\ManageRelatedRecords;
use Systems365\Employee\Filament\Resources\EmployeeResource;
use Systems365\Employee\Traits\Resources\Employee\EmployeeSkillRelation;

class ManageSkill extends ManageRelatedRecords
{
    use EmployeeSkillRelation;

    protected static string $resource = EmployeeResource::class;

    protected static string $relationship = 'skills';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bolt';

    public static function getNavigationLabel(): string
    {
        return __('employees::filament/resources/employee/pages/manage-skill.navigation.title');
    }
}
