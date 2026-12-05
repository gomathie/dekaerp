<?php

namespace Systems365\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Security\Models\User;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * One product (with its lot and package) in one location of a stock count:
 * what stock said when the count was filled, and what was counted. Takes its
 * count's company, never the acting user's (InheritsParentCompany).
 */
class StockCountLine extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected static string $parentCompanyModel = StockCount::class;

    protected static string $parentCompanyKey = 'stock_count_id';

    protected $table = 'inventories_stock_count_lines';

    protected $guarded = ['id', 'company_id', 'applied_difference'];

    protected function casts(): array
    {
        return [
            'expected_quantity'  => 'float',
            'counted_quantity'   => 'float',
            'applied_difference' => 'float',
            'counted_at'         => 'datetime',
        ];
    }

    public function stockCount(): BelongsTo
    {
        return $this->belongsTo(StockCount::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function countedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    /**
     * Counted minus expected; null until counted.
     */
    public function getDifferenceAttribute(): ?float
    {
        return $this->counted_quantity === null ? null : round($this->counted_quantity - $this->expected_quantity, 4);
    }
}
