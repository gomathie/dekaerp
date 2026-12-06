<?php

namespace Systems365\Invoice\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Account\Models\Category as BaseCategory;
use Systems365\Chatter\Traits\HasChatter;
use Systems365\Security\Models\User;

class Category extends BaseCategory
{
    use HasChatter;

    public const ACTIVITY_PLAN_PLUGIN = 'invoices';

    public function __construct(array $attributes = [])
    {
        $this->mergeFillable([
            'product_properties_definition',
            'property_account_income_category_id',
            'property_account_expense_category_id',
            'property_account_down_payment_category_id',
        ]);

        parent::__construct($attributes);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
