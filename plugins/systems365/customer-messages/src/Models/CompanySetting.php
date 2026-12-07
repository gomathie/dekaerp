<?php

namespace Systems365\CustomerMessage\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Scopes\CompanyScope;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A company's message settings (the line added to every SMS). One row per
 * company, made when its settings are first saved.
 *
 * Superseded 2026-12-07 (user: merged into Contacts, every company): the
 * row was the per-company on/off switch. `is_enabled`, `enabled_at`,
 * `disabled_at` and `enabled_by_id` stay in the table and are no longer
 * read; they are not dropped, so a rollback keeps what companies had set.
 */
class CompanySetting extends Model
{
    use BelongsToCompany;

    protected $table = 'customer_messages_company_settings';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_enabled' => false,
    ];

    protected $fillable = [
        'company_id',
        'sms_footer',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled'  => 'boolean',
            'enabled_at'  => 'datetime',
            'disabled_at' => 'datetime',
        ];
    }

    public static function forCompany(int $companyId): self
    {
        return static::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)
            ->first()
            ?? new static(['company_id' => $companyId]);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function enabledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enabled_by_id');
    }
}
