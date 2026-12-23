<?php

namespace Systems365\Support\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\LetterType;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A company's letter, or a template for one (is_template). Written only
 * through Support\Services\LetterWriter, which numbers letters and repeats
 * the access rule; company_id, number, is_template and creator_id are
 * therefore not fillable, so no form or request can set them.
 */
class Letter extends Model
{
    use BelongsToCompany;

    protected $table = 'support_letters';

    protected $fillable = [
        'type',
        'subject',
        'recipient_name',
        'recipient_address',
        'letter_date',
        'body',
        'template_id',
    ];

    protected $casts = [
        'type'        => LetterType::class,
        'is_template' => 'boolean',
        'letter_date' => 'date',
    ];

    public function scopeTemplates(Builder $query): Builder
    {
        return $query->where('is_template', true);
    }

    public function scopeLetters(Builder $query): Builder
    {
        return $query->where('is_template', false);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(self::class, 'template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }
}
