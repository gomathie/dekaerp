<?php

namespace Systems365\Support\Filament\Resources\LetterResource\Actions;

use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Systems365\Support\Models\Letter;
use Systems365\Support\Support\LetterDocument;

/**
 * The letter as a PDF on its company's letterhead. Asked again inside the
 * action (Gate on the record), since a crafted Livewire call reaches the
 * closure even when the button is hidden.
 */
class DownloadLetterAction
{
    public static function make(): Action
    {
        return Action::make('downloadLetter')
            ->label(__('support::letters.actions.download'))
            ->icon('heroicon-o-arrow-down-tray')
            ->color('gray')
            ->visible(fn (Letter $record): bool => ! $record->is_template && Gate::allows('view', $record))
            ->action(function (Letter $record): StreamedResponse {
                abort_if($record->is_template || ! Gate::allows('view', $record), 404);

                $pdf = Pdf::loadView('support::pdfs.document', ['document' => LetterDocument::data($record)])
                    ->setPaper('a4', 'portrait');

                return response()->streamDownload(fn () => print ($pdf->output()), LetterDocument::fileName($record));
            });
    }
}
