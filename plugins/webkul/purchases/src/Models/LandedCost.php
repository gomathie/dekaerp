<?php

namespace Webkul\Purchase\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Webkul\Account\Models\Move;
use Webkul\Account\Models\MoveLine;
use Webkul\Support\Traits\BelongsToCompany;

/**
 * One supplier bill line (freight, duty, clearing) added to the stock cost of
 * the goods of one or more purchase orders, i.e. shipments (I2, user
 * 2026-12-02). Written only by Purchase\Services\LandedCosts; a reversed one
 * stays as history (`reversed_at`).
 */
class LandedCost extends Model
{
    use BelongsToCompany;

    public const SPLIT_BY_VALUE = 'value';

    protected $table = 'purchases_landed_costs';

    protected $fillable = [
        'bill_id',
        'bill_line_id',
        'account_id',
        'amount',
        'split_method',
        'account_move_id',
        'reversed_at',
        'creator_id',
    ];

    protected function casts(): array
    {
        return [
            'amount'      => 'float',
            'reversed_at' => 'datetime',
        ];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Move::class, 'bill_id');
    }

    public function billLine(): BelongsTo
    {
        return $this->belongsTo(MoveLine::class, 'bill_line_id');
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'purchases_landed_cost_orders', 'landed_cost_id', 'order_id');
    }
}
