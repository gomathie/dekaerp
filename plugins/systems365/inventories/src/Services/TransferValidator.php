<?php

namespace Systems365\Inventory\Services;

use Illuminate\Support\Collection;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\MoveLine;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\ProductQuantity;

class TransferValidator
{
    public function assertReadyToComplete(Operation $operation): void
    {
        if ($operation->moves->isEmpty() && $operation->moveLines->isEmpty()) {
            throw new \Exception(__('inventories::filament/clusters/operations/actions/validate.notification.warning.lines-missing.body'));
        }

        $nothingPicked = $operation->moves
            ->filter(fn (Move $move) => ! in_array($move->state, [MoveState::DONE, MoveState::CANCELED]))
            ->every(fn (Move $move) => float_is_zero($move->quantity, precisionDigits: 2));

        if ($nothingPicked) {
            throw new \Exception(__('inventories::filament/clusters/operations/actions/validate.notification.warning.no-quantities-reserved.body'));
        }

        $untracked = $this->linesMissingTracking($operation);

        if ($untracked->isNotEmpty()) {
            throw new \Exception(__('inventories::filament/clusters/operations/actions/validate.notification.warning.lot-missing.body', [
                'products' => $untracked->pluck('product.name')->implode(', '),
            ]));
        }
    }

    /**
     * UF-044i (upstream #1788; owner 2026-12-17: "warn, still allow"):
     * validating a transfer that ships more than its source location holds
     * left negative stock with no word to the person. This lists what would
     * go below zero so the Validate button can warn, naming the product and
     * what is on hand. It never refuses: stock valuation handles negative
     * stock on purpose, and a count or a late receipt corrects it.
     *
     * @return Collection<int, array{product: string, location: string, on_hand: float, quantity: float, uom: string}>
     */
    public function shortfalls(Operation $operation): Collection
    {
        return $operation->moveLines()
            ->with(['move', 'product.uom', 'sourceLocation'])
            ->get()
            ->filter(fn (MoveLine $line) => $line->move
                && ! in_array($line->move->state, [MoveState::DONE, MoveState::CANCELED], true)
                && $line->product?->is_storable
                && $line->sourceLocation?->type === LocationType::INTERNAL
                && float_compare((float) $line->uom_qty, 0, precisionRounding: $line->product->uom->rounding) > 0)
            ->groupBy(fn (MoveLine $line) => $line->product_id.'-'.$line->source_location_id)
            ->map(function (Collection $lines): ?array {
                $first = $lines->first();

                $shipping = (float) $lines->sum('uom_qty');

                $onHand = (float) ProductQuantity::query()
                    ->where('product_id', $first->product_id)
                    ->where('location_id', $first->source_location_id)
                    ->sum('quantity');

                if (float_compare($shipping, $onHand, precisionRounding: $first->product->uom->rounding) <= 0) {
                    return null;
                }

                return [
                    'product'  => $first->product->name,
                    'location' => $first->sourceLocation->full_name ?? $first->sourceLocation->name,
                    'on_hand'  => $onHand,
                    'quantity' => $shipping,
                    'uom'      => $first->product->uom->name,
                ];
            })
            ->filter()
            ->values();
    }

    protected function linesMissingTracking(Operation $operation): Collection
    {
        if (! $operation->operationType->use_create_lots && ! $operation->operationType->use_existing_lots) {
            return collect();
        }

        return $operation->moveLines
            ->filter(fn (MoveLine $line) => $line->product
                && $line->product->tracking !== ProductTracking::QTY
                && $line->is_picked
                && float_compare($line->qty, 0, precisionRounding: $line->uom->rounding) > 0)
            ->filter(fn (MoveLine $line) => ! $line->lot_name && ! $line->lot_id)
            ->values();
    }
}
