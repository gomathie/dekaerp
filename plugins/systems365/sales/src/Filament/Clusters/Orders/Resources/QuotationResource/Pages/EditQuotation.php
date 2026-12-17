<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Systems365\Chatter\Filament\Actions\ChatterAction;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Facades\SaleOrder;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions as BaseActions;
use Systems365\Support\Filament\Concerns\HandlesCrossCompanyException;
use Systems365\Support\Filament\Concerns\HasRepeaterColumnManager;
use Systems365\Support\Traits\HasRecordNavigationTabs;
use Systems365\Support\Traits\RefreshesRecordState;

class EditQuotation extends EditRecord
{
    use HandlesCrossCompanyException;
    use HasRecordNavigationTabs;
    use HasRepeaterColumnManager;
    use RefreshesRecordState;

    protected static string $resource = QuotationResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('sales::filament/clusters/orders/resources/quotation/pages/edit-quotation.notification.title'))
            ->body(__('sales::filament/clusters/orders/resources/quotation/pages/edit-quotation.notification.body'));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('applyPriceList')
                ->label(__('products::filament/resources/price-list.apply'))
                ->visible(fn (): bool => $this->getRecord()->state === OrderState::DRAFT && ! $this->getRecord()->locked)
                ->action(function (): void {
                    $record = $this->getRecord();

                    if ($record->state !== OrderState::DRAFT || $record->locked) {
                        return;
                    }

                    $this->data['products'] = QuotationResource::applyListPrices(
                        $this->data['products'] ?? [],
                        $record->company_id,
                        $this->data['currency_id'] ?? $record->currency_id,
                        $this->data['partner_id'] ?? $record->partner_id,
                    );

                    Notification::make()
                        ->success()
                        ->title(__('products::filament/resources/price-list.applied'))
                        ->send();
                }),
            ChatterAction::make()
                ->activityPlans($this->getRecord()->activityPlans())
                ->resource($this->getResource()),
            BaseActions\BackToQuotationAction::make(),
            BaseActions\CancelQuotationAction::make(),
            BaseActions\ConfirmAction::make(),
            BaseActions\ConvertToInvoiceAction::make(),
            BaseActions\CreateInvoiceAction::make(),
            BaseActions\PreviewAction::make(),
            BaseActions\SendByEmailAction::make(),
            BaseActions\LockAndUnlockAction::make(),
            DeleteAction::make()
                ->hidden(fn () => $this->getRecord()->state == OrderState::SALE)
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('sales::filament/clusters/orders/resources/quotation/pages/edit-quotation.header-actions.notification.delete.title'))
                        ->body(__('sales::filament/clusters/orders/resources/quotation/pages/edit-quotation.header-actions.notification.delete.body')),
                ),
        ];
    }

    protected function afterSave(): void
    {
        QuotationResource::stampPriceList($this->getRecord());

        try {
            SaleOrder::computeSaleOrder($this->getRecord());

            $this->refreshRecordState();
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->body($e->getMessage())
                ->send();

            $this->halt(shouldRollbackDatabaseTransaction: true);
        }
    }

    public function refreshFormData(array $statePaths): void
    {
        parent::refreshFormData($statePaths);

        $this->rememberData();
    }
}
