<?php

namespace Systems365\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Systems365\Product\Models\Product;

class ProductTaxes extends Model
{
    protected $table = 'accounts_product_taxes';

    protected $fillable = [
        'product_id',
        'tax_id',
    ];

    public $timestamps = false;

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function tax()
    {
        return $this->belongsTo(Tax::class, 'tax_id');
    }
}
