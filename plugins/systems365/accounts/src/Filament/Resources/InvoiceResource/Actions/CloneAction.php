<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\InvoiceCloner;

/**
 * IZ-7 (invoice parity plan): "Clone" in the invoice's More menu. Makes a draft dated
 * today and opens it for editing.
 */
class CloneAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'customers.invoice.clone';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $lang = InvoiceCloner::LANG.'.clone';

        $this
            ->label(__($lang.'.label'))
            ->icon('heroicon-o-document-duplicate')
            ->requiresConfirmation()
            ->modalHeading(__($lang.'.heading'))
            ->modalDescription(__($lang.'.description'))
            // The service checks again: a hidden button is not a guard.
            ->visible(fn (Move $record): bool => InvoiceCloner::mayClone(auth()->user(), $record))
            ->action(function (Move $record, $livewire, Action $action) use ($lang): void {
                try {
                    $copy = app(InvoiceCloner::class)->clone($record);
                } catch (ValidationException $exception) {
                    // The refusals are about the invoice or its customer,
                    // and a confirmation dialog has no field to show them.
                    Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                    $action->halt();

                    return;
                }

                Notification::make()->success()->title(__($lang.'.done'))->send();

                $this->redirect($livewire::getResource()::getUrl('edit', ['record' => $copy]));
            });
    }
}
