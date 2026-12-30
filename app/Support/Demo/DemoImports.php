<?php

namespace App\Support\Demo;

use Systems365\Account\Enums\JournalType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Expense;
use Systems365\Inventory\Services\StockValuation;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Enums\QtyReceivedMethod;
use Systems365\Purchase\Facades\PurchaseOrder as PurchaseOrderFacade;
use Systems365\Purchase\Models\LandedCost;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Models\OrderLine;
use Systems365\Purchase\Services\GoodsReceiver;
use Systems365\Purchase\Services\LandedCosts;
use Systems365\Support\Models\Currency;
use Systems365\Support\Models\CurrencyRate;

/**
 * Imports in a foreign currency with landed costs (plan 06, any profile).
 * Reads the profile's extras key `imports`:
 * ['currency' => ISO code, 'rate' => foreign units per company unit,
 *  'orders' => list<[supplier index, list<[product index, quantity, unit
 *  cost in that currency]>]>, 'charges' => list<[label, amount in company
 *  currency]>].
 *
 * Each order is confirmed, received through Goods received and billed in
 * its own currency at the company's own rate row; each charge is an expense
 * (ExpenseRecorder) added to the stock cost of every import through
 * LandedCosts::applyExpense(), shared by received value.
 *
 * Landed costs exist only in a perpetual company, and switching a company to
 * perpetual is a Super Admin decision on Inventory settings (AGENTS.md: a
 * production data change, ask first). So this section does not switch: it
 * is skipped until the company is perpetual, then a later run adds it.
 */
class DemoImports
{
    public function run(DemoPopulator $demo): string
    {
        $imports = $demo->profile()->extras()['imports'] ?? null;

        if (! $imports || ! $demo->installedPlugin('purchases') || ! $demo->installedPlugin('inventories')) {
            return 'skipped: this demo has no imports.';
        }

        $companyId = $demo->company()->id;

        if (Order::withoutGlobalScopes()->where('company_id', $companyId)->where('origin', 'like', DemoPopulator::REF.'IMP%')->exists()) {
            return 'skipped: imports already there.';
        }

        if (! StockValuation::isPerpetual($companyId)) {
            return 'skipped: landed costs need perpetual stock valuation. A Super Admin switches it on Inventory > Settings > Stock valuation, then run this section again.';
        }

        $currency = Currency::query()->where('name', $imports['currency'])->first()
            ?? throw new \RuntimeException("Currency {$imports['currency']} not found.");

        // The company's own rate (Currency::resolveRate() reads it before the
        // shared ones), dated before the first order.
        $firstDate = now()->subDays(150)->startOfDay();

        if (! CurrencyRate::withoutGlobalScopes()->where('company_id', $companyId)->where('currency_id', $currency->id)->exists()) {
            CurrencyRate::query()->create([
                'name'        => $firstDate->copy()->subDay()->toDateString(),
                'rate'        => $imports['rate'],
                'currency_id' => $currency->id,
                'company_id'  => $companyId,
            ]);
        }

        $products = $demo->profile()->products();
        $suppliers = $demo->profile()->suppliers();
        $orderIds = [];

        foreach ($imports['orders'] as $index => [$supplier, $lines]) {
            $date = $firstDate->copy()->addDays($index * 45)->setTime(9, 0);
            $partner = $demo->contact($suppliers[$supplier][0]) ?? throw new \RuntimeException('Run the contacts section first.');

            $order = Order::query()->create([
                'company_id'  => $companyId,
                'partner_id'  => $partner->id,
                'currency_id' => $currency->id,
                'user_id'     => $demo->user()->id,
                'ordered_at'  => $date,
                'origin'      => sprintf('%sIMP%02d', DemoPopulator::REF, $index + 1),
                'state'       => OrderState::DRAFT,
            ]);

            foreach ($lines as [$productIndex, $quantity, $unitCost]) {
                $product = $demo->product($products[$productIndex][0]) ?? throw new \RuntimeException('Run the products section first.');

                OrderLine::query()->create([
                    'order_id'            => $order->id,
                    'company_id'          => $companyId,
                    'partner_id'          => $partner->id,
                    'currency_id'         => $currency->id,
                    'state'               => OrderState::DRAFT->value,
                    'product_id'          => $product->id,
                    'name'                => $product->name,
                    'uom_id'              => $product->uom_po_id ?? $product->uom_id,
                    'product_qty'         => $quantity,
                    'product_uom_qty'     => $quantity,
                    'price_unit'          => $unitCost,
                    'discount'            => 0,
                    'planned_at'          => $date->copy()->addDays(30),
                    'qty_received_method' => QtyReceivedMethod::STOCK_MOVE,
                ]);
            }

            $order = PurchaseOrderFacade::confirmPurchaseOrder(PurchaseOrderFacade::computePurchaseOrder($order->refresh()));
            app(GoodsReceiver::class)->receive($order->refresh());

            PurchaseOrderFacade::createPurchaseOrderBill($order->refresh());
            $bill = $order->refresh()->accountMoves()->orderByDesc('id')->firstOrFail();
            $bill = AccountFacade::confirmMove($demo->backdate($bill, $date, 60));
            $demo->pay($bill, (float) $bill->refresh()->amount_total, $date->copy()->addDays(10));

            $orderIds[] = $order->id;
        }

        $recorder = $demo->expenses();
        $account = $recorder->accountsQuery($companyId)->orderBy('code')->first();
        $bank = $demo->journal(JournalType::BANK);

        if (! $account || ! $bank) {
            throw new \RuntimeException('No expense account or bank journal: run the accounting section first.');
        }

        $landed = 0;

        foreach ($imports['charges'] ?? [] as $index => [$label, $amount]) {
            $expense = $recorder->create([
                'date'               => $firstDate->copy()->addDays(count($imports['orders']) * 45)->toDateString(),
                'amount'             => $amount,
                'expense_account_id' => $account->id,
                'journal_id'         => $bank->id,
                'reference'          => sprintf('%sLC%02d', DemoPopulator::REF, $index + 1),
                'note'               => $label,
            ], $companyId);

            app(LandedCosts::class)->applyExpense(Expense::withoutGlobalScopes()->findOrFail($expense->getKey()), $orderIds, LandedCost::SPLIT_BY_VALUE);
            $landed++;
        }

        return count($orderIds)." import order(s) in {$imports['currency']} received, billed and paid; {$landed} charge(s) added to their stock cost.";
    }
}
