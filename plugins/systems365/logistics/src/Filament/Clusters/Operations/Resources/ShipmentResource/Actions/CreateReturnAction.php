<?php

namespace Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Exceptions\CannotCreateReturn;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Services\ShipmentWorkflow;

/**
 * WP-24: a draft return shipment from a delivered or undeliverable one. The
 * rules (state, one open return, permissions) are in
 * ShipmentWorkflow::createReturn(); this only offers the button.
 */
class CreateReturnAction extends Action
{
    protected string $lang = 'logistics::filament/clusters/operations/resources/shipment.actions.create-return';

    public static function getDefaultName(): ?string
    {
        return 'createReturn';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__($this->lang.'.label'))
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading(__($this->lang.'.heading'))
            ->modalDescription(__($this->lang.'.description'))
            ->visible(fn (Shipment $record): bool => in_array($record->state, [ShipmentState::DELIVERED, ShipmentState::FAILED_DELIVERY], true)
                && ! $record->return_of_id
                && (Auth::user()?->can('create', Shipment::class) ?? false)
                && (Auth::user()?->can('update', $record) ?? false))
            ->action(function (Shipment $record): void {
                try {
                    $return = app(ShipmentWorkflow::class)->createReturn($record);
                } catch (CannotCreateReturn $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                Notification::make()
                    ->success()
                    ->title(__($this->lang.'.notification', ['shipment' => $return->name]))
                    ->send();

                $this->redirect(ShipmentResource::getUrl('view', ['record' => $return]));
            });
    }
}
