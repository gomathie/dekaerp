<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources\DepartmentResource\Pages;

use Systems365\Employee\Filament\Resources\DepartmentResource\Pages\ListDepartments as BaseListDepartments;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\DepartmentResource;

class ListDepartments extends BaseListDepartments
{
    protected static string $resource = DepartmentResource::class;
}
