<?php

namespace App\Support\Demo;

use Systems365\Account\Enums\MoveState;
use Systems365\Account\Services\InvoiceFollowUps;
use Systems365\Sale\Models\Order;
use Systems365\Support\Enums\LetterType;
use Systems365\Support\Models\Letter;
use Systems365\Support\Policies\LetterPolicy;
use Systems365\Support\Services\LetterWriter;

/** Prepare follow-ups without sending email to fictitious demo contacts. */
class DemoInvoiceFollowUps
{
    public function run(DemoPopulator $demo): string
    {
        $companyId = (int) $demo->company()->id;

        if (! app(LetterPolicy::class)->createIn($demo->user(), $companyId, LetterType::LETTER)) {
            return 'skipped: the demo user may not write reminder letters.';
        }

        $created = 0;
        $orders = Order::withoutGlobalScopes()->where('company_id', $companyId)
            ->where('client_order_ref', 'like', DemoPopulator::REF.'HOURS-%')->get();

        foreach ($orders as $order) {
            $invoice = $order->accountMoves()->where('company_id', $companyId)->where('state', MoveState::POSTED)
                ->whereDate('invoice_date_due', '<', today())->first();

            if (! $invoice || (float) $invoice->amount_residual <= 0) {
                continue;
            }

            $subject = 'Payment reminder - '.$invoice->name;
            if (Letter::withoutGlobalScopes()->where('company_id', $companyId)->where('subject', $subject)->exists()) {
                continue;
            }

            $customer = $invoice->partner;
            if (! $customer || (int) $customer->company_id !== $companyId) {
                throw new \RuntimeException('The invoice customer is not in the demo company.');
            }

            app(InvoiceFollowUps::class)->setExpectedPayment($invoice, now()->addDays(7), 'Demo follow-up: payment expected next week.');
            app(LetterWriter::class)->create([
                'type'              => LetterType::LETTER->value,
                'subject'           => $subject,
                'recipient_name'    => $customer->name,
                'recipient_address' => $customer->city,
                'letter_date'       => now()->toDateString(),
                'body'              => "Dear client,\n\nPlease arrange payment of invoice ".$invoice->name.', due '.$invoice->invoice_date_due->toDateString().'. The outstanding amount is '.$demo->company()->currency?->name.' '.number_format((float) $invoice->amount_residual, 2).".\n\nYours sincerely,",
            ], false, $companyId, $demo->user());
            $created++;
        }

        return $created === 0 ? 'skipped: no new overdue invoice follow-ups.' : "{$created} overdue invoice follow-up(s) and reminder letter(s) prepared; no email sent.";
    }
}
