<?php

use Systems365\Security\Filament\Resources\CompanyResource;
use Systems365\Security\Filament\Resources\RoleResource;
use Systems365\Security\Filament\Resources\TeamResource;
use Systems365\Security\Filament\Resources\UserResource;

$basic = ['view_any', 'view', 'create', 'update'];
$delete = ['delete', 'delete_any'];
$forceDelete = ['force_delete', 'force_delete_any'];
$restore = ['restore', 'restore_any'];
$reorder = ['reorder'];

return [
    'resources' => [
        'manage' => [
            TeamResource::class    => [...$basic, ...$delete],
            UserResource::class    => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            CompanyResource::class => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            RoleResource::class    => [...$basic, ...$delete],
        ],
        'exclude' => [],
    ],
];
