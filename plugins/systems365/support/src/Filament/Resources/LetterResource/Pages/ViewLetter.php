<?php

namespace Systems365\Support\Filament\Resources\LetterResource\Pages;

use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Systems365\Support\Filament\Resources\LetterResource;
use Systems365\Support\Filament\Resources\LetterResource\Actions\DownloadLetterAction;

class ViewLetter extends ViewRecord
{
    protected static string $resource = LetterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DownloadLetterAction::make(),
        ];
    }
}
