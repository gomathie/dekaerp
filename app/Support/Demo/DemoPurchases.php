<?php

namespace App\Support\Demo;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Expense;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Enums\QtyReceivedMethod;
use Systems365\Purchase\Facades\PurchaseOrder as PurchaseOrderFacade;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Models\OrderLine;
use Systems365\Purchase\Services\GoodsReceiver;
use Systems365\Support\Support\CompanyStorage;

/**
 * Buying history: requests for quotation, confirmed orders received
 * through Goods received, bills posted and paid, and running costs
 * recorded through the expense recorder.
 */
class DemoPurchases
{
    protected DemoPopulator $demo;

    public function run(DemoPopulator $demo): string
    {
        $this->demo = $demo;
        $parts = [];

        if ($demo->installedPlugin('purchases')) {
            $parts[] = $this->orders();
        }

        if ($demo->installedPlugin('invoices')) {
            $parts[] = $this->expenses();
        }

        return $parts === [] ? 'skipped: Purchases and Invoices are not installed.' : implode(' ', $parts);
    }

    protected function orders(): string
    {
        $companyId = $this->demo->company()->id;

        if (Order::withoutGlobalScopes()->where('company_id', $companyId)->where('origin', 'like', DemoPopulator::REF.'P%')->exists()) {
            return 'Purchase history already there.';
        }

        // Supplier, product, quantity; the cost is the product's.
        $plan = $this->demo->profile()->purchasePlan();
        $requests = max(0, count($plan) - 2);

        foreach ($plan as $index => [$supplier, $product, $quantity]) {
            $date = now()->subDays(175 - $index * 21)->setTime(9, 0);
            $row = $this->demo->profile()->products()[$product];
            $order = $this->order($supplier, $date, sprintf('%sP%02d', DemoPopulator::REF, $index + 1));
            $this->line($order, $row[0], $quantity, $row[3], $date);
            $order = PurchaseOrderFacade::computePurchaseOrder($order->refresh());

            // The newest two stay requests for quotation.
            if ($index >= $requests) {
                continue;
            }

            $order = PurchaseOrderFacade::confirmPurchaseOrder($order->refresh());
            app(GoodsReceiver::class)->receive($order->refresh());

            PurchaseOrderFacade::createPurchaseOrderBill($order->refresh());
            $bill = $order->refresh()->accountMoves()->orderByDesc('id')->firstOrFail();
            $bill = AccountFacade::confirmMove($this->demo->backdate($bill, $date));

            // The four oldest bills are paid; the rest wait.
            if ($index < 4) {
                $this->demo->pay($bill, (float) $bill->refresh()->amount_total, $date->copy()->addDays(20));
            }
        }

        return count($plan).' purchase orders ('.$requests.' received and billed, '.min(4, $requests).' bills paid, '.(count($plan) - $requests).' requests for quotation).';
    }

    protected function order(int $supplier, Carbon $date, string $origin): Order
    {
        $partner = $this->demo->contact($this->demo->profile()->suppliers()[$supplier][0]) ?? throw new \RuntimeException('Run the contacts section first.');

        return Order::query()->create([
            'company_id'  => $this->demo->company()->id,
            'partner_id'  => $partner->id,
            'currency_id' => $this->demo->company()->currency_id,
            'user_id'     => $this->demo->user()->id,
            'ordered_at'  => $date,
            'origin'      => $origin,
            'state'       => OrderState::DRAFT,
        ]);
    }

    protected function line(Order $order, string $productName, float $quantity, float $price, Carbon $date): OrderLine
    {
        $product = $this->demo->product($productName) ?? throw new \RuntimeException('Run the products section first.');

        return OrderLine::query()->create([
            'order_id'        => $order->id,
            'company_id'      => $order->company_id,
            'partner_id'      => $order->partner_id,
            'currency_id'     => $order->currency_id,
            'state'           => OrderState::DRAFT->value,
            'product_id'      => $product->id,
            'name'            => $product->name,
            'uom_id'          => $product->uom_po_id ?? $product->uom_id,
            'product_qty'     => $quantity,
            'product_uom_qty' => $quantity,
            'price_unit'      => $price,
            'discount'        => 0,
            'planned_at'      => $date->copy()->addDays(3),
            // As the API and the form set it: received goods count from the
            // receipt, so the bill is for what came in.
            'qty_received_method' => QtyReceivedMethod::STOCK_MOVE,
        ]);
    }

    protected function expenses(): string
    {
        $companyId = $this->demo->company()->id;

        if (Expense::withoutGlobalScopes()->where('company_id', $companyId)->where('reference', 'like', DemoPopulator::REF.'E%')->exists()) {
            return 'Expenses already there.';
        }

        $recorder = $this->demo->expenses();
        $account = $recorder->accountsQuery($companyId)->orderBy('code')->first();
        $cash = $this->demo->journal(JournalType::CASH) ?? $this->demo->journal(JournalType::BANK);

        if (! $account || ! $cash) {
            throw new \RuntimeException('No expense account or cash journal: run the accounting section first.');
        }

        $costs = $this->demo->profile()->expenses();

        $receipts = [];

        try {
            foreach ($costs as $index => [$label, $amount]) {
                $receipt = null;

                if ($this->demo->profile()->extras()['expense_receipts'] ?? false) {
                    $path = tempnam(sys_get_temp_dir(), 'demo-receipt-');

                    if ($path === false) {
                        throw new \RuntimeException('Could not prepare the demo receipt.');
                    }

                    try {
                        $html = '<h1>Sample receipt</h1><p>'.e($label).'</p><p>'.e($this->demo->company()->currency?->name).' '.e(number_format($amount, 2)).'</p><p>Fictitious demo document</p>';
                        if (file_put_contents($path, Pdf::loadHTML($html)->output()) === false) {
                            throw new \RuntimeException('Could not prepare the demo receipt.');
                        }
                        $receipt = $recorder->storeReceipt(new UploadedFile($path, 'sample-receipt.pdf', 'application/pdf', null, true), $companyId);
                        $receipts[] = $receipt;
                    } finally {
                        @unlink($path);
                    }
                }

                $recorder->create([
                    'date'               => now()->subDays(165 - $index * 16)->toDateString(),
                    'amount'             => $amount,
                    'expense_account_id' => $account->id,
                    'journal_id'         => $cash->id,
                    'reference'          => sprintf('%sE%02d', DemoPopulator::REF, $index + 1),
                    'note'               => $label,
                    'receipt_path'       => $receipt,
                    'receipt_name'       => $receipt ? 'sample-receipt.pdf' : null,
                ], $companyId);
            }
        } catch (\Throwable $exception) {
            // Files are outside the section's database transaction; remove
            // only files created by this run when a later expense fails.
            if ($receipts !== []) {
                $deleted = CompanyStorage::run($companyId, fn () => Storage::disk('public')->delete($receipts));

                if (! $deleted) {
                    throw new \RuntimeException('Could not remove demo receipts after an expense failed.', 0, $exception);
                }
            }

            throw $exception;
        }

        return count($costs).' expenses recorded.';
    }
}
