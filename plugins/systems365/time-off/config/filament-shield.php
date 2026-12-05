<?php

use Systems365\TimeOff\Filament\Clusters\Configurations;
use Systems365\TimeOff\Filament\Clusters\Configurations\Resources\AccrualPlanResource;
use Systems365\TimeOff\Filament\Clusters\Configurations\Resources\ActivityTypeResource;
use Systems365\TimeOff\Filament\Clusters\Configurations\Resources\LeaveTypeResource;
use Systems365\TimeOff\Filament\Clusters\Configurations\Resources\MandatoryDayResource;
use Systems365\TimeOff\Filament\Clusters\Configurations\Resources\PublicHolidayResource;
use Systems365\TimeOff\Filament\Clusters\Management;
use Systems365\TimeOff\Filament\Clusters\Management\Resources\AllocationResource;
use Systems365\TimeOff\Filament\Clusters\Management\Resources\TimeOffResource;
use Systems365\TimeOff\Filament\Clusters\MyTime;
use Systems365\TimeOff\Filament\Clusters\MyTime\Resources\MyAllocationResource;
use Systems365\TimeOff\Filament\Clusters\MyTime\Resources\MyTimeOffResource;
use Systems365\TimeOff\Filament\Clusters\Overview;
use Systems365\TimeOff\Filament\Clusters\Reporting;
use Systems365\TimeOff\Filament\Clusters\Reporting\Resources\ByEmployeeResource;

$basic = ['view_any', 'view', 'create', 'update'];
$delete = ['delete', 'delete_any'];
$forceDelete = ['force_delete', 'force_delete_any'];
$restore = ['restore', 'restore_any'];
$reorder = ['reorder'];

return [
    'resources' => [
        'manage' => [
            MyTimeOffResource::class     => [...$basic, ...$delete],
            MyAllocationResource::class  => [...$basic, ...$delete],
            AllocationResource::class    => [...$basic, ...$delete],
            TimeOffResource::class       => [...$basic, ...$delete],
            ByEmployeeResource::class    => [...$basic, ...$delete],
            AccrualPlanResource::class   => [...$basic, ...$delete],
            PublicHolidayResource::class => [...$basic, ...$delete],
            MandatoryDayResource::class  => [...$basic, ...$delete],
            LeaveTypeResource::class     => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            ActivityTypeResource::class  => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
        ],
        'exclude' => [],
    ],

    'pages' => [
        'exclude' => [
            Configurations::class,
            Management::class,
            MyTime::class,
            Overview::class,
            Reporting::class,
        ],
    ],
];
