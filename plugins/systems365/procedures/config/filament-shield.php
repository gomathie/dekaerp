<?php

use Systems365\Procedure\Filament\Clusters\Procedures;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\ImportGoogleDoc;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\Library;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\ReadProcedure;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource;

/*
 * Plan 12 D-SOP-14. A published procedure is archived, never hard-deleted
 * while a track or a version references it, so there is no force_delete,
 * restore or bulk delete to grant. Tracks have one permission, manage.
 *
 * Task 5: the Library and the read page open to everyone holding
 * view_any_procedure_procedure (D-SOP-14: one read permission), and spaces
 * and folders to everyone holding update_procedure_procedure. A Shield
 * page or resource permission of their own would be a second switch for
 * the same thing, ticked nowhere, so the screens would open for nobody.
 */
return [
    'resources' => [
        'manage' => [
            ProcedureResource::class => ['view_any', 'view', 'create', 'update', 'delete', 'publish'],
            TrackResource::class     => ['manage'],
        ],
        'exclude' => [
            SpaceResource::class,
        ],
    ],
    'pages' => [
        'exclude' => [
            // A cluster is a page; Shield refuses a permission for one.
            Procedures::class,
            Library::class,
            // Opens to whoever may write a new procedure (Task 10).
            ImportGoogleDoc::class,
            ReadProcedure::class,
        ],
    ],
];
