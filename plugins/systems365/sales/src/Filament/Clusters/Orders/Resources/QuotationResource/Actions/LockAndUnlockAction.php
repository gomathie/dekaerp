<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions;

use Filament\Actions\Action;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Facades\SaleOrder;
use Systems365\Sale\Models\Order;

class LockAndUnlockAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'purchases.orders.lock';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(fn ($record) => $record->locked ? __('sales::filament/clusters/orders/resources/quotation/actions/lock-and-unlock.unlock') : __('sales::filament/clusters/orders/resources/quotation/actions/lock-and-unlock.lock'))
            ->color(fn ($record) => $record->locked ? 'primary' : 'gray')
            ->icon(fn ($record) => ! $record->locked ? 'heroicon-o-lock-closed' : 'heroicon-o-lock-open')
            ->action(function (Order $record): void {
                SaleOrder::lockAndUnlock($record);
            })
            // UF-048c (upstream #1889): changing the order needs the right to edit it,
            // the same rule as Confirm; a hidden action also refuses a crafted call.
            ->visible(fn ($livewire) => $this->getRecord()->state === OrderState::SALE
                && ConfirmAction::mayConfirm($this->getRecord(), $livewire));
    }
}
