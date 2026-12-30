<?php

namespace App\Support\Demo;

use Systems365\Account\Enums\JournalType;
use Systems365\Invoice\Models\RecurringInvoiceTemplate;
use Systems365\Invoice\Models\RecurringInvoiceTemplateLine;
use Systems365\Invoice\Services\RecurringInvoiceService;
use Systems365\PluginManager\Support\PluginEntitlement;

/**
 * A monthly maintenance contract, with its two past invoices issued by the
 * recurring invoice service ("Create the next invoice now"), never by hand:
 * the service numbers the periods and refuses one twice.
 */
class DemoRecurring
{
    public const NAME = 'Monthly Maintenance Contract';

    public function run(DemoPopulator $demo): string
    {
        $companyId = $demo->company()->id;

        if (! $demo->installedPlugin('invoices') || ! PluginEntitlement::enabledForCompany('invoices', $companyId)) {
            return 'skipped: Invoices is not available for this company.';
        }

        if (RecurringInvoiceTemplate::withoutGlobalScopes()->where('company_id', $companyId)->where('name', self::NAME)->exists()) {
            return 'skipped: the recurring invoice is already there.';
        }

        $customer = $demo->contact($demo->profile()->customers()[2][0]);
        $journal = $demo->journal(JournalType::SALE);

        if (! $customer || ! $journal) {
            return 'skipped: run the "accounting" and "contacts" sections first.';
        }

        $template = RecurringInvoiceTemplate::query()->create([
            'company_id'        => $companyId,
            'partner_id'        => $customer->id,
            'journal_id'        => $journal->id,
            'currency_id'       => $demo->company()->currency_id,
            'invoice_user_id'   => $demo->user()->id,
            'name'              => self::NAME,
            'frequency'         => 'monthly',
            'next_invoice_date' => now()->subMonths(2)->startOfMonth()->toDateString(),
            'state'             => 'active',
            'auto_email'        => false,
            'narration'         => 'Monthly servicing of the water treatment and bagging equipment.',
        ]);

        RecurringInvoiceTemplateLine::query()->create([
            'recurring_template_id' => $template->id,
            'name'                  => 'Equipment maintenance - monthly contract',
            'quantity'              => 1,
            'price_unit'            => 1500,
        ]);

        $service = app(RecurringInvoiceService::class);

        foreach ([1, 2] as $run) {
            $invoice = $service->generateNow($template->refresh(), $demo->user());

            // The service records a refusal on the template instead of
            // throwing; it is surfaced here so the section is reported failed.
            if (! $invoice) {
                throw new \RuntimeException('Recurring invoice refused: '.($template->refresh()->last_failure_reason ?? 'no reason given'));
            }
        }

        return 'monthly contract for '.$customer->name.' with 2 invoices issued.';
    }
}
