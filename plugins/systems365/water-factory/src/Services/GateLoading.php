<?php

namespace Systems365\WaterFactory\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory as InventoryFacade;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\MoveLine;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Services\LotQuality;
use Systems365\Sale\Facades\SaleOrder as SaleOrderFacade;
use Systems365\Sale\Models\Order;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Models\GateSale;

/**
 * Loading a gate sale onto a vehicle (plan 13 §6.4, A-GF-1, A-GF-2).
 *
 * The loader enters what actually went on; that validates the sale's own
 * delivery for exactly those bags, so stock leaves once and the rest stays
 * "to deliver" on the order (a backorder) for a later load. More than was
 * paid is refused: the office adds to the sale first.
 *
 * Batches: the bags come from batches on hand in the delivery's source,
 * oldest first, skipping batches that may not leave (held or rejected).
 * What the recorded stock does not cover takes the newest batch that may
 * leave and goes below zero, with a warning, never a refusal (owner,
 * D-GF-13; negative stock is a warning, UF-044i). Any vehicle may load:
 * the registration is free text (D-GF-14).
 */
class GateLoading
{
    public function load(GateSale $sale, mixed $quantity, string $submissionKey, ?string $vehicleRegistration = null, ?CarbonInterface $loadedAt = null): GateLoad
    {
        GateSales::guard((int) $sale->company_id, GateSales::PERMISSION_LOAD);

        $quantity = GateSales::wholeBags($quantity);
        $loadedAt = $this->loadedAt($loadedAt);

        return DB::transaction(function () use ($sale, $quantity, $submissionKey, $vehicleRegistration, $loadedAt): GateLoad {
            $locked = GateSale::withoutGlobalScopes()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            $replay = GateLoad::withoutGlobalScopes()
                ->where('company_id', $locked->company_id)
                ->where('submission_key', $submissionKey)
                ->first();

            if ($replay) {
                return $replay;
            }

            // More than was sold would leave the gate unpaid for.
            if ($quantity > $locked->remaining()) {
                throw ValidationException::withMessages([
                    'quantity' => __('water-factory::exceptions.more-than-sold', ['remaining' => $locked->remaining()]),
                ]);
            }

            [$operation, $short] = $this->deliver($locked, $quantity);

            return GateLoad::query()->forceCreate([
                'company_id'           => $locked->company_id,
                'gate_sale_id'         => $locked->id,
                'customer_id'          => $locked->customer_id,
                'gate_driver_id'       => $locked->gate_driver_id,
                'driver_name'          => $locked->driver_name,
                'vehicle_registration' => GateDrivers::registration($vehicleRegistration) ?? $locked->vehicle_registration,
                'product_id'           => $locked->product_id,
                'quantity'             => $quantity,
                'sale_order_id'        => $locked->sale_order_id,
                'operation_id'         => $operation->id,
                'invoice_id'           => $locked->invoice_id,
                'invoice_state'        => 'linked',
                'payment_state'        => $locked->on_credit ? 'on_credit' : 'paid',
                'went_below_stock'     => $short,
                'loader_id'            => Auth::guard('web')->id(),
                'loaded_at'            => $loadedAt,
                'business_date'        => $loadedAt->toDateString(),
                'submission_key'       => $submissionKey,
            ]);
        });
    }

    /**
     * Validate the sale's open delivery for $quantity bags.
     *
     * @return array{0: Operation, 1: bool} the operation and whether recorded stock fell short
     */
    protected function deliver(GateSale $sale, int $quantity): array
    {
        $order = Order::withoutGlobalScopes()->findOrFail($sale->sale_order_id);

        $operation = $order->operations()
            ->withoutGlobalScopes()
            ->whereNotIn('state', [OperationState::DONE, OperationState::CANCELED])
            ->orderBy('id')
            ->first();

        $move = $operation
            ? Move::withoutGlobalScopes()
                ->where('operation_id', $operation->id)
                ->where('product_id', $sale->product_id)
                ->whereNotIn('state', [MoveState::DONE, MoveState::CANCELED])
                ->first()
            : null;

        if (! $operation || ! $move) {
            throw ValidationException::withMessages([
                'quantity' => __('water-factory::exceptions.nothing-to-deliver'),
            ]);
        }

        // Our own lines below decide which batches leave; drop the automatic ones.
        InventoryFacade::releaseMoves(collect([$move]));
        MoveLine::withoutGlobalScopes()->where('move_id', $move->id)->delete();

        $short = $this->writeLines($move, $quantity);

        $move->refresh()->forceFill(['quantity' => $quantity, 'is_picked' => true])->save();

        InventoryFacade::completeTransfer(Operation::withoutGlobalScopes()->findOrFail($operation->id), cancelBackorder: false);

        SaleOrderFacade::computeSaleOrder($order->refresh());

        return [$operation->refresh(), $short];
    }

    /**
     * Lines for $quantity bags, oldest batch on hand first; the rest from the
     * newest batch that may leave. Returns true when stock fell short.
     */
    protected function writeLines(Move $move, int $quantity): bool
    {
        $quality = app(LotQuality::class);
        $left = $quantity;

        $onHand = ProductQuantity::withoutGlobalScopes()
            ->where('product_id', $move->product_id)
            ->where('location_id', $move->source_location_id)
            ->whereNotNull('lot_id')
            ->where('quantity', '>', 0)
            ->orderBy('lot_id')
            ->get()
            ->groupBy('lot_id');

        foreach ($onHand as $lotId => $rows) {
            if ($left <= 0) {
                break;
            }

            $lot = Lot::withoutGlobalScopes()->find($lotId);

            if (! $quality->lotMayLeave($lot)) {
                continue;
            }

            $take = min($left, (int) floor((float) $rows->sum('quantity')));

            if ($take > 0) {
                $this->line($move, $lot->id, $take);
                $left -= $take;
            }
        }

        if ($left <= 0) {
            return false;
        }

        $newest = Lot::withoutGlobalScopes()
            ->where('company_id', $move->company_id)
            ->where('product_id', $move->product_id)
            ->orderByDesc('id')
            ->get()
            ->first(fn (Lot $lot): bool => $quality->lotMayLeave($lot));

        // A product never produced has no batch at all to load from.
        if (! $newest) {
            throw ValidationException::withMessages([
                'quantity' => __('water-factory::exceptions.no-batch-yet'),
            ]);
        }

        $this->line($move, $newest->id, $left);

        return true;
    }

    protected function line(Move $move, int $lotId, int $qty): void
    {
        MoveLine::query()->create([
            'move_id'                 => $move->id,
            'operation_id'            => $move->operation_id,
            'product_id'              => $move->product_id,
            'uom_id'                  => $move->uom_id,
            'qty'                     => $qty,
            'uom_qty'                 => $qty,
            'lot_id'                  => $lotId,
            'is_picked'               => true,
            'source_location_id'      => $move->source_location_id,
            'destination_location_id' => $move->destination_location_id,
            'company_id'              => $move->company_id,
        ]);
    }

    /**
     * The phone's own time for an offline load (plan 13 §8a): never in the
     * future, at most 72 hours old.
     */
    protected function loadedAt(?CarbonInterface $loadedAt): Carbon
    {
        $now = Carbon::now();

        if (! $loadedAt) {
            return $now;
        }

        $loadedAt = Carbon::instance($loadedAt);

        if ($loadedAt->greaterThan($now->copy()->addMinutes(5)) || $loadedAt->lessThan($now->copy()->subHours(72))) {
            throw ValidationException::withMessages([
                'loaded_at' => __('water-factory::exceptions.loaded-at-out-of-range'),
            ]);
        }

        return $loadedAt;
    }
}
