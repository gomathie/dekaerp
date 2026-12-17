<?php

namespace Systems365\Product\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Systems365\Security\Http\Resources\V1\UserResource;
use Systems365\Support\Http\Resources\V1\CompanyResource;
use Systems365\Support\Http\Resources\V1\CurrencyResource;

class PriceListResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'sort'        => $this->sort,
            'is_active'   => $this->is_active,
            'kind'        => $this->kind?->value ?? $this->kind,
            'percentage'  => $this->percentage,
            'currency_id' => $this->currency_id,
            'creator_id'  => $this->creator_id,
            'company_id'  => $this->company_id,
            'created_at'  => $this->created_at,
            'updated_at'  => $this->updated_at,
            'currency'    => CurrencyResource::make($this->whenLoaded('currency')),
            'creator'     => UserResource::make($this->whenLoaded('creator')),
            'company'     => CompanyResource::make($this->whenLoaded('company')),
            'items'       => $this->whenLoaded('items', fn () => $this->items->map(fn ($item): array => [
                'id'            => $item->id,
                'product_id'    => $item->product_id,
                'min_quantity'  => $item->min_quantity,
                'fixed_price'   => $item->fixed_price,
            ])->all()),
        ];
    }
}
