<?php

namespace Systems365\Product\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;
use Systems365\Field\Traits\HasCustomFields;
use Systems365\Product\Database\Factories\PriceListFactory;
use Systems365\Product\Enums\PriceListKind;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Traits\BelongsToCompany;

class PriceList extends Model implements Sortable
{
    use BelongsToCompany;
    use HasCustomFields, HasFactory, SoftDeletes, SortableTrait;

    protected $table = 'products_product_price_lists';

    protected $fillable = [
        'sort',
        'currency_id',
        'company_id',
        'creator_id',
        'name',
        'kind',
        'percentage',
        'is_active',
    ];

    public $sortable = [
        'order_column_name'  => 'sort',
        'sort_when_creating' => true,
    ];

    protected function casts(): array
    {
        return [
            'kind'       => PriceListKind::class,
            'percentage' => 'decimal:4',
            'is_active'  => 'boolean',
        ];
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Plan 11: the per-product prices of a "price per product" list.
     */
    public function items(): HasMany
    {
        return $this->hasMany(PriceListItem::class, 'price_list_id');
    }

    protected static function newFactory(): PriceListFactory
    {
        return PriceListFactory::new();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($priceList) {
            $priceList->creator_id ??= Auth::id();
        });

        /*
         * PL-D1 (plan 11): every price list belongs to one company. A list
         * with no company would be shared: CompanyScope shows null-company
         * rows to every company, so one client's prices would be offered to
         * all of them. Registered after BelongsToCompany's own creating hook,
         * so this sees the company it stamped.
         */
        $refuseWithoutCompany = function (PriceList $priceList): void {
            if ($priceList->company_id === null) {
                throw ValidationException::withMessages([
                    'company_id' => __('products::models/price-list.company-required'),
                ]);
            }
        };

        static::creating($refuseWithoutCompany);
        static::updating($refuseWithoutCompany);
    }
}
