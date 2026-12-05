<?php

namespace Systems365\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Inventory\Enums\StockCountState;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A stock count of one location and its sub-locations (I5, user decisions
 * 2026-12-02). Kept after it is applied: it is the count history. Only
 * Inventory\Services\StockCounts changes its state; the form sets the
 * location, counter, date and note of a new count.
 */
class StockCount extends Model
{
    use BelongsToCompany;

    public const MANUAL = 'manual';

    public const CYCLE = 'cycle';

    protected $table = 'inventories_stock_counts';

    /**
     * State, number and who applied it are not here: a request must not set
     * them (a count would skip the counting or the apply permission).
     */
    protected $fillable = [
        'location_id',
        'counter_id',
        'scheduled_at',
        'note',
        'company_id',
    ];

    protected $attributes = [
        'state' => 'draft',
        'kind'  => self::MANUAL,
    ];

    protected function casts(): array
    {
        return [
            'state'        => StockCountState::class,
            'scheduled_at' => 'date',
            'submitted_at' => 'datetime',
            'applied_at'   => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counter_id');
    }

    public function appliedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applied_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StockCountLine::class);
    }
}
