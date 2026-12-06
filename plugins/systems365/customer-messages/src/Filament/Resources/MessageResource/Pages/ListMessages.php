<?php

namespace Systems365\CustomerMessage\Filament\Resources\MessageResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Systems365\CustomerMessage\Filament\Resources\MessageResource;

class ListMessages extends ListRecords
{
    protected static string $resource = MessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('customer-messages::messages.new'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
