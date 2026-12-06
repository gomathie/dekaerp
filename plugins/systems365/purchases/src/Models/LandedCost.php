<?php

namespace Systems365\Purchase\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Support\Traits\BelongsToCompany;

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

    public const SPLIT_BY_QUANTITY = 'quantity';

    public const SPLIT_BY_WEIGHT = 'weight';

    public const SPLIT_EQUALLY = 'equal';

    /** The ways a charge can be shared (user 2026-12-02), value first: the default. */
    public const SPLIT_METHODS = [self::SPLIT_BY_VALUE, self::SPLIT_BY_QUANTITY, self::SPLIT_BY_WEIGHT, self::SPLIT_EQUALLY];

    protected $table = 'purchases_landed_costs';

    protected $fillable = [
        'bill_id',
        'bill_line_id',
        'expense_id',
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

    /** How it was shared, per order and product, as posted. */
    public function allocations(): HasMany
    {
        return $this->hasMany(LandedCostAllocation::class, 'landed_cost_id');
    }
}
