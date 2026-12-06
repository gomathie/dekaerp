<?php

namespace Systems365\Support\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Platform data, not tenant data: no company scope, and nothing is fillable.
 * Read and written only through `Support\Services\CompanyMailer`, which
 * checks the actor (D16: Super Admin only).
 */
class CompanyMailServer extends Model
{
    protected $table = 'support_company_mail_servers';

    protected $guarded = ['*'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'is_active'      => 'boolean',
            'port'           => 'integer',
            'password'       => 'encrypted',
            'verified_at'    => 'datetime',
            'last_failed_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
