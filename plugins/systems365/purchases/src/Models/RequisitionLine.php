<?php

namespace Systems365\Purchase\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Systems365\Purchase\Database\Factories\RequisitionLineFactory;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\UOM;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\ChecksCompanyConsistency;

class RequisitionLine extends Model
{
    use BelongsToCompany;
    use ChecksCompanyConsistency;
    use HasFactory;

    protected $table = 'purchases_requisition_lines';

    protected $appends = [
        'ordered_qty',
    ];

    protected $fillable = [
        'qty',
        'price_unit',
        'requisition_id',
        'product_id',
        'uom_id',
        'company_id',
        'creator_id',
    ];

    public function requisition(): BelongsTo
    {
        return $this->belongsTo(Requisition::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(UOM::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getOrderedQtyAttribute(): float
    {
        if (! $this->requisition_id || ! $this->product_id) {
            return 0;
        }

        return (float) OrderLine::query()
            ->where('product_id', $this->product_id)
            ->whereHas('order', fn ($query) => $query
                ->where('requisition_id', $this->requisition_id)
                ->whereIn('state', [OrderState::PURCHASE->value, OrderState::DONE->value])
            )
            ->sum('product_qty');
    }

    protected static function newFactory(): RequisitionLineFactory
    {
        return RequisitionLineFactory::new();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($requisitionLine) {
            $requisitionLine->creator_id ??= Auth::id();
        });
    }

    public function companyConsistentFields(): array
    {
        return [
            'product_id' => Product::class,
        ];
    }
}
