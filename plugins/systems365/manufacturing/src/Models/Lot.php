<?php

namespace Systems365\Manufacturing\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Inventory\Models\Lot as BaseLot;

class Lot extends BaseLot
{
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function moveLines(): HasMany
    {
        return $this->hasMany(MoveLine::class);
    }
}
