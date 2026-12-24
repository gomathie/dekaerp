<?php

namespace Systems365\Support\Filament\Resources\LetterResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Gate;
use Systems365\Support\Filament\Resources\LetterResource;
use Systems365\Support\Filament\Resources\LetterResource\Actions\DownloadLetterAction;
use Systems365\Support\Models\Letter;
use Systems365\Support\Support\WhatsAppShare;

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
            // Share the letter with a colleague (user, 2026-12-24). The link
            // is this page, so they must sign in and the letter policy decides
            // again; there is no public letter link and none is made here.
            Action::make('whatsapp')
                ->label(__('support::letters.actions.whatsapp'))
                ->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->color('gray')
                ->visible(fn (Letter $record): bool => Gate::allows('view', $record))
                ->url(fn (Letter $record): string => WhatsAppShare::url(null, __('support::letters.actions.whatsapp-text', [
                    'subject' => (string) $record->subject,
                    'url'     => LetterResource::getUrl('view', ['record' => $record]),
                ])), shouldOpenInNewTab: true),
        ];
    }
}
