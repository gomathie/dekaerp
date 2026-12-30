<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Facades\SaleOrder;

class BackToQuotationAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'orders.sales.bak-to-quotation';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('sales::filament/clusters/orders/resources/quotation/actions/back-to-quotation.title'))
            ->color('gray')
            // UF-048c (upstream #1889): changing the order needs the right to edit it,
            // the same rule as Confirm; a hidden action also refuses a crafted call.
            ->hidden(fn ($record, $livewire) => $record->state != OrderState::CANCEL
                || ! ConfirmAction::mayConfirm($record, $livewire))
            ->action(function ($record, $livewire) {
                SaleOrder::backToQuotation($record);

                $livewire->refreshFormData(['state']);

                Notification::make()
                    ->success()
                    ->title(__('sales::filament/clusters/orders/resources/quotation/actions/back-to-quotation.notification.back-to-quotation.title'))
                    ->body(__('sales::filament/clusters/orders/resources/quotation/actions/back-to-quotation.notification.back-to-quotation.body'))
                    ->send();
            });
    }
}
