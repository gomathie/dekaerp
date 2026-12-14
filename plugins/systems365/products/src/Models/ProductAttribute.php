<?php

namespace Systems365\Product\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;
use Systems365\Product\Database\Factories\ProductAttributeFactory;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyWrites;

class ProductAttribute extends Model implements Sortable
{
    use HasFactory, SortableTrait;

    protected $table = 'products_product_attributes';

    protected $fillable = [
        'sort',
        'product_id',
        'attribute_id',
        'creator_id',
    ];

    public $sortable = [
        'order_column_name'  => 'sort',
        'sort_when_creating' => true,
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class)->withTrashed();
    }

    public function options(): BelongsToMany
    {
        return $this->belongsToMany(AttributeOption::class, 'products_product_attribute_values', 'product_attribute_id', 'attribute_option_id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class, 'product_attribute_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($attribute) {
            $attribute->creator_id ??= Auth::id();
        });

        // This row has no company of its own, so the read-only guard never
        // saw it: the product's attributes tab and the API changed a locked
        // company's products (CR-10, 2026-12-14). Ask with the product's
        // company, read past the scopes.
        static::saving(function (self $attribute): void {
            static::assertCompanyMayWrite($attribute);
        });

        static::deleting(function ($attribute) {
            static::assertCompanyMayWrite($attribute);

            $attribute->product->variants()->forceDelete();
        });
    }

    protected static function assertCompanyMayWrite(self $attribute): void
    {
        $companyId = Product::withoutGlobalScopes()->whereKey($attribute->product_id)->value('company_id');

        if ($companyId !== null) {
            CompanyWrites::assertAllowed((int) $companyId);
        }
    }

    protected static function newFactory(): ProductAttributeFactory
    {
        return ProductAttributeFactory::new();
    }
}
