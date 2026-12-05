<?php

namespace Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Services\ShipmentWorkflow;

class CancelAction extends Action
{
    protected string $lang = 'logistics::filament/clusters/operations/resources/shipment.actions.cancel';

    public static function getDefaultName(): ?string
    {
        return 'cancelShipment';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__($this->lang.'.label'))
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->modalHeading(__($this->lang.'.heading'))
            ->modalDescription(__($this->lang.'.description'))
            ->schema([
                Textarea::make('notes')
                    ->label(__($this->lang.'.reason'))
                    ->rows(3),
            ])
            ->visible(fn (Shipment $record): bool => $record->state->canTransitionTo(ShipmentState::CANCELLED)
                && (Auth::user()?->can('cancel', $record) ?? false))
            ->action(function (Shipment $record, array $data): void {
                app(ShipmentWorkflow::class)->cancel($record, ['notes' => $data['notes'] ?? null]);

                Notification::make()
                    ->success()
                    ->title(__($this->lang.'.notification'))
                    ->send();
            });
    }
}
