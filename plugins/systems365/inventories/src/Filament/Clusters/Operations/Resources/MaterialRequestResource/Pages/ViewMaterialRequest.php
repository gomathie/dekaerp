<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource;
use Systems365\Inventory\Models\MaterialRequest;
use Systems365\Inventory\Services\MaterialRequests;
use Systems365\Partner\Models\Partner;

class ViewMaterialRequest extends ViewRecord
{
    protected static string $resource = MaterialRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('submit')
                ->label(__('inventories::filament/clusters/operations/resources/material-request.actions.submit'))
                ->visible(fn (MaterialRequest $record): bool => auth()->user()?->can('update', $record) ?? false)
                ->action(fn (MaterialRequest $record) => $this->run(fn () => app(MaterialRequests::class)->submit($record))),
            Action::make('approve')
                ->label(__('inventories::filament/clusters/operations/resources/material-request.actions.approve'))
                ->color('success')
                ->visible(fn (MaterialRequest $record): bool => auth()->user()?->can('approve', $record) ?? false)
                ->schema(fn (MaterialRequest $record): array => app(MaterialRequests::class)->needsVendor($record) ? [
                    Select::make('vendor_id')
                        ->label(__('inventories::filament/clusters/operations/resources/material-request.actions.vendor'))
                        ->options(fn (): array => Partner::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->required(),
                ] : [])
                ->action(fn (MaterialRequest $record, array $data) => $this->run(
                    fn () => app(MaterialRequests::class)->approve($record, isset($data['vendor_id']) ? (int) $data['vendor_id'] : null),
                )),
            Action::make('refuse')
                ->label(__('inventories::filament/clusters/operations/resources/material-request.actions.refuse'))
                ->color('danger')
                ->visible(fn (MaterialRequest $record): bool => auth()->user()?->can('approve', $record) ?? false)
                ->schema([
                    Textarea::make('reason')
                        ->label(__('inventories::filament/clusters/operations/resources/material-request.actions.reason'))
                        ->required(),
                ])
                ->action(fn (MaterialRequest $record, array $data) => $this->run(
                    fn () => app(MaterialRequests::class)->refuse($record, (string) $data['reason']),
                )),
            Action::make('cancel')
                ->label(__('inventories::filament/clusters/operations/resources/material-request.actions.cancel'))
                ->color('gray')
                ->requiresConfirmation()
                ->visible(fn (MaterialRequest $record): bool => in_array($record->state->value, ['draft', 'submitted'], true)
                    && (auth()->user()?->can('update_inventory_material::request') || auth()->user()?->can('approve_inventory_material::request')))
                ->action(fn (MaterialRequest $record) => $this->run(fn () => app(MaterialRequests::class)->cancel($record))),
        ];
    }

    protected function run(callable $callback): void
    {
        try {
            $callback();

            Notification::make()
                ->success()
                ->title(__('inventories::filament/clusters/operations/resources/material-request.actions.done'))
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
