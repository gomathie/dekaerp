<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Livewire\Component;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Facades\PurchaseOrder;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Support\OrderEditAccess;

class UnlockAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'purchases.orders.unlock';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('purchases::filament/admin/clusters/orders/resources/order/actions/unlock.label'))
            ->color('gray')
            // Edit rights on the order, not only its state: a view-only user
            // could confirm, cancel or bill it (upstream #1887, UF-046d).
            ->authorize(fn (): bool => OrderEditAccess::mayChange($this->getRecord()))
            ->action(function (Order $record, Component $livewire): void {
                // Repeated here: a crafted Livewire call reaches the closure.
                abort_unless(OrderEditAccess::mayChange($record), 403);

                $record = PurchaseOrder::unlockPurchaseOrder($record);

                $livewire->updateForm();

                Notification::make()
                    ->title(__('purchases::filament/admin/clusters/orders/resources/order/actions/unlock.action.notification.success.title'))
                    ->body(__('purchases::filament/admin/clusters/orders/resources/order/actions/unlock.action.notification.success.body'))
                    ->success()
                    ->send();
            })
            ->visible(fn () => $this->getRecord()->state === OrderState::DONE);
    }
}
