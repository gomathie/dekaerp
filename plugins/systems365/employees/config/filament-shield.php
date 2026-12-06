<?php

use Systems365\Employee\Filament\Clusters\Configurations;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\ActivityPlanResource;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\DepartureReasonResource;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\EmployeeCategoryResource;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\EmploymentTypeResource;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\JobPositionResource;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\SkillTypeResource;
use Systems365\Employee\Filament\Clusters\Configurations\Resources\WorkLocationResource;
use Systems365\Employee\Filament\Clusters\Reportings;
use Systems365\Employee\Filament\Clusters\Reportings\Resources\EmployeeSkillResource;
use Systems365\Employee\Filament\Resources\DepartmentResource;
use Systems365\Employee\Filament\Resources\EmployeeResource;

$basic = ['view_any', 'view', 'create', 'update'];
$delete = ['delete', 'delete_any'];
$forceDelete = ['force_delete', 'force_delete_any'];
$restore = ['restore', 'restore_any'];
$reorder = ['reorder'];

return [
    'resources' => [
        'manage' => [
            EmployeeResource::class         => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            DepartmentResource::class       => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            EmployeeSkillResource::class    => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            ActivityPlanResource::class     => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            DepartureReasonResource::class  => [...$basic, ...$delete, ...$reorder],
            EmployeeCategoryResource::class => [...$basic, ...$delete],
            WorkLocationResource::class     => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            SkillTypeResource::class        => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            EmploymentTypeResource::class   => [...$basic, ...$delete, ...$reorder],
            JobPositionResource::class      => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
        ],
        'exclude' => [],
    ],

    'pages' => [
        'exclude' => [
            Configurations::class,
            Reportings::class,
        ],
    ],
];
