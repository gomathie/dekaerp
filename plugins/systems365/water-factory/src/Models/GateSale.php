<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Account\Models\Move;
use Systems365\Inventory\Models\Product;
use Systems365\Partner\Models\Partner;
use Systems365\Sale\Models\Order;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A sale made at the gate with the office present (plan 13 §6.4, Route A):
 * a confirmed sales order and its invoice. Written only by GateSales.
 */
class GateSale extends Model
{
    use BelongsToCompany;

    protected $table = 'water_factory_gate_sales';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'quantity'   => 'integer',
            'price_unit' => 'decimal:4',
            'on_credit'  => 'boolean',
        ];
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
        return $this->belongsTo(Product::class);
    }

    public function saleOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'sale_order_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Move::class, 'invoice_id');
    }

    public function loads(): HasMany
    {
        return $this->hasMany(GateLoad::class);
    }

    /** Bags paid for (or allowed on credit) that have not gone on a vehicle. */
    public function remaining(): int
    {
        return max(0, $this->quantity - (int) GateLoad::withoutGlobalScopes()->where('gate_sale_id', $this->id)->sum('quantity'));
    }
}
