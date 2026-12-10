<?php

namespace Systems365\Assistant\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Security\Models\User;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * One person's conversation in one company.
 *
 * Read only through ownedBy(): a conversation belongs to its company AND its
 * person. The company scope alone would let a colleague in the same company
 * open it.
 */
class Conversation extends Model
{
    use BelongsToCompany;

    protected $table = 'assistant_conversations';

    protected $fillable = [
        'company_id',
        'user_id',
        'title',
        'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
        ];
    }

    public static function ownedBy(int $userId, int $companyId): Builder
    {
        return static::withoutGlobalScopes()
            ->where('user_id', $userId)
            ->where('company_id', $companyId);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class)->withoutGlobalScopes()->orderBy('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
