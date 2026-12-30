<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Livewire\Component;
use Systems365\Account\Exceptions\MissingJournalException;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Facades\PurchaseOrder;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Support\OrderEditAccess;

class CreateBillAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'purchases.orders.create-bill';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('purchases::filament/admin/clusters/orders/resources/order/actions/create-bill.label'))
            ->color(function (Order $record): string {
                if ($record->qty_to_invoice == 0) {
                    return 'gray';
                }

                return 'primary';
            })
            // Edit rights on the order, not only its state: a view-only user
            // could confirm, cancel or bill it (upstream #1887, UF-046d).
            ->authorize(fn (): bool => OrderEditAccess::mayChange($this->getRecord()))
            ->action(function (Order $record, Component $livewire): void {
                // Repeated here: a crafted Livewire call reaches the closure.
                abort_unless(OrderEditAccess::mayChange($record), 403);

                if ($record->qty_to_invoice == 0) {
                    Notification::make()
                        ->title(__('purchases::filament/admin/clusters/orders/resources/order/actions/create-bill.action.notification.warning.title'))
                        ->body(__('purchases::filament/admin/clusters/orders/resources/order/actions/create-bill.action.notification.warning.body'))
                        ->warning()
                        ->send();

                    return;
                }

                try {
                    $record = PurchaseOrder::createPurchaseOrderBill($record);
                } catch (MissingJournalException $exception) {
                    Notification::make()
                        ->title(__('purchases::filament/admin/clusters/orders/resources/order/actions/create-bill.action.notification.missing-journal.title'))
                        ->body($exception->getMessage())
                        ->danger()
                        ->persistent()
                        ->send();

                    return;
                }

                $livewire->updateForm();

                Notification::make()
                    ->title(__('purchases::filament/admin/clusters/orders/resources/order/actions/create-bill.action.notification.success.title'))
                    ->body(__('purchases::filament/admin/clusters/orders/resources/order/actions/create-bill.action.notification.success.body'))
                    ->success()
                    ->send();
            })
            ->visible(fn () => in_array($this->getRecord()->state, [
                OrderState::PURCHASE,
                OrderState::DONE,
            ]));
    }
}
