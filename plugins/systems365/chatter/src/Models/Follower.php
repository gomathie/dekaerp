<?php

namespace Systems365\Chatter\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Systems365\Partner\Models\Partner;

class Follower extends Model
{
    protected $table = 'chatter_followers';

    protected $fillable = [
        'followable_id',
        'followable_type',
        'partner_id',
    ];

    protected $casts = [
        'followed_at' => 'datetime',
    ];

    public function followable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Includes deleted (archived) contacts (UF-031): a record followed by a
     * contact deleted later otherwise resolved this to null, and the follower
     * list and its remove button failed on the record. Senders skip trashed
     * partners themselves (ChatterNotificationService).
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id')->withTrashed();
    }
}
