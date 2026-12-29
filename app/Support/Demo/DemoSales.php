<?php

namespace App\Support\Demo;

use Illuminate\Support\Carbon;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Move;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Models\Operation;
use Systems365\Partner\Models\Partner;
use Systems365\Sale\Enums\AdvancedPayment;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Facades\SaleOrder as SaleOrderFacade;
use Systems365\Sale\Models\Order;
use Systems365\Sale\Models\OrderLine;
use Systems365\Sale\Services\QuotationOutcomeMarker;

/**
 * Sales history: confirmed orders delivered, invoiced and paid (in full,
 * in part or not yet, so some are overdue), quotations sent, won and lost,
 * and one credit note. Every step is the Sales and Accounts services the
 * screens call.
 */
class DemoSales
{
    protected DemoPopulator $demo;

    public function run(DemoPopulator $demo): string
    {
        $this->demo = $demo;

        if (! $demo->installedPlugin('sales')) {
            return 'skipped: Sales is not installed.';
        }

        if (Order::withoutGlobalScopes()->where('company_id', $demo->company()->id)->where('client_order_ref', 'like', DemoPopulator::REF.'S%')->exists()) {
            return 'skipped: sales history already there.';
        }

        $goods = array_values(array_filter(DemoData::PRODUCTS, fn (array $row): bool => ! $row[5]));
        $invoices = [];

        // 12 orders over six months, two lines each.
        for ($i = 0; $i < 12; $i++) {
            $date = now()->subDays(170 - $i * 14)->setTime(10, 0);
            $customer = $this->customer($i);
            $first = $goods[$i % count($goods)];
            $second = $goods[($i + 3) % count($goods)];

            $order = $this->order($customer, $date, sprintf('%sS%02d', DemoPopulator::REF, $i + 1), OrderState::DRAFT);
            $this->line($order, $first[0], 10 + ($i % 5) * 5, $first[2]);
            $this->line($order, $second[0], 5 + ($i % 3) * 2, $second[2]);

            $order = SaleOrderFacade::confirmSaleOrder(SaleOrderFacade::computeSaleOrder($order->refresh()));
            $this->deliver($order);

            SaleOrderFacade::createInvoice($order->refresh(), ['advance_payment_method' => AdvancedPayment::DELIVERED->value]);
            $invoice = $order->refresh()->accountMoves()->orderByDesc('id')->firstOrFail();
            $invoice = AccountFacade::confirmMove($demo->backdate($invoice, $date));
            $invoices[] = [$invoice, $date];

            if ($i === 0) {
                app(QuotationOutcomeMarker::class)->markWon($order->refresh(), $demo->user());
            }
        }

        // Older invoices paid in full, a few in part, the newest left open
        // (the oldest open ones are past their due date).
        foreach ($invoices as $index => [$invoice, $date]) {
            $total = (float) $invoice->refresh()->amount_total;

            match (true) {
                $index < 6                 => $demo->pay($invoice, $total, $date->copy()->addDays(12)),
                in_array($index, [6, 8])   => $demo->pay($invoice, round($total * 0.4, 2), $date->copy()->addDays(10), \Systems365\Account\Enums\JournalType::BANK, \Systems365\Account\Services\PaymentWaysProvisioner::MOBILE_MONEY_CODE),
                default                    => null,
            };
        }

        $demo->creditNote($invoices[7][0]->refresh());

        // Quotations: one sent and still valid, one sent and expired (lost),
        // and one draft.
        $sent = $this->order($this->customer(12), now()->subDays(5), DemoPopulator::REF.'Q01', OrderState::SENT, now()->addDays(25));
        $this->line($sent, DemoData::PRODUCTS[7][0], 4, DemoData::PRODUCTS[7][2]);
        SaleOrderFacade::computeSaleOrder($sent->refresh());

        $expired = $this->order($this->customer(13), now()->subDays(60), DemoPopulator::REF.'Q02', OrderState::SENT, now()->subDays(30));
        $this->line($expired, DemoData::PRODUCTS[6][0], 50, DemoData::PRODUCTS[6][2]);
        SaleOrderFacade::computeSaleOrder($expired->refresh());
        app(QuotationOutcomeMarker::class)->markLost($expired->refresh(), $demo->user());

        $draft = $this->order($this->customer(14), now()->subDay(), DemoPopulator::REF.'Q03', OrderState::DRAFT, now()->addDays(30));
        $this->line($draft, DemoData::PRODUCTS[10][0], 12, DemoData::PRODUCTS[10][2]);
        SaleOrderFacade::computeSaleOrder($draft->refresh());

        return '12 orders delivered and invoiced, 6 paid, 2 part paid, 1 credit note, 3 quotations.';
    }

    protected function customer(int $index): Partner
    {
        return $this->demo->contact(DemoData::CUSTOMERS[$index % count(DemoData::CUSTOMERS)][0])
            ?? throw new \RuntimeException('Run the contacts section first.');
    }

    protected function order(Partner $customer, Carbon $date, string $reference, OrderState $state, ?Carbon $validUntil = null): Order
    {
        return Order::query()->create([
            'company_id'          => $this->demo->company()->id,
            'partner_id'          => $customer->id,
            'partner_invoice_id'  => $customer->id,
            'partner_shipping_id' => $customer->id,
            'currency_id'         => $this->demo->company()->currency_id,
            'user_id'             => $this->demo->user()->id,
            'date_order'          => $date,
            'validity_date'       => ($validUntil ?? $date->copy()->addDays(30))->toDateString(),
            'client_order_ref'    => $reference,
            'state'               => $state,
        ]);
    }

    protected function line(Order $order, string $productName, float $quantity, float $price): OrderLine
    {
        $product = $this->demo->product($productName) ?? throw new \RuntimeException('Run the products section first.');

        return OrderLine::query()->create([
            'order_id'         => $order->id,
            'company_id'       => $order->company_id,
            'currency_id'      => $order->currency_id,
            'order_partner_id' => $order->partner_id,
            'salesman_id'      => $order->user_id,
            'state'            => $order->state,
            'product_id'       => $product->id,
            'name'             => $product->name,
            'product_uom_id'   => $product->uom_id,
            'product_uom_qty'  => $quantity,
            'product_qty'      => $quantity,
            'price_unit'       => $price,
            'discount'         => 0,
            'customer_lead'    => 0,
        ]);
    }

    /** Validates the order's ready deliveries, as the Validate button does. */
    protected function deliver(Order $order): void
    {
        for ($leg = 0; $leg < 4; $leg++) {
            $ready = Operation::withoutGlobalScopes()
                ->where('sale_order_id', $order->id)
                ->whereNotIn('state', [OperationState::DONE, OperationState::CANCELED])
                ->orderBy('id')
                ->first();

            if (! $ready) {
                return;
            }

            // As the Check availability button does before Validate: a
            // delivery completes only what is reserved.
            Inventory::reserveTransfer($ready);

            // Nothing on hand for what is left (a backorder): it stays
            // open, as it would for a real customer, instead of failing.
            if (! \Systems365\Inventory\Models\Move::withoutGlobalScopes()->where('operation_id', $ready->id)->where('quantity', '>', 0)->exists()) {
                return;
            }

            Inventory::completeTransfer($ready->refresh());
        }
    }
}
