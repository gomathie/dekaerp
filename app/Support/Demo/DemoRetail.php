<?php

namespace App\Support\Demo;

use Illuminate\Support\Carbon;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\PaymentWaysProvisioner;
use Systems365\Account\Services\QuickPayment;
use Systems365\Sale\Enums\AdvancedPayment;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Facades\SaleOrder as SaleOrderFacade;
use Systems365\Sale\Models\Order;

/**
 * Counter sales and repairs (plan 06, any profile). Reads the profile's
 * extras keys:
 * - `walk_in`: ['customer' => customer index, 'sales' => list<[product
 *   index, quantity, 'cash'|'momo']>]: each sale is delivered from stock,
 *   invoiced and paid at once through QuickPayment::confirmAndPay(), the
 *   service behind Paid now on a direct sale.
 * - `repairs`: list<[customer index, labour product index, part product
 *   index]>: labour plus the part used, delivered and invoiced; the last
 *   one is credited as a faulty part returned.
 *
 * Paid now is asked again by QuickPayment::mayRecordPayment(), so the demo
 * login needs the payment permission like any clerk.
 */
class DemoRetail
{
    public function run(DemoPopulator $demo): string
    {
        $extras = $demo->profile()->extras();
        $walkIn = $extras['walk_in'] ?? null;
        $repairs = $extras['repairs'] ?? [];

        if ((! $walkIn && $repairs === []) || ! $demo->installedPlugin('sales')) {
            return 'skipped: this demo has no counter sales.';
        }

        if (Order::withoutGlobalScopes()->where('company_id', $demo->company()->id)->where('client_order_ref', 'like', DemoPopulator::REF.'W%')->exists()) {
            return 'skipped: counter sales already there.';
        }

        $sales = app(DemoSales::class)->using($demo);
        $products = $demo->profile()->products();
        $customers = $demo->profile()->customers();
        $parts = [];

        if ($walkIn) {
            $customer = $demo->contact($customers[$walkIn['customer']][0]) ?? throw new \RuntimeException('Run the contacts section first.');
            $paid = ['cash' => 0, 'momo' => 0];

            foreach ($walkIn['sales'] as $index => [$product, $quantity, $way]) {
                $date = now()->subDays(40 - $index * 5)->setTime(11, 30);
                $order = $sales->order($customer, $date, sprintf('%sW%02d', DemoPopulator::REF, $index + 1), OrderState::DRAFT);
                $sales->line($order, $products[$product][0], $quantity, $products[$product][2]);

                $this->payNow($demo, $this->invoice($demo, $sales, $order, $date), $way);
                $paid[$way]++;
            }

            $parts[] = sprintf('%d walk-in sale(s) paid at once (%d cash, %d Mobile Money).', count($walkIn['sales']), $paid['cash'], $paid['momo']);
        }

        $lastRepair = null;

        foreach ($repairs as $index => [$customerIndex, $labour, $part]) {
            $date = now()->subDays(30 - $index * 8)->setTime(15, 0);
            $customer = $demo->contact($customers[$customerIndex][0]) ?? throw new \RuntimeException('Run the contacts section first.');
            $order = $sales->order($customer, $date, sprintf('%sW%02d', DemoPopulator::REF, 50 + $index), OrderState::DRAFT);
            $sales->line($order, $products[$labour][0], 1, $products[$labour][2]);
            $sales->line($order, $products[$part][0], 1, $products[$part][2]);

            $invoice = $this->invoice($demo, $sales, $order, $date);

            // The last job is the faulty part brought back: posted on
            // account, then credited, never paid.
            if ($index === count($repairs) - 1) {
                $lastRepair = AccountFacade::confirmMove($invoice);

                continue;
            }

            $this->payNow($demo, $invoice, 'cash');
        }

        if ($repairs !== []) {
            $parts[] = count($repairs).' repair job(s) invoiced with their parts.';
        }

        if ($lastRepair) {
            $demo->creditNote($lastRepair->refresh());
            $parts[] = '1 credit note for a faulty part returned.';
        }

        return implode(' ', $parts);
    }

    /** Confirms, delivers and invoices the order; the invoice stays a draft. */
    protected function invoice(DemoPopulator $demo, DemoSales $sales, Order $order, Carbon $date): Move
    {
        $order = SaleOrderFacade::confirmSaleOrder(SaleOrderFacade::computeSaleOrder($order->refresh()));
        $sales->deliver($order);

        SaleOrderFacade::createInvoice($order->refresh(), ['advance_payment_method' => AdvancedPayment::DELIVERED->value]);

        return $demo->backdate($order->refresh()->accountMoves()->orderByDesc('id')->firstOrFail(), $date, 0);
    }

    protected function payNow(DemoPopulator $demo, Move $invoice, string $way): Move
    {
        $journal = $way === 'momo'
            ? $demo->journal(JournalType::BANK, PaymentWaysProvisioner::MOBILE_MONEY_CODE)
            : $demo->journal(JournalType::CASH);

        if (! $journal) {
            throw new \RuntimeException('No cash or Mobile Money journal: run the accounting section first.');
        }

        return app(QuickPayment::class)->confirmAndPay($invoice->refresh(), (int) $journal->id);
    }
}
