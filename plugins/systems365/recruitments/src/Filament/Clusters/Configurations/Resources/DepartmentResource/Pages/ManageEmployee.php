<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources\DepartmentResource\Pages;

use Systems365\Employee\Filament\Resources\DepartmentResource\Pages\ManageEmployee as BaseManageEmployee;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\DepartmentResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ManageEmployee extends BaseManageEmployee
{
    use HasRecordNavigationTabs;

    protected static string $resource = DepartmentResource::class;
}
