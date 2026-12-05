<?php

namespace Systems365\Purchase\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Inventory\Models\CompanySetting as InventorySetting;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\ValuationLayer;
use Systems365\Inventory\Services\StockValuation;
use Systems365\PluginManager\Package;
use Systems365\Product\Models\Product;
use Systems365\Purchase\Models\OrderLine;
use Systems365\Support\Models\UOM;
use Throwable;

/**
 * Supplier bills that differ from the receipt they pay for (I1, user decision
 * 2026-12-01, docs/completed/inventory-plan.md §6.5): in a company that
 * values stock as it moves, the receipt books the goods at the purchase
 * order's price and the bill at its own; the gap would otherwise stay in
 * Stock Interim (Received) for ever. It goes into stock value for the goods
 * still on hand and to Cost of Goods Sold for those already sold.
 *
 * Worked out per purchase order line, from what is recorded rather than from
 * the event that triggered it, so running it again (a bill re-confirmed, a
 * second receipt, a bill reset to draft) posts only what is still missing:
 *
 *   matched   = min(received quantity, billed quantity)
 *   should be = matched x (bill price - receipt cost), company currency
 *   posted    = should be - already recorded for the line
 *
 * Only bill lines booked to the company's Stock Interim account count: a
 * bill entered before the company switched went to an expense account and
 * has no receipt value to correct. Everything is read past the scopes, for
 * the order line's own company: a listener runs as whoever acted.
 */
class BillPriceDifference
{
    /**
     * A bill posted, cancelled or reset: every order line it bills.
     */
    public function syncBill(Move $bill): void
    {
        if (! in_array($bill->move_type, [MoveType::IN_INVOICE, MoveType::IN_REFUND], true) || ! $this->applies((int) $bill->company_id)) {
            return;
        }

        $date = $bill->state === MoveState::POSTED && $bill->date ? Carbon::parse($bill->date) : now();

        $orderLineIds = MoveLine::withoutGlobalScopes()
            ->where('move_id', $bill->getKey())
            ->whereNotNull('purchase_order_line_id')
            ->distinct()
            ->pluck('purchase_order_line_id');

        $this->syncLines($orderLineIds->all(), $date, $bill->name ?: (string) $bill->getKey());
    }

    /**
     * A receipt completed after its bill: every order line it received.
     */
    public function syncOperation(Operation $operation): void
    {
        if (! $this->applies((int) $operation->company_id)) {
            return;
        }

        $orderLineIds = DB::table('inventories_moves')
            ->where('operation_id', $operation->getKey())
            ->whereNotNull('purchase_order_line_id')
            ->distinct()
            ->pluck('purchase_order_line_id');

        $this->syncLines($orderLineIds->all(), now(), (string) $operation->name);
    }

    /**
     * Bring one order line's recorded price difference to what it should be.
     */
    public function syncLine(OrderLine $line, CarbonInterface $date, string $label): void
    {
        $companyId = (int) $line->company_id;

        if (! $this->applies($companyId)) {
            return;
        }

        $product = Product::withoutGlobalScopes()->find($line->product_id);

        if (! $product || ! $product->is_storable) {
            return;
        }

        [$receivedQuantity, $receivedValue] = $this->received($companyId, (int) $line->getKey());
        [$billedQuantity, $billedValue] = $this->billed($companyId, $line, $product);

        $matched = min($receivedQuantity, $billedQuantity);

        $shouldBe = $matched > 0
            ? $matched * ($billedValue / $billedQuantity - $receivedValue / $receivedQuantity)
            : 0.0;

        $valuation = app(StockValuation::class);
        $missing = round($shouldBe - $valuation->recordedPriceDifference($companyId, (int) $line->getKey()), 2);

        if ($missing == 0.0) {
            return;
        }

        // A correction that brings a line back to zero (a bill reset to
        // draft) has nothing matched left; it still has to be split, over the
        // quantity received, which is what the earlier corrections covered.
        $over = $matched > 0 ? $matched : $receivedQuantity;

        $valuation->recordPriceDifference(
            companyId: $companyId,
            productId: (int) $product->getKey(),
            orderLineId: (int) $line->getKey(),
            difference: $missing,
            matchedQuantity: $over,
            date: $date,
            label: $label,
        );
    }

    /**
     * @param  array<int, int>  $orderLineIds
     */
    protected function syncLines(array $orderLineIds, CarbonInterface $date, string $label): void
    {
        foreach (OrderLine::withoutGlobalScopes()->whereKey($orderLineIds)->orderBy('id')->get() as $line) {
            try {
                $this->syncLine($line, $date, $label);
            } catch (Throwable $exception) {
                // The bill or receipt itself stays done: a failed correction
                // is reported, and the next bill or receipt for the line
                // recomputes it from the records, so nothing is lost.
                report($exception);
            }
        }
    }

    protected function applies(int $companyId): bool
    {
        return $companyId > 0
            && Package::isPluginInstalled('inventories')
            && StockValuation::isPerpetual($companyId);
    }

    /**
     * Quantity and value the receipts booked for the line (returns to the
     * vendor taken off), in the product's unit and the company currency.
     *
     * @return array{0: float, 1: float}
     */
    protected function received(int $companyId, int $orderLineId): array
    {
        $row = ValuationLayer::query()->withoutGlobalScopes()
            ->join('inventories_moves', 'inventories_moves.id', '=', 'inventories_valuation_layers.move_id')
            ->where('inventories_valuation_layers.company_id', $companyId)
            ->where('inventories_moves.purchase_order_line_id', $orderLineId)
            ->whereIn('inventories_valuation_layers.kind', [ValuationLayer::RECEIPT, ValuationLayer::RETURN_OUT])
            ->selectRaw('COALESCE(SUM(inventories_valuation_layers.quantity), 0) as quantity, COALESCE(SUM(inventories_valuation_layers.value), 0) as value')
            ->first();

        return [(float) $row->quantity, (float) $row->value];
    }

    /**
     * Quantity and amount the posted bills (less credit notes) booked to
     * Stock Interim for the line, in the product's unit and the company
     * currency (the line's balance, net of discount, without tax).
     *
     * @return array{0: float, 1: float}
     */
    protected function billed(int $companyId, OrderLine $line, Product $product): array
    {
        $interimAccountId = InventorySetting::forCompany($companyId)->stock_input_account_id;

        if (! $interimAccountId) {
            return [0.0, 0.0];
        }

        $billLines = MoveLine::withoutGlobalScopes()
            ->join('accounts_account_moves', 'accounts_account_moves.id', '=', 'accounts_account_move_lines.move_id')
            ->where('accounts_account_moves.company_id', $companyId)
            ->where('accounts_account_moves.state', MoveState::POSTED->value)
            ->whereIn('accounts_account_moves.move_type', [MoveType::IN_INVOICE->value, MoveType::IN_REFUND->value])
            ->where('accounts_account_move_lines.purchase_order_line_id', $line->getKey())
            ->where('accounts_account_move_lines.account_id', $interimAccountId)
            ->select('accounts_account_move_lines.quantity', 'accounts_account_move_lines.balance', 'accounts_account_move_lines.uom_id', 'accounts_account_moves.move_type')
            ->get();

        $productUom = $product->uom_id ? UOM::withoutGlobalScopes()->find($product->uom_id) : null;
        $quantity = 0.0;
        $value = 0.0;

        foreach ($billLines as $billLine) {
            $lineQuantity = abs((float) $billLine->quantity);
            $lineUom = $billLine->uom_id ? UOM::withoutGlobalScopes()->find($billLine->uom_id) : null;

            if ($lineUom && $productUom && $lineUom->getKey() !== $productUom->getKey()) {
                $lineQuantity = (float) $lineUom->computeQuantity($lineQuantity, $productUom, false);
            }

            // A credit note gives goods back: its quantity counts against
            // the bills, and its balance is already negative.
            $isRefund = ($billLine->move_type instanceof MoveType ? $billLine->move_type : MoveType::tryFrom((string) $billLine->move_type)) === MoveType::IN_REFUND;

            $quantity += $isRefund ? -$lineQuantity : $lineQuantity;
            $value += (float) $billLine->balance;
        }

        return [$quantity, $value];
    }
}
