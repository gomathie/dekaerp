<?php

namespace Systems365\Logistics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\MoveLine;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\Product;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * Quantities loaded at a delivery stop (plan 13 WF-7). The four outcome
 * quantities always add up to what was loaded when the stop is submitted.
 */
class StopLine extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected static string $parentCompanyModel = Stop::class;

    protected static string $parentCompanyKey = 'stop_id';

    protected $table = 'logistics_stop_lines';

    protected $fillable = [
        'loaded_qty',
        'delivered_qty',
        'short_qty',
        'damaged_qty',
        'returned_qty',
        'stop_id',
        'shipment_id',
        'trip_id',
        'operation_id',
        'move_id',
        'move_line_id',
        'product_id',
        'lot_id',
        'company_id',
    ];

    protected $casts = [
        'loaded_qty'    => 'decimal:4',
        'delivered_qty' => 'decimal:4',
        'short_qty'     => 'decimal:4',
        'damaged_qty'   => 'decimal:4',
        'returned_qty'  => 'decimal:4',
    ];

    public function stop(): BelongsTo
    {
        return $this->belongsTo(Stop::class);
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function operation(): BelongsTo
    {
        return $this->belongsTo(Operation::class);
    }

    public function move(): BelongsTo
    {
        return $this->belongsTo(Move::class);
    }

    public function moveLine(): BelongsTo
    {
        return $this->belongsTo(MoveLine::class, 'move_line_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function outcomeTotal(): float
    {
        return (float) $this->delivered_qty
            + (float) $this->short_qty
            + (float) $this->damaged_qty
            + (float) $this->returned_qty;
    }
}
