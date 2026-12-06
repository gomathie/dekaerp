<?php

namespace Systems365\CustomerMessage\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Systems365\CustomerMessage\Enums\Audience;
use Systems365\CustomerMessage\Enums\MessageStatus;
use Systems365\Partner\Models\Tag;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

class Message extends Model
{
    use BelongsToCompany;

    protected $table = 'customer_messages_messages';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status'       => 'draft',
        'audience'     => 'one',
        'send_sms'     => false,
        'send_email'   => false,
        'is_important' => false,
    ];

    /**
     * Status, counts and who scheduled are not fillable: only MessageSender
     * moves a message along, after its checks.
     */
    protected $fillable = [
        'company_id',
        'title',
        'send_sms',
        'send_email',
        'audience',
        'tag_id',
        'partner_ids',
        'subject',
        'body',
        'is_important',
        'send_at',
    ];

    protected function casts(): array
    {
        return [
            'send_sms'     => 'boolean',
            'send_email'   => 'boolean',
            'audience'     => Audience::class,
            'partner_ids'  => 'array',
            'is_important' => 'boolean',
            'status'       => MessageStatus::class,
            'send_at'      => 'datetime',
            'started_at'   => 'datetime',
            'finished_at'  => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Message $message): void {
            $message->creator_id ??= Auth::id();
        });

        // The person who chose to reach customers who said no is kept with
        // the message (user, 2026-12-05: some messages are critical).
        static::saving(function (Message $message): void {
            if ($message->isDirty('is_important')) {
                $message->important_by_id = $message->is_important ? Auth::id() : null;
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function tag(): BelongsTo
    {
        return $this->belongsTo(Tag::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function importantBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'important_by_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(Recipient::class);
    }
}
