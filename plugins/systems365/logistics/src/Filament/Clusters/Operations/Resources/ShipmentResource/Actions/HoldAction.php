<?php

namespace Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Services\ShipmentWorkflow;

class HoldAction extends Action
{
    protected string $lang = 'logistics::filament/clusters/operations/resources/shipment.actions.hold';

    public static function getDefaultName(): ?string
    {
        return 'holdShipment';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__($this->lang.'.label'))
            ->icon('heroicon-o-pause-circle')
            ->color('warning')
            ->modalHeading(__($this->lang.'.heading'))
            ->schema([
                Textarea::make('notes')
                    ->label(__($this->lang.'.reason'))
                    ->required()
                    ->rows(3),
            ])
            ->visible(fn (Shipment $record): bool => $record->state->canTransitionTo(ShipmentState::ON_HOLD)
                && (Auth::user()?->can('update', $record) ?? false))
            ->action(function (Shipment $record, array $data): void {
                app(ShipmentWorkflow::class)->hold($record, ['notes' => $data['notes']]);

                Notification::make()
                    ->success()
                    ->title(__($this->lang.'.notification'))
                    ->send();
            });
    }
}
