<?php

namespace Systems365\Assistant\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A question or an answer.
 *
 * `sources` holds the links our own code built for the answer (guide
 * articles, pages), never addresses the model wrote. `figures` holds the
 * figure cards our own tools counted (ToolContext::addFigure()).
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

    /**
     * With PROVIDER_GUIDE, what the answer text is (kept in `model`): a
     * Super Admin's written answer, or a passage of the guide. No model
     * value and no text: only the matching articles are listed.
     */
    public const MODEL_SAVED_ANSWER = 'saved-answer';

    public const MODEL_GUIDE_PASSAGE = 'guide-passage';

    protected $table = 'assistant_messages';

    protected $fillable = [
        'conversation_id',
        'company_id',
        'user_id',
        'role',
        'content',
        'sources',
        'figures',
        'provider',
        'model',
        'input_tokens',
        'output_tokens',
        'error_code',
    ];

    protected function casts(): array
    {
        return [
            'sources'           => 'array',
            'figures'           => 'array',
            'input_tokens'      => 'integer',
            'output_tokens'     => 'integer',
            'helpful'           => 'boolean',
            'used_company_data' => 'boolean',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
