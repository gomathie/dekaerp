<?php

namespace Systems365\PlatformBilling\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Price extends Model
{
    protected $table = 'platform_billing_prices';

    protected $guarded = [];

    /** The database default must also be visible before a newly created model reloads. */
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['interval_months' => 'integer', 'amount_minor' => 'integer', 'is_active' => 'boolean'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
