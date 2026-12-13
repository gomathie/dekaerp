<?php

namespace Systems365\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * IZ-8 (invoice parity plan): one share link of an invoice. Nothing is fillable: only
 * `Account\Services\InvoiceShareLinks` writes it, after its own permission
 * and company checks. The token itself is never stored, only its hash.
 */
class InvoiceShareLink extends Model
{
    use BelongsToCompany, InheritsParentCompany;

    protected static string $parentCompanyModel = Move::class;

    protected static string $parentCompanyKey = 'move_id';

    protected $table = 'accounts_invoice_share_links';

    protected $guarded = ['*'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'expires_at'     => 'datetime',
            'revoked_at'     => 'datetime',
            'last_opened_at' => 'datetime',
            'opened_count'   => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Move::class, 'move_id');
    }

    public function isUsable(): bool
    {
        return $this->revoked_at === null && $this->expires_at !== null && $this->expires_at->isFuture();
    }
}
