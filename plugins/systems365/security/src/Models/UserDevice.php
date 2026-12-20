<?php

namespace Systems365\Security\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Support\Models\Company;

/**
 * A phone signed in to the mobile app, and where an alert would be sent.
 *
 * A registry only (2026-12-19): nothing sends. Whoever builds sending must
 * ask again, at that moment, whether the person is still an active member of
 * the record's company (ChatterNotificationService::mayBeToldAbout() is the
 * rule): a row here proves membership on the day it was written, no more.
 */
class UserDevice extends Model
{
    protected $table = 'security_user_devices';

    protected $fillable = [
        'user_id',
        'company_id',
        'access_token_id',
        'platform',
        'token_hash',
        'token',
        'last_seen_at',
    ];

    /** Whoever holds the address can send to the phone. */
    protected $hidden = ['token', 'token_hash'];

    protected function casts(): array
    {
        return [
            'token'        => 'encrypted',
            'last_seen_at' => 'datetime',
        ];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
