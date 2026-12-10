<?php

namespace Systems365\Assistant\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A question or an answer.
 *
 * `sources` holds the links our own code built for the answer (guide
 * articles, pages), never addresses the model wrote.
 */
class Message extends Model
{
    use BelongsToCompany;

    public const ROLE_USER = 'user';

    public const ROLE_ASSISTANT = 'assistant';

    /**
     * Answered with matching guide articles, without an AI service: none was
     * set up, or every provider failed.
     */
    public const PROVIDER_GUIDE = 'guide';

    protected $table = 'assistant_messages';

    protected $fillable = [
        'conversation_id',
        'company_id',
        'user_id',
        'role',
        'content',
        'sources',
        'provider',
        'model',
        'input_tokens',
        'output_tokens',
        'error_code',
    ];

    protected function casts(): array
    {
        return [
            'sources'       => 'array',
            'input_tokens'  => 'integer',
            'output_tokens' => 'integer',
            'helpful'       => 'boolean',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
