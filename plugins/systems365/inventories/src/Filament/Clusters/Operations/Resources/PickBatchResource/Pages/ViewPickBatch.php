<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource;
use Systems365\Inventory\Models\PickBatch;
use Systems365\Inventory\Services\PickBatches;

class ViewPickBatch extends ViewRecord
{
    protected static string $resource = PickBatchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('start')
                ->label(__('inventories::filament/clusters/operations/resources/pick-batch.actions.start'))
                ->visible(fn (PickBatch $record): bool => $record->state->value === 'draft'
                    && (auth()->user()?->can('validate_inventory_pick::batch') ?? false))
                ->action(fn (PickBatch $record) => $this->run(fn () => app(PickBatches::class)->start($record))),
            Action::make('validate')
                ->label(__('inventories::filament/clusters/operations/resources/pick-batch.actions.validate'))
                ->color('success')
                ->visible(fn (PickBatch $record): bool => auth()->user()?->can('validate', $record) ?? false)
                ->action(function (PickBatch $record): void {
                    try {
                        $result = app(PickBatches::class)->validate($record);
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title((string) collect($exception->errors())->flatten()->first())
                            ->send();

                        return;
                    }

                    if ($result['failed'] === []) {
                        Notification::make()
                            ->success()
                            ->title(__('inventories::filament/clusters/operations/resources/pick-batch.actions.done'))
                            ->send();
                    } else {
                        $lines = collect($result['failed'])
                            ->map(fn (string $reason, string $name): string => $name.': '.$reason)
                            ->implode(' ');

                        Notification::make()
                            ->warning()
                            ->title($lines)
                            ->send();
                    }

                    $this->redirect(static::getResource()::getUrl('view', ['record' => $this->getRecord()]));
                }),
            Action::make('print')
                ->label(__('inventories::filament/clusters/operations/resources/pick-batch.actions.print'))
                ->modalSubmitAction(false)
                ->modalContent(fn ($record = null) => view('inventories::pick-list', [
                    'batch' => $record,
                    'rows'  => $record instanceof PickBatch
                        ? app(PickBatches::class)->pickList($record)
                        : collect(),
                ])),
            Action::make('cancel')
                ->label(__('inventories::filament/clusters/operations/resources/pick-batch.actions.cancel'))
                ->color('gray')
                ->requiresConfirmation()
                ->visible(fn (PickBatch $record): bool => in_array($record->state->value, ['draft', 'in_progress'], true)
                    && (auth()->user()?->can('update_inventory_pick::batch') ?? false))
                ->action(fn (PickBatch $record) => $this->run(fn () => app(PickBatches::class)->cancel($record))),
        ];
    }

    protected function run(callable $callback): void
    {
        try {
            $callback();

            Notification::make()
                ->success()
                ->title(__('inventories::filament/clusters/operations/resources/pick-batch.actions.done'))
                ->send();

            $this->redirect(static::getResource()::getUrl('view', ['record' => $this->getRecord()]));
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title((string) collect($exception->errors())->flatten()->first())
                ->send();
        }
    }
}
