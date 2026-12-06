<?php

namespace Systems365\Sale\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Invoice\Models\Category as BaseCategory;

class Category extends BaseCategory
{
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
