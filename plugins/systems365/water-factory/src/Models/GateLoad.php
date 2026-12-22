<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Inventory\Models\Operation;
use Systems365\Partner\Models\Partner;
use Systems365\Security\Models\User;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * What the loader saw go on a vehicle at the gate (plan 13 §6.4). Its stock
 * left through the linked delivery, once. Written only by GateLoading.
 */
class GateLoad extends Model
{
    use BelongsToCompany;

    protected $table = 'water_factory_gate_loads';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'quantity'          => 'integer',
            'went_below_stock'  => 'boolean',
            'loaded_at'         => 'datetime',
            'business_date'     => 'date',
        ];
    }

    public function gateSale(): BelongsTo
    {
        return $this->belongsTo(GateSale::class);
    }

    public function gateDriver(): BelongsTo
    {
        return $this->belongsTo(GateDriver::class, 'gate_driver_id')->withTrashed();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'customer_id')->withTrashed();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(\Systems365\Product\Models\Product::class, 'product_id');
    }

    public function operation(): BelongsTo
    {
        return $this->belongsTo(Operation::class);
    }

    public function loader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'loader_id');
    }
}
