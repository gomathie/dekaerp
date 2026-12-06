<?php

namespace Systems365\Inventory\Services;

use Systems365\Inventory\Enums\OrderPointTrigger;
use Systems365\Inventory\Models\OrderPoint;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\Warehouse;

/**
 * Stock on hand and the reorder minimum, as set from the product form
 * (TRACE365, user 2026-11-30) and from Update quantity. One rule for both.
 *
 * A quantity is never written straight into stock: the quant carries an
 * inventory difference, and ProductQuantity books it as an adjustment move
 * against the company's inventory-adjustment location, so the stock history
 * and valuation show where the opening stock came from.
 */
class ProductStock
{
    public function setOnHand(Product $product, float $quantity, ?int $locationId = null, array $extra = []): void
    {
        $previous = $product->available_qty;

        if ($previous == $quantity) {
            return;
        }

        $locationId ??= $this->warehouse($product)?->lot_stock_location_id;

        // A company without a warehouse has nowhere to hold stock.
        if (! $locationId) {
            return;
        }

        $quant = ProductQuantity::where('product_id', $product->id)
            ->where('location_id', $locationId)
            ->first();

        if ($quant) {
            $quant->update([
                'quantity'                => $quantity,
                'inventory_diff_quantity' => $quantity - $previous,
            ]);

            return;
        }

        ProductQuantity::create([
            'product_id'              => $product->id,
            'company_id'              => $product->company_id,
            'location_id'             => $locationId,
            'package_id'              => $extra['package_id'] ?? null,
            'lot_id'                  => $extra['lot_id'] ?? null,
            'quantity'                => $quantity,
            'inventory_diff_quantity' => $quantity,
        ]);
    }

    public function reorderMinimum(Product $product): ?float
    {
        $minimum = $this->orderPoint($product)?->product_min_qty;

        return $minimum === null ? null : (float) $minimum;
    }

    /**
     * Manual trigger: the rule shows the product in Replenishment when stock
     * falls below the minimum; it does not raise purchase orders by itself.
     * Clearing the field removes the rule this form made.
     */
    public function setReorderMinimum(Product $product, ?float $minimum): void
    {
        $point = $this->orderPoint($product);

        if ($minimum === null || $minimum <= 0) {
            $point?->delete();

            return;
        }

        if ($point) {
            $point->update([
                'product_min_qty' => $minimum,
                'product_max_qty' => max($minimum, (float) $point->product_max_qty),
            ]);

            return;
        }

        $warehouse = $this->warehouse($product);

        if (! $warehouse) {
            return;
        }

        OrderPoint::create([
            'name'            => $product->name,
            'trigger'         => OrderPointTrigger::MANUAL,
            'product_min_qty' => $minimum,
            'product_max_qty' => $minimum,
            'qty_multiple'    => 1,
            'product_id'      => $product->id,
            'warehouse_id'    => $warehouse->id,
            'location_id'     => $warehouse->lot_stock_location_id,
            'company_id'      => $product->company_id ?? $warehouse->company_id,
        ]);
    }

    protected function orderPoint(Product $product): ?OrderPoint
    {
        $warehouse = $this->warehouse($product);

        if (! $warehouse) {
            return null;
        }

        // withoutGlobalScopes() also lifts soft deletes: without the
        // deleted_at filter a cleared minimum would come back.
        return OrderPoint::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('product_id', $product->id)
            ->where('warehouse_id', $warehouse->id)
            ->where('location_id', $warehouse->lot_stock_location_id)
            ->orderBy('id')
            ->first();
    }

    /**
     * The product's company's first warehouse, as Update quantity has always
     * used.
     */
    protected function warehouse(Product $product): ?Warehouse
    {
        return Warehouse::query()
            ->when($product->company_id, fn ($query, $companyId) => $query->where(owned_by_company($companyId)))
            ->first();
    }
}
