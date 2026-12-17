<?php

namespace Systems365\Account\Filament\Resources\PaymentResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Systems365\Account\Filament\Resources\PaymentResource;
use Systems365\Account\Filament\Resources\PaymentResource\Actions as BaseActions;
use Systems365\Account\Models\Payment;
use Systems365\Chatter\Filament\Actions\ChatterAction;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ViewPayment extends ViewRecord
{
    use HasRecordNavigationTabs;

    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ChatterAction::make()
                ->resource(static::$resource)
                ->activityPlans($this->getRecord()->activityPlans()),
            BaseActions\ConfirmAction::make(),
            BaseActions\VerifyMomoAction::make(),
            BaseActions\RefundUnusedAction::make(),
            BaseActions\ResetToDraftAction::make(),
            BaseActions\MarkAsSendAdnUnsentAction::make(),
            BaseActions\CancelAction::make(),
            BaseActions\RejectAction::make(),
            // UF-038: a Super Admin passes the policy, so ask the rule here too.
            DeleteAction::make()
                ->visible(fn (Payment $record): bool => $record->isDeletable())
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('accounts::filament/resources/payment/pages/view-payment.header-actions.delete.notification.title'))
                        ->body(__('accounts::filament/resources/payment/pages/view-payment.header-actions.delete.notification.body'))
                ),
        ];
    }
}
