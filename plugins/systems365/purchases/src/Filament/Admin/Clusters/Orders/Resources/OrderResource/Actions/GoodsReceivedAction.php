<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Services\GoodsReceiver;

/**
 * "Goods received" on a confirmed purchase order (TRACE365, user
 * 2026-11-30): validates the open receipts so stock rises at once. Every
 * rule is in GoodsReceiver; this only shows and reports.
 */
class GoodsReceivedAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'purchases.orders.goods-received';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('purchases::filament/admin/clusters/orders/resources/order/actions/goods-received.label'))
            ->icon('heroicon-o-archive-box-arrow-down')
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription(__('purchases::filament/admin/clusters/orders/resources/order/actions/goods-received.description'))
            ->visible(fn (Order $record): bool => in_array($record->state, [OrderState::PURCHASE, OrderState::DONE], true)
                && app(GoodsReceiver::class)->hasOpenReceipts($record))
            ->action(function (Order $record, Component $livewire): void {
                static::receiveAndReport($record);

                if (method_exists($livewire, 'updateForm')) {
                    $livewire->updateForm();
                }
            });
    }

    /**
     * Shared with Confirm's "Goods received" tick box.
     */
    public static function receiveAndReport(Order $record): void
    {
        try {
            $result = app(GoodsReceiver::class)->receive($record);
        } catch (ValidationException $exception) {
            Notification::make()->danger()->body(collect($exception->errors())->flatten()->first())->send();

            return;
        }

        if ($result['left_open'] !== []) {
            Notification::make()
                ->warning()
                ->title(__('purchases::filament/admin/clusters/orders/resources/order/actions/goods-received.partial.title'))
                ->body(__('purchases::filament/admin/clusters/orders/resources/order/actions/goods-received.partial.body', [
                    'receipts' => implode(', ', $result['left_open']),
                ]))
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title(__('purchases::filament/admin/clusters/orders/resources/order/actions/goods-received.success'))
            ->send();
    }
}
