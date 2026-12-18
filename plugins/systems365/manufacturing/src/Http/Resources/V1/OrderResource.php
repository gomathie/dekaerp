<?php

namespace Systems365\Manufacturing\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Systems365\Manufacturing\Models\Order;

/**
 * A manufacturing order as the mobile app lists it. Deliberately small: no
 * cost, no locations, no work orders.
 *
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'reference' => $this->name,
            'product'   => $this->product ? [
                'id'   => $this->product->id,
                'name' => $this->product->name,
            ] : null,
            'quantity'      => (float) $this->quantity,
            // What is being produced in this run, as the order page shows it.
            'quantity_done' => (float) $this->quantity_producing,
            'uom'           => $this->uom?->name,
            'state'         => $this->state?->value,
            // The order's scheduled start ("Scheduled Date" on the web list).
            'scheduled_at'  => $this->started_at?->toIso8601String(),
            // Planned raw materials, loaded by the controller past the scopes.
            'components' => $this->whenLoaded('rawMaterialMoves', fn () => $this->rawMaterialMoves->map(fn ($move): array => [
                'product_id' => $move->product_id,
                'name'       => $move->product?->name,
                'uom'        => $move->uom?->name,
                'quantity'   => (float) $move->product_uom_qty,
            ])->values()->all(), []),
        ];
    }
}
