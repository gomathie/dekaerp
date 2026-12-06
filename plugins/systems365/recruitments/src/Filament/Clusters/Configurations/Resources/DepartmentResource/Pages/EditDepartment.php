<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources\DepartmentResource\Pages;

use Systems365\Employee\Filament\Resources\DepartmentResource\Pages\EditDepartment as BaseEditDepartment;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\DepartmentResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class EditDepartment extends BaseEditDepartment
{
    use HasRecordNavigationTabs;

    protected static string $resource = DepartmentResource::class;
}
