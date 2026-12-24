<?php

use Systems365\Support\Filament\Resources\ActivityTypeResource;
use Systems365\Support\Filament\Resources\BankResource;
use Systems365\Support\Filament\Resources\CalendarResource;
use Systems365\Support\Filament\Resources\CompanyResource;
use Systems365\Support\Filament\Resources\CountryResource;
use Systems365\Support\Filament\Resources\CurrencyResource;
use Systems365\Support\Filament\Resources\LetterResource;
use Systems365\Support\Filament\Resources\SequenceResource;
use Systems365\Support\Filament\Resources\StateResource;
use Systems365\Support\Filament\Resources\UOMCategoryResource;

$basic = ['view_any', 'view', 'create', 'update'];
$delete = ['delete', 'delete_any'];
$forceDelete = ['force_delete', 'force_delete_any'];
$restore = ['restore', 'restore_any'];
$reorder = ['reorder'];

return [
    'resources' => [
        'manage' => [
            ActivityTypeResource::class => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            CalendarResource::class     => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            BankResource::class         => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            CompanyResource::class      => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            CountryResource::class      => [...$basic, ...$delete],
            CurrencyResource::class     => [...$basic, ...$delete],
            // UF-029: sequences have no soft deletes and no order, so only
            // these six; SequencePolicy decides who may use them.
            SequenceResource::class     => [...$basic, ...$delete],
            StateResource::class        => [...$basic, ...$delete],
            // Letters (2026-12-23): no soft deletes or order; LetterPolicy
            // decides who may use them. Agreements and legal documents have
            // rights of their own (2026-12-24), so a letters clerk never
            // reaches a contract: <action>_agreement_support_letter.
            LetterResource::class       => [
                ...$basic, ...$delete,
                'view_any_agreement', 'view_agreement', 'create_agreement', 'update_agreement', 'delete_agreement',
            ],
            UOMCategoryResource::class  => [...$basic, ...$delete],
        ],
        'exclude' => [],
    ],
];
