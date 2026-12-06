<?php

namespace Systems365\Recruitment\Filament\Clusters\Configurations\Resources\DepartmentResource\Pages;

use Systems365\Employee\Filament\Resources\DepartmentResource\Pages\CreateDepartment as BaseCreateDepartment;
use Systems365\Recruitment\Filament\Clusters\Configurations\Resources\DepartmentResource;

class CreateDepartment extends BaseCreateDepartment
{
    protected static string $resource = DepartmentResource::class;

    public function getSubNavigation(): array
    {
        if (filled($cluster = static::getCluster())) {
            return $this->generateNavigationItems($cluster::getClusteredComponents());
        }

        return [];
    }
}
