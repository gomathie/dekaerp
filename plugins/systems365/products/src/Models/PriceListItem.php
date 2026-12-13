<?php

namespace Systems365\Product\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\Product\Enums\PriceRuleApplyTo;
use Systems365\Product\Enums\PriceRuleBase;
use Systems365\Product\Enums\PriceRuleType;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * Plan 12 PL-1: one product's price on a "price per product" list, from a
 * minimum quantity up (volume tiers).
 *
 * Stored in upstream's `products_price_rule_items`, which carries more
 * columns (rules, formulas, categories, dates) than a list price needs. Only
 * the rows of a price list are this model's, and only `product_id`,
 * `min_quantity` and `fixed_price` mean anything; the rule columns are filled
 * with the values that describe a fixed product price.
 */
class PriceListItem extends Model
{
    use BelongsToCompany, InheritsParentCompany;

    protected static string $parentCompanyModel = PriceList::class;

    protected static string $parentCompanyKey = 'price_list_id';

    protected $table = 'products_price_rule_items';

    protected $fillable = [
        'price_list_id',
        'product_id',
        'min_quantity',
        'fixed_price',
    ];

    protected function casts(): array
    {
        return [
            'min_quantity' => 'decimal:4',
            'fixed_price'  => 'decimal:4',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('price_list_rows', fn (Builder $query) => $query->whereNotNull('price_list_id'));

        static::creating(function (PriceListItem $item): void {
            $item->apply_to = PriceRuleApplyTo::PRODUCT->value;
            $item->display_apply_to = PriceRuleApplyTo::PRODUCT->value;
            $item->base = PriceRuleBase::LIST_PRICE->value;
            $item->type = PriceRuleType::FIXED->value;
            $item->creator_id ??= Auth::id();
        });

        static::saving(function (PriceListItem $item): void {
            if (! $item->product_id || ! $item->price_list_id) {
                throw ValidationException::withMessages([
                    'product_id' => __('products::models/price-list.product-required'),
                ]);
            }

            if ((float) $item->min_quantity < 0 || (float) $item->fixed_price < 0) {
                throw ValidationException::withMessages([
                    'fixed_price' => __('products::models/price-list.negative'),
                ]);
            }

            /*
             * A list prices only its own company's products. Read past the
             * scopes: the actor may be working in another company, and which
             * company owns the product is a fact, not a visibility question.
             */
            $listCompanyId = PriceList::withoutGlobalScopes()->withTrashed()
                ->whereKey($item->price_list_id)->value('company_id');
            $productCompanyId = Product::withoutGlobalScopes()
                ->whereKey($item->product_id)->value('company_id');

            if ($productCompanyId !== null && $productCompanyId !== $listCompanyId) {
                throw ValidationException::withMessages([
                    'product_id' => __('products::models/price-list.product-other-company'),
                ]);
            }
        });
    }

    public function priceList(): BelongsTo
    {
        return $this->belongsTo(PriceList::class, 'price_list_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
