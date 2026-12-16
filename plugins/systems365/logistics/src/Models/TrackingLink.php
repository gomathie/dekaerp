<?php

namespace Systems365\Logistics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * A customer's tracking link for one shipment (WP-16). Nothing is fillable:
 * only `Logistics\Services\TrackingLinks` writes it. The token itself is
 * never stored, only its hash, and it takes the shipment's company, never
 * the session's.
 */
class TrackingLink extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected static string $parentCompanyModel = Shipment::class;

    protected static string $parentCompanyKey = 'shipment_id';

    protected $table = 'logistics_tracking_links';

    protected $guarded = ['*'];

    protected $hidden = ['token_hash'];

    protected $casts = [
        'expires_at'     => 'datetime',
        'revoked_at'     => 'datetime',
        'last_opened_at' => 'datetime',
        'opened_count'   => 'integer',
    ];

    public function isUsable(): bool
    {
        return $this->revoked_at === null
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
