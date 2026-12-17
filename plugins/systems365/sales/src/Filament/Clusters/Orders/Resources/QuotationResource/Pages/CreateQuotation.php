<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Systems365\Account\Filament\Concerns\AsksSaleCurrency;
use Systems365\Sale\Facades\SaleOrder;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource;
use Systems365\Support\Filament\Concerns\HandlesCrossCompanyException;
use Systems365\Support\Filament\Concerns\HasRepeaterColumnManager;

class CreateQuotation extends CreateRecord
{
    // "Ask which currency each sale is in" (plan #10 MC-2b): the same dialog
    // as a new invoice, so a quotation (and a sales order, CreateOrder) is
    // priced at the rate agreed with the customer.
    use AsksSaleCurrency;
    use HandlesCrossCompanyException;
    use HasRepeaterColumnManager;

    protected static string $resource = QuotationResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    public function mount(): void
    {
        parent::mount();

        $this->openSaleCurrencyQuestion();
    }

    protected function saleCurrencyRateColumn(): string
    {
        return 'currency_rate';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('applyPriceList')
                ->label(__('products::filament/resources/price-list.apply'))
                ->visible(fn (): bool => filled($this->data['partner_id'] ?? null))
                ->action(function (): void {
                    $this->data['products'] = QuotationResource::applyListPrices(
                        $this->data['products'] ?? [],
                        $this->data['company_id'] ?? current_company_id(),
                        $this->data['currency_id'] ?? null,
                        $this->data['partner_id'] ?? null,
                    );

                    Notification::make()
                        ->success()
                        ->title(__('products::filament/resources/price-list.applied'))
                        ->send();
                }),
            $this->saleCurrencyHeaderAction(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }

    public function getSubNavigation(): array
    {
        if (filled($cluster = static::getCluster())) {
            return $this->generateNavigationItems($cluster::getClusteredComponents());
        }

        return [];
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('sales::filament/clusters/orders/resources/quotation/pages/create-quotation.notification.title'))
            ->body(__('sales::filament/clusters/orders/resources/quotation/pages/create-quotation.notification.body'));
    }

    protected function handleRecordCreation(array $data): Model
    {
        if ($this->getParentRecord()) {
            return parent::handleRecordCreation($data);
        }

        $record = new ($this->getModel())($data);

        $this->applyConfirmedSaleRate($record);

        $record->save();

        return $record;
    }

    protected function afterCreate(): void
    {
        QuotationResource::stampPriceList($this->getRecord());

        try {
            SaleOrder::computeSaleOrder($this->getRecord());
        } catch (\Exception $e) {
            Notification::make()
                ->danger()
                ->body($e->getMessage())
                ->send();

            $this->halt(shouldRollbackDatabaseTransaction: true);
        }

        $this->noteConfirmedSaleRate($this->getRecord(), 'accounts::filament/resources/invoice/pages/create-invoice.sale-currency.chatter-order');
    }
}
