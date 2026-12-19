<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource;

class ListTracks extends ListRecords
{
    protected static string $resource = TrackResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('procedures::training.new')),
        ];
    }
}
