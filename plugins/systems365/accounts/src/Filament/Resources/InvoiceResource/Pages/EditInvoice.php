<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Events\InvoicesDeletedFromScreen;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Filament\Resources\CreditNoteResource;
use Systems365\Account\Filament\Resources\InvoiceResource;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions as BaseActions;
use Systems365\Account\Filament\Resources\InvoiceResource\Support\InvoiceSchemaRegistry;
use Systems365\Account\Models\Move;
use Systems365\Chatter\Filament\Actions\ChatterAction;
use Systems365\Support\Filament\Concerns\HandlesCrossCompanyException;
use Systems365\Support\Filament\Concerns\HasRepeaterColumnManager;
use Systems365\Support\Traits\HasRecordNavigationTabs;
use Systems365\Support\Traits\RefreshesRecordState;

class EditInvoice extends EditRecord
{
    use HandlesCrossCompanyException;

    protected ?bool $hasDatabaseTransactions = true;

    use HasRecordNavigationTabs, HasRepeaterColumnManager;
    use RefreshesRecordState;

    protected static string $resource = InvoiceResource::class;

    protected static string $reverseResource = CreditNoteResource::class;

    /**
     * @return class-string
     */
    public static function getReverseResource(): string
    {
        return static::$reverseResource;
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('accounts::filament/resources/invoice/pages/edit-invoice.notification.title'))
            ->body(__('accounts::filament/resources/invoice/pages/edit-invoice.notification.body'));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('applyPriceList')
                ->label(__('products::filament/resources/price-list.apply'))
                ->visible(fn (): bool => $this->getRecord()->state === MoveState::DRAFT)
                ->action(function (): void {
                    $record = $this->getRecord();

                    // Posted invoices keep their prices (PL-D7).
                    if ($record->state !== MoveState::DRAFT) {
                        return;
                    }

                    $this->data['products'] = InvoiceResource::applyListPrices(
                        $this->data['products'] ?? [],
                        $record->company_id,
                        $this->data['currency_id'] ?? $record->currency_id,
                        $this->data['partner_id'] ?? $record->partner_id,
                        $record->move_type,
                    );

                    Notification::make()
                        ->success()
                        ->title(__('products::filament/resources/price-list.applied'))
                        ->send();
                }),
            ChatterAction::make()
                ->resource($this->getResource())
                ->activityPlans($this->getRecord()->activityPlans()),
            BaseActions\PrintAndSendAction::make(),
            BaseActions\SendReminderAction::make(),
            BaseActions\PreviewAction::make()
                ->setTemplate('accounts::invoice/actions/preview.index'),
            BaseActions\PayAction::make(),
            BaseActions\ConfirmAction::make(),
            BaseActions\CancelAction::make(),
            BaseActions\SetAsCheckedAction::make(),
            BaseActions\ReverseAction::make()
                ->setResource(static::getReverseResource())
                ->label(__('accounts::filament/resources/invoice/pages/edit-invoice.header-actions.reverse.label'))
                ->modalHeading(__('accounts::filament/resources/invoice/pages/edit-invoice.header-actions.reverse.modal-heading')),
            BaseActions\ResetToDraftAction::make(),
            DeleteAction::make()
                ->hidden(fn (Move $record): bool => $record->state == MoveState::POSTED)
                // Questions a plugin asks before the delete, and their answers
                // handed back after it (Sales: also cancel the order this
                // invoice came from?). Accounts must not reference Sales.
                ->schema(fn (Move $record): array => InvoiceSchemaRegistry::renderForm('delete', [$record]))
                ->after(fn (Move $record, array $data) => InvoicesDeletedFromScreen::dispatch([$record->getKey()], $data))
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('accounts::filament/resources/invoice/pages/edit-invoice.header-actions.delete.notification.title'))
                        ->body(__('accounts::filament/resources/invoice/pages/edit-invoice.header-actions.delete.notification.body'))
                ),
        ];
    }

    protected function afterSave(): void
    {
        InvoiceResource::stampPriceList($this->getRecord());

        AccountFacade::computeAccountMove($this->getRecord());

        $this->refreshRecordState();
    }

    public function refreshFormData(array $statePaths): void
    {
        parent::refreshFormData($statePaths);

        $this->rememberData();
    }
}
