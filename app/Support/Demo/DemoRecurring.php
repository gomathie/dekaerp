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

        $profileContracts = $demo->profile()->extras()['recurring'] ?? null;
        if ($profileContracts === null && RecurringInvoiceTemplate::withoutGlobalScopes()->where('company_id', $companyId)->where('name', self::NAME)->exists()) {
            return 'skipped: the recurring invoice is already there.';
        }

        $contracts = $profileContracts ?? [[
            'name'      => self::NAME,
            'customer'  => 2,
            'narration' => 'Monthly servicing of the water treatment and bagging equipment.',
            'line'      => 'Equipment maintenance - monthly contract',
            'amount'    => 1500,
        ]];
        $journal = $demo->journal(JournalType::SALE);

        if (! $journal) {
            return 'skipped: run the "accounting" and "contacts" sections first.';
        }

        $created = 0;

        foreach ($contracts as $contract) {
            if (RecurringInvoiceTemplate::withoutGlobalScopes()->where('company_id', $companyId)->where('name', $contract['name'])->exists()) {
                continue;
            }

            $customerName = $demo->profile()->customers()[$contract['customer']][0] ?? null;
            $customer = $customerName ? $demo->contact($customerName) : null;

            if (! $customer) {
                if ($profileContracts === null) {
                    return 'skipped: run the "accounting" and "contacts" sections first.';
                }

                throw new \RuntimeException('A recurring contract customer is missing: run the contacts section first.');
            }

            $template = RecurringInvoiceTemplate::query()->create([
                'company_id'        => $companyId,
                'partner_id'        => $customer->id,
                'journal_id'        => $journal->id,
                'currency_id'       => $demo->company()->currency_id,
                'invoice_user_id'   => $demo->user()->id,
                'name'              => $contract['name'],
                'frequency'         => 'monthly',
                'next_invoice_date' => now()->subMonths(2)->startOfMonth()->toDateString(),
                'state'             => 'active',
                'auto_email'        => false,
                'narration'         => $contract['narration'],
            ]);

            $line = RecurringInvoiceTemplateLine::query()->create([
                'recurring_template_id' => $template->id,
                'name'                  => $contract['line'],
                'quantity'              => 1,
                'price_unit'            => $contract['amount'],
            ]);

            if (isset($demo->profile()->extras()['sale_tax'])) {
                $tax = app(DemoTaxes::class)->find($demo) ?? throw new \RuntimeException('Run the taxes section before issuing recurring invoices.');
                $line->taxes()->sync([$tax->id]);
            }

            $service = app(RecurringInvoiceService::class);

            foreach ([1, 2] as $run) {
                $invoice = $service->generateNow($template->refresh(), $demo->user());

                // The service records a refusal on the template instead of
                // throwing; it is surfaced here so the section is reported failed.
                if (! $invoice) {
                    throw new \RuntimeException('Recurring invoice refused: '.($template->refresh()->last_failure_reason ?? 'no reason given'));
                }
            }

            $created++;
        }

        if ($profileContracts === null) {
            return 'monthly contract for '.$customer->name.' with 2 invoices issued.';
        }

        return $created === 0 ? 'skipped: the recurring invoices are already there.' : "{$created} monthly contract(s) with 2 invoices each issued.";
    }
}
