<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource;

class ListSpaces extends ListRecords
{
    protected static string $resource = SpaceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('procedures::procedures.spaces.new')),
        ];
    }
}
