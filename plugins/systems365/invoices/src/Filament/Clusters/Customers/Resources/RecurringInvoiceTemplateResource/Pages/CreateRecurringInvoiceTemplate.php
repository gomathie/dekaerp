<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources\RecurringInvoiceTemplateResource\Pages;

use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\RecurringInvoiceTemplateResource;
use Systems365\Invoice\Models\RecurringInvoiceTemplate;

class CreateRecurringInvoiceTemplate extends CreateRecord
{
    protected static string $resource = RecurringInvoiceTemplateResource::class;

    protected function fillForm(): void
    {
        $this->callHook('beforeFill');

        // Null, not []: only a null fill applies the fields' defaults.
        $values = $this->valuesFromInvoice();
        $this->form->fill($values === [] ? null : $values);

        $this->callHook('afterFill');
    }

    /**
     * IZ-7 (invoice parity plan, "Make recurring"): start from an invoice's customer and
     * lines. The id in the address is only a pointer: the invoice is read
     * through the scoped model, so it must be one this person can see, in
     * the current company (the template is created there). Nothing is saved
     * here; the form's own rules still apply on save.
     *
     * @return array<string, mixed>
     */
    protected function valuesFromInvoice(): array
    {
        $id = request()->integer('from_invoice');

        if ($id <= 0) {
            return [];
        }

        $invoice = Move::query()
            ->whereKey($id)
            ->where('move_type', MoveType::OUT_INVOICE)
            ->where('state', '!=', MoveState::CANCEL)
            ->where('company_id', current_company_id())
            ->with(['lines.taxes', 'partner'])
            ->first();

        if (! $invoice) {
            return [];
        }

        $productLines = $invoice->lines->where('display_type', DisplayType::PRODUCT);

        // The template form has no account field, so a line without a
        // product would be booked on the journal's default account when the
        // invoice is generated. Leave it out and say so.
        $withProduct = $productLines->filter(fn ($line): bool => filled($line->product_id));

        if ($withProduct->count() < $productLines->count()) {
            Notification::make()
                ->warning()
                ->title(__('invoices::recurring.from-invoice.lines-left-out'))
                ->persistent()
                ->send();
        }

        return [
            'name'                    => __('invoices::recurring.from-invoice.name', [
                'customer' => (string) $invoice->partner?->name,
                'number'   => (string) $invoice->name,
            ]),
            'partner_id'              => $invoice->partner_id,
            'journal_id'              => $invoice->journal_id,
            'currency_id'             => $invoice->currency_id,
            'invoice_user_id'         => auth()->id(),
            'invoice_payment_term_id' => $invoice->invoice_payment_term_id,
            'frequency'               => 'monthly',
            'next_invoice_date'       => ($invoice->invoice_date ?? today())->copy()->addMonthNoOverflow()->toDateString(),
            'auto_email'              => false,
            'narration'               => $invoice->narration,
            'lines'                   => $withProduct->sortBy('sort')->values()->map(fn ($line): array => [
                'product_id' => $line->product_id,
                'name'       => $line->name,
                'quantity'   => $line->quantity,
                'price_unit' => $line->price_unit,
                'discount'   => $line->discount ?? 0,
                'taxes'      => $line->taxes->modelKeys(),
            ])->all(),
        ];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['company_id'] = current_company_id();
        $data['state'] = 'active';
        $data['invoice_user_id'] ??= auth()->id();

        return $data;
    }

    protected function handleRecordCreation(array $data): RecurringInvoiceTemplate
    {
        return RecurringInvoiceTemplate::create($data);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
