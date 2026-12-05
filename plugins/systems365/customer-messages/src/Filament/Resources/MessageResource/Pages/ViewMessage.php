<?php

namespace Systems365\CustomerMessage\Filament\Resources\MessageResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Systems365\CustomerMessage\Enums\MessageStatus;
use Systems365\CustomerMessage\Filament\Resources\MessageResource;
use Systems365\CustomerMessage\Services\MessageSender;

class ViewMessage extends ViewRecord
{
    protected static string $resource = MessageResource::class;

    protected function getHeaderActions(): array
    {
        $lang = 'customer-messages::messages.send';

        return [
            EditAction::make()
                ->iconButton()
                ->tooltip(__('customer-messages::messages.table.actions.edit')),

            Action::make('cancelSchedule')
                ->label(__($lang.'.cancel-schedule'))
                ->tooltip(__($lang.'.cancel-schedule-tooltip'))
                ->icon(Heroicon::OutlinedPauseCircle)
                ->iconButton()
                ->color('warning')
                ->visible(fn (): bool => $this->record->status === MessageStatus::Scheduled)
                ->requiresConfirmation()
                ->modalDescription(__($lang.'.cancel-schedule-description'))
                ->action(function () use ($lang): void {
                    try {
                        app(MessageSender::class)->cancel($this->record, auth()->user());
                    } catch (ValidationException|AuthorizationException $exception) {
                        Notification::make()->danger()->title(__($lang.'.refused'))
                            ->body($exception instanceof ValidationException
                                ? collect($exception->errors())->flatten()->first()
                                : $exception->getMessage())
                            ->send();

                        return;
                    }

                    Notification::make()->success()->title(__($lang.'.cancelled'))->send();
                }),

            DeleteAction::make()
                ->iconButton()
                ->tooltip(__('customer-messages::messages.table.actions.delete')),
        ];
    }
}
