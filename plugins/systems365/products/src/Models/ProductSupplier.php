<?php

namespace Systems365\Product\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;
use Systems365\Partner\Models\Partner;
use Systems365\Product\Database\Factories\ProductSupplierFactory;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Models\UOM;
use Systems365\Support\Traits\BelongsToCompany;

class ProductSupplier extends Model implements Sortable
{
    use BelongsToCompany;
    use HasFactory;
    use SortableTrait;

    protected $table = 'products_product_suppliers';

    protected $fillable = [
        'sort',
        'delay',
        'product_name',
        'product_code',
        'starts_at',
        'ends_at',
        'min_qty',
        'price',
        'price_discounted',
        'discount',
        'product_id',
        'partner_id',
        'currency_id',
        'company_id',
        'creator_id',
        'uom_id',
    ];

    protected $casts = [
        'starts_at' => 'date',
        'ends_at'   => 'date',
    ];

    public $sortable = [
        'order_column_name'  => 'sort',
        'sort_when_creating' => true,
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(UOM::class, 'uom_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($productSupplier) {
            $authUser = Auth::user();

            $productSupplier->creator_id ??= $authUser->id;

            // The supplier row inherits its product's company; a scoped read
            // here would fall back to the actor's company and misfile it.
            $productSupplier->company_id = Product::withoutGlobalScopes()->find($productSupplier->product_id)?->company_id ?? current_company_id();
        });
    }

    protected static function newFactory(): ProductSupplierFactory
    {
        return ProductSupplierFactory::new();
    }
}
