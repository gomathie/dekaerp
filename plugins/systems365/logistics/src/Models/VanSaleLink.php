<?php

namespace Systems365\Logistics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * Driver van-sale credential. The token is stored only as a hash, the same
 * way a proof-of-delivery link is.
 */
class VanSaleLink extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected static string $parentCompanyModel = Trip::class;

    protected static string $parentCompanyKey = 'trip_id';

    protected $table = 'logistics_van_sale_links';

    protected $fillable = [
        'token_hash',
        'expires_at',
        'revoked_at',
        'trip_id',
        'created_by_id',
        'company_id',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function isUsable(): bool
    {
        return $this->revoked_at === null && $this->expires_at?->isFuture();
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
