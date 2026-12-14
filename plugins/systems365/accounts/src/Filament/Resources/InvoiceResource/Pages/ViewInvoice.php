<?php

namespace Systems365\Account\Filament\Resources\InvoiceResource\Pages;

use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Events\InvoicesDeletedFromScreen;
use Systems365\Account\Filament\Resources\CreditNoteResource;
use Systems365\Account\Filament\Resources\InvoiceResource;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions as BaseActions;
use Systems365\Account\Filament\Resources\InvoiceResource\Support\InvoiceSchemaRegistry;
use Systems365\Account\Models\Move;
use Systems365\Chatter\Filament\Actions\ChatterAction;
use Systems365\Support\Filament\Concerns\HasRepeatableEntryColumnManager;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ViewInvoice extends ViewRecord
{
    use HasRecordNavigationTabs, HasRepeatableEntryColumnManager;

    protected static string $resource = InvoiceResource::class;

    protected static string $reverseResource = CreditNoteResource::class;

    /**
     * Both infolist tabs render related values per row. The resource has
     * already resolved the invoice inside this company, and canView has
     * already run, before these relations are read.
     */
    public function mount(int|string $record): void
    {
        $this->record = parent::resolveRecord($record);

        $this->authorizeAccess();

        $this->getRecord()->loadMissing([
            'currency',
            'partner',
            'company',
            'roundingLines',
            'invoiceLines.currency',
            'invoiceLines.product.companyProperties',
            'invoiceLines.product.category.companyProperties',
            'invoiceLines.taxes',
            'invoiceLines.uom',
            'lines.account',
            'lines.currency',
            'lines.partner',
            'lines.product.companyProperties',
            'lines.product.category.companyProperties',
            'lines.taxes',
        ]);

        if (! $this->hasInfolist()) {
            $this->fillForm();
        }
    }

    /**
     * @return class-string
     */
    public static function getReverseResource(): string
    {
        return static::$reverseResource;
    }

    protected function getHeaderActions(): array
    {
        return [
            ChatterAction::make()
                ->resource($this->getResource())
                ->activityPlans($this->getRecord()->activityPlans()),
            BaseActions\PrintAndSendAction::make(),
            // IZ-5 (invoice parity plan): Zoho's Reminders menu. Each item keeps its own
            // visibility; the group hides when none is shown.
            ActionGroup::make([
                BaseActions\SendReminderAction::make(),
                BaseActions\StopRemindersAction::make(),
                BaseActions\ExpectedPaymentAction::make(),
            ])
                ->label(__('accounts::filament/resources/invoice/actions/follow-up.menu'))
                ->icon('heroicon-o-bell')
                ->color('gray')
                ->button(),
            // IZ-8 (invoice parity plan): Zoho's Share menu.
            ActionGroup::make([
                BaseActions\ShareLinkAction::make(),
                BaseActions\DisableShareLinksAction::make(),
            ])
                ->label(__('accounts::filament/resources/invoice/actions/share.menu'))
                ->icon('heroicon-o-share')
                ->color('gray')
                ->button(),
            BaseActions\PreviewAction::make()
                ->setTemplate('accounts::invoice/actions/preview.index'),
            // Till receipt for a sale paid at once (user, 2026-11-22, "New
            // direct sale"). The Preview action's own visibility (posted only)
            // and print path, with a narrow template.
            BaseActions\PreviewAction::make('printReceipt')
                ->setTemplate('accounts::invoice/actions/receipt.index')
                ->label(__('accounts::filament/resources/invoice/pages/create-invoice.receipt.label'))
                ->modalHeading(__('accounts::filament/resources/invoice/pages/create-invoice.receipt.heading'))
                ->icon('heroicon-o-receipt-percent'),
            BaseActions\PayAction::make(),
            BaseActions\ConfirmAction::make(),
            BaseActions\CancelAction::make(),
            BaseActions\SetAsCheckedAction::make(),
            BaseActions\ReverseAction::make()
                ->setResource(static::getReverseResource())
                ->label(__('accounts::filament/resources/invoice/pages/view-invoice.header-actions.reverse.label'))
                ->modalHeading(__('accounts::filament/resources/invoice/pages/view-invoice.header-actions.reverse.modal-heading')),
            BaseActions\ResetToDraftAction::make(),
            // IZ-7 (invoice parity plan): Zoho's More menu. Plugins that depend on
            // Accounts add their own items (Invoices: Make recurring;
            // Accounting: View journal entry) so Accounts names neither.
            ActionGroup::make([
                BaseActions\WriteOffAction::make(),
                BaseActions\CloneAction::make(),
                ...InvoiceSchemaRegistry::renderActions('view.more', $this->getRecord()),
            ])
                ->label(__('accounts::filament/resources/invoice/actions/more.menu'))
                ->icon('heroicon-o-ellipsis-horizontal')
                ->color('gray')
                ->button(),
            DeleteAction::make()
                ->hidden(fn (Move $record): bool => $record->state == MoveState::POSTED)
                // As on EditInvoice: a plugin's questions before the delete
                // (Sales: also cancel the order?), answers handed back after.
                ->schema(fn (Move $record): array => InvoiceSchemaRegistry::renderForm('delete', [$record]))
                ->after(fn (Move $record, array $data) => InvoicesDeletedFromScreen::dispatch([$record->getKey()], $data))
                ->successNotification(
                    Notification::make()
                        ->success()
                        ->title(__('accounts::filament/resources/invoice/pages/view-invoice.header-actions.delete.notification.title'))
                        ->body(__('accounts::filament/resources/invoice/pages/view-invoice.header-actions.delete.notification.body'))
                ),
        ];
    }
}
