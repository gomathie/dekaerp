<?php

namespace Systems365\Account\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One product line of an invoice or bill, as a document shows it.
 *
 * Why its own resource and not MoveLineResource: Move's line relations carry
 * chaperone(), so every line arrives with its `move` relation already set.
 * MoveLineResource prints `move` whenever it is loaded, and MoveResource
 * printing its lines through it recursed without end (line -> move -> lines),
 * which is why sending lines on the invoice detail was withdrawn on
 * 2026-12-21. This resource never prints the move, so the recursion cannot
 * come back.
 */
class InvoiceLineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'sort'           => $this->sort,
            'display_type'   => $this->display_type,
            'name'           => $this->name,
            'product_id'     => $this->product_id,
            'product'        => $this->whenLoaded('product', fn (): ?array => $this->product ? [
                'id'   => $this->product->id,
                'name' => $this->product->name,
            ] : null),
            'quantity'       => $this->quantity,
            'uom_id'         => $this->uom_id,
            'uom'            => $this->whenLoaded('uom', fn (): ?array => $this->uom ? [
                'id'   => $this->uom->id,
                'name' => $this->uom->name,
            ] : null),
            'price_unit'     => $this->price_unit,
            'discount'       => $this->discount,
            'taxes'          => $this->whenLoaded('taxes', fn () => $this->taxes->map(fn ($tax): array => [
                'id'          => $tax->id,
                'name'        => $tax->name,
                'amount'      => $tax->amount,
                'amount_type' => $tax->amount_type,
            ])->values()),
            'price_subtotal' => $this->price_subtotal,
            'price_total'    => $this->price_total,
        ];
    }
}
