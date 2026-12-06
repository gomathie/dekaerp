<?php

namespace Systems365\Purchase\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\Partner as BasePartner;

class Partner extends BasePartner
{
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function accountMoves(): HasMany
    {
        return $this->hasMany(Move::class);
    }
}
