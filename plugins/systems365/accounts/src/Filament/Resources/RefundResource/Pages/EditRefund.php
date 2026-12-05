<?php

namespace Systems365\Account\Filament\Resources\RefundResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Filament\Resources\BillResource\Pages\EditBill as EditRecord;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions as BaseActions;
use Systems365\Account\Filament\Resources\RefundResource;
use Systems365\Account\Models\Move;
use Systems365\Chatter\Filament\Actions\ChatterAction;
use Systems365\Support\Filament\Concerns\HandlesCrossCompanyException;
use Systems365\Support\Traits\HasRecordNavigationTabs;
use Systems365\Support\Traits\RefreshesRecordState;

class EditRefund extends EditRecord
{
    use HandlesCrossCompanyException;

    protected ?bool $hasDatabaseTransactions = true;

    use HasRecordNavigationTabs;
    use RefreshesRecordState;

    protected static string $resource = RefundResource::class;

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('accounts::filament/resources/refund/pages/edit-refund.notification.title'))
            ->body(__('accounts::filament/resources/refund/pages/edit-refund.notification.body'));
    }

    protected function getHeaderActions(): array
    {
        return [
            ChatterAction::make()
                ->resource(static::$resource)
                ->activityPlans($this->getRecord()->activityPlans()),
            BaseActions\PreviewAction::make()
                ->setTemplate('accounts::refund/actions/preview.index'),
            BaseActions\PayAction::make(),
            BaseActions\ConfirmAction::make(),
            BaseActions\CancelAction::make(),
            BaseActions\SetAsCheckedAction::make(),
            BaseActions\ResetToDraftAction::make(),
            DeleteAction::make()
                ->hidden(fn (Move $record): bool => $record->state == MoveState::POSTED)
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('accounts::filament/resources/refund/pages/edit-refund.header-actions.delete.notification.title'))
                        ->body(__('accounts::filament/resources/refund/pages/edit-refund.header-actions.delete.notification.body'))
                ),
        ];
    }

    protected function afterSave(): void
    {
        AccountFacade::computeAccountMove($this->getRecord());

        $this->refreshRecordState();
    }

    public function refreshFormData(array $statePaths): void
    {
        parent::refreshFormData($statePaths);

        $this->rememberData();
    }
}
