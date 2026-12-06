<?php

namespace Systems365\Purchase\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Product\Models\Product;

/**
 * One landed cost's share for one product of one order, as posted (I2). No
 * company column: it belongs to its landed cost, which has one. Read only
 * through a landed cost or an order the reader may already see.
 */
class LandedCostAllocation extends Model
{
    protected $table = 'purchases_landed_cost_allocations';

    protected $fillable = [
        'landed_cost_id',
        'order_id',
        'product_id',
        'quantity',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'amount'   => 'float',
        ];
    }

    public function landedCost(): BelongsTo
    {
        return $this->belongsTo(LandedCost::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
