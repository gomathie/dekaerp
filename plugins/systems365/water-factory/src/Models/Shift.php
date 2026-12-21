<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Product;
use Systems365\Manufacturing\Models\Order;
use Systems365\Manufacturing\Models\WorkCenter;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\WaterFactory\Enums\ShiftState;

class Shift extends Model
{
    use BelongsToCompany;

    protected $table = 'water_factory_shifts';

    protected $fillable = [
        'company_id',
        'shift_key',
        'submission_key',
        'produced_on',
        'shift_name',
        'work_center_id',
        'operator_id',
        'product_id',
        'good_bags',
        'rejected_sachets',
        'film_used_kg',
        'film_lot_id',
        'packing_used',
        'packaging_waste',
        'labels_used',
        'component_quantities',
        'downtime_minutes',
        'downtime_reason',
        'notes',
        'state',
        'order_id',
        'lot_id',
        'submitted_by_id',
        'submitted_at',
        'reversed_by_id',
        'reversed_at',
        'reverse_reason',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $shift): void {
            if (blank($shift->shift_key) && $shift->produced_on && filled($shift->shift_name)) {
                $shift->shift_key = $shift->produced_on->format('Ymd').'-'.$shift->shift_name;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'produced_on'           => 'date',
            'good_bags'             => 'decimal:4',
            'rejected_sachets'      => 'decimal:4',
            'film_used_kg'          => 'decimal:4',
            'packing_used'          => 'decimal:4',
            'packaging_waste'       => 'decimal:4',
            'labels_used'           => 'decimal:4',
            'component_quantities'  => 'array',
            'downtime_minutes'      => 'integer',
            'state'                 => ShiftState::class,
            'submitted_at'          => 'datetime',
            'reversed_at'           => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function workCenter(): BelongsTo
    {
        return $this->belongsTo(WorkCenter::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function filmLot(): BelongsTo
    {
        return $this->belongsTo(Lot::class, 'film_lot_id');
    }

    public function materialIssues(): HasMany
    {
        return $this->hasMany(MaterialIssue::class);
    }

    public function materialReturns(): HasMany
    {
        return $this->hasMany(MaterialReturn::class);
    }

    public function bagChecks(): HasMany
    {
        return $this->hasMany(BagCheck::class);
    }

    public function baggerLines(): HasMany
    {
        return $this->hasMany(BaggerLine::class);
    }
}
