<?php

namespace App\Support\Demo;

use Systems365\Inventory\Enums\DeliveryStep;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\MoveType;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\ReceptionStep;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Inventory\Services\ProductStock;

/**
 * Stock work (plan 06, any profile). Reads the profile's extras keys:
 * - `reorder`: list<[product index, minimum]>: reorder minimums through
 *   ProductStock (the product form's rule); set above what is on hand, the
 *   products show in Replenishment.
 * - `count`: [product index, difference]: one stock count applied through
 *   ProductQuantity::applyCount(), which books the adjustment.
 * - `shop`: ['name', 'code', 'transfer' => list<[product index, quantity]>]:
 *   a second warehouse (created like any warehouse, so it gets its own
 *   locations and types), and one transfer from the first warehouse to it,
 *   confirmed, reserved and validated as the buttons do.
 */
class DemoStock
{
    public const TRANSFER_ORIGIN = 'DEMO-TRANSFER';

    public function run(DemoPopulator $demo): string
    {
        $extras = $demo->profile()->extras();

        if (! $demo->installedPlugin('inventories') || ! isset($extras['reorder'], $extras['count'], $extras['shop'])) {
            return 'skipped: this demo has no stock work.';
        }

        $companyId = $demo->company()->id;

        if (Operation::withoutGlobalScopes()->where('company_id', $companyId)->where('origin', self::TRANSFER_ORIGIN)->exists()) {
            return 'skipped: stock work already there.';
        }

        $products = $demo->profile()->products();
        $product = fn (int $index) => $demo->product($products[$index][0]) ?? throw new \RuntimeException('Run the products section first.');
        $main = Warehouse::withoutGlobalScopes()->where('company_id', $companyId)->orderBy('id')->firstOrFail();

        foreach ($extras['reorder'] as [$index, $minimum]) {
            app(ProductStock::class)->setReorderMinimum($product($index), $minimum);
        }

        [$countIndex, $difference] = $extras['count'];
        $quant = ProductQuantity::withoutGlobalScopes()
            ->where('product_id', $product($countIndex)->id)
            ->where('location_id', $main->lot_stock_location_id)
            ->firstOrFail();
        $quant->update(['counted_quantity' => (float) $quant->quantity + $difference, 'inventory_quantity_set' => true]);
        $quant->refresh()->applyCount();

        $shop = Warehouse::withoutGlobalScopes()->where('company_id', $companyId)->where('code', $extras['shop']['code'])->first()
            ?? Warehouse::query()->create([
                'name'               => $extras['shop']['name'],
                'code'               => $extras['shop']['code'],
                'company_id'         => $companyId,
                'partner_address_id' => $demo->company()->partner_id,
                'reception_steps'    => ReceptionStep::ONE_STEP,
                'delivery_steps'     => DeliveryStep::ONE_STEP,
            ]);
        $shop->refresh();

        // A first warehouse made while storage locations were off keeps its
        // internal transfer type soft-deleted (Warehouse::createOperationTypes),
        // so the transfer's moves found no type and confirming it failed on
        // "reservation_method" on null. A second warehouse switches locations
        // on; the settings page then restores the internal types
        // (ManageWarehouses::afterSave). Do the same, for this company's main
        // warehouse only, never another company's.
        OperationType::withTrashed()
            ->whereKey($main->internal_type_id)
            ->where('company_id', $companyId)
            ->whereNotNull('deleted_at')
            ->restore();

        $transfer = Operation::query()->create([
            'operation_type_id'       => $main->internal_type_id,
            'source_location_id'      => $main->lot_stock_location_id,
            'destination_location_id' => $shop->lot_stock_location_id,
            'state'                   => OperationState::DRAFT,
            'move_type'               => MoveType::DIRECT,
            'scheduled_at'            => now()->subDays(3),
            'origin'                  => self::TRANSFER_ORIGIN,
            'user_id'                 => $demo->user()->id,
            'company_id'              => $companyId,
        ]);

        foreach ($extras['shop']['transfer'] as [$index, $quantity]) {
            $item = $product($index);

            Move::query()->create([
                'name'                    => $item->name,
                'state'                   => MoveState::DRAFT,
                'product_id'              => $item->id,
                'uom_id'                  => $item->uom_id,
                'product_uom_qty'         => $quantity,
                'quantity'                => 0,
                'operation_id'            => $transfer->id,
                'operation_type_id'       => $main->internal_type_id,
                'source_location_id'      => $main->lot_stock_location_id,
                'destination_location_id' => $shop->lot_stock_location_id,
                'company_id'              => $companyId,
            ]);
        }

        $transfer = Inventory::confirmTransfer($transfer->refresh());
        $transfer = Inventory::reserveTransfer($transfer->refresh());
        Inventory::completeTransfer($transfer->refresh());

        return count($extras['reorder']).' reorder minimum(s), 1 stock count with a difference, '.$shop->name.' stocked by 1 transfer.';
    }
}
