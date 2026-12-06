<?php

namespace Systems365\Employee\Filament\Resources\DepartmentResource\Pages;

use Filament\Resources\Pages\ManageRelatedRecords;
use Systems365\Employee\Filament\Resources\DepartmentResource;
use Systems365\Employee\Traits\Resources\Department\DepartmentEmployee;

class ManageEmployee extends ManageRelatedRecords
{
    use DepartmentEmployee;

    protected static string $resource = DepartmentResource::class;

    protected static string $relationship = 'employees';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    public static function getNavigationLabel(): string
    {
        return __('employees::filament/resources/department/pages/manage-employee.navigation.title');
    }
}
