<?php

namespace Systems365\Sale\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Product\Models\Product;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A company's own forecast of how many of a product it will sell in a month
 * (Sales by product, TRACE365 2026-12-01). Company-scoped: BelongsToCompany
 * stamps the creating company and refuses another client's company.
 */
class ProductForecast extends Model
{
    use BelongsToCompany;

    protected $table = 'sales_product_forecasts';

    protected $fillable = [
        'product_id',
        'month',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'month'    => 'date',
            'quantity' => 'float',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
