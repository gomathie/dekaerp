<?php

namespace Systems365\CustomerMessage\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Scopes\CompanyScope;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * Per-company messaging switch. One row per company, default off.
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
