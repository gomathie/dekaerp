<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\Library;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource;

/**
 * The resource's list route only sends people to the Library. A table here
 * would list draft rows to readers; the Library applies the draft rule.
 */
class ListProcedures extends ListRecords
{
    protected static string $resource = ProcedureResource::class;

    public function mount(): void
    {
        $this->redirect(Library::getUrl());
    }
}
