<?php

use Systems365\Partner\Filament\Resources\AddressResource;
use Systems365\Partner\Filament\Resources\BankAccountResource;
use Systems365\Partner\Filament\Resources\BankResource;
use Systems365\Partner\Filament\Resources\IndustryResource;
use Systems365\Partner\Filament\Resources\PartnerResource;
use Systems365\Partner\Filament\Resources\TagResource;
use Systems365\Partner\Filament\Resources\TitleResource;

$basic = ['view_any', 'view', 'create', 'update'];
$delete = ['delete', 'delete_any'];
$forceDelete = ['force_delete', 'force_delete_any'];
$restore = ['restore', 'restore_any'];
$reorder = ['reorder'];

return [
    'resources' => [
        'manage' => [
            BankAccountResource::class => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            AddressResource::class     => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            BankResource::class        => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            IndustryResource::class    => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            PartnerResource::class     => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            TagResource::class         => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            TitleResource::class       => [...$basic, ...$delete],
        ],
        'exclude' => [],
    ],
];
