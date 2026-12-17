<?php

use Systems365\Procedure\Filament\Clusters\Procedures;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource;

/*
 * Plan 14 D-SOP-14. A published procedure is archived, never hard-deleted
 * while a track or a version references it, so there is no force_delete,
 * restore or bulk delete to grant. Tracks have one permission, manage.
 */
return [
    'resources' => [
        'manage' => [
            ProcedureResource::class => ['view_any', 'view', 'create', 'update', 'delete', 'publish'],
            TrackResource::class     => ['manage'],
        ],
    ],
    'pages' => [
        'exclude' => [
            // A cluster is a page; Shield refuses a permission for one.
            Procedures::class,
        ],
    ],
];
