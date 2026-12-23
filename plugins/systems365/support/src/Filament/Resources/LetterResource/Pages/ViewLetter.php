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
            // The main button on a letter: print or download it on the
            // letterhead (2026-12-24, "easily written and sent for print").
            DownloadLetterAction::make()
                ->label(__('support::letters.actions.print'))
                ->icon('heroicon-o-printer')
                ->color('primary'),
        ];
    }
}
