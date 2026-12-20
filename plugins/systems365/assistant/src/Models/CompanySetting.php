<?php

namespace Systems365\Assistant\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Scopes\CompanyScope;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * Per-company Ask DEKA switch and the company's agreement to send its own
 * figures (AQ4), and its separate agreement to send the text of its
 * published procedures. One row per company, default off.
 *
 * The switch, the agreement and the budget are not fillable: the switch and
 * the agreement are written only by the Ask DEKA settings page (after
 * AssistantAccess::mayManage()), the budget only by the Super Admin's Ask
 * DEKA usage page.
 */
class CompanySetting extends Model
{
    use BelongsToCompany;

    protected $table = 'assistant_company_settings';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_enabled'              => false,
        'data_tools_enabled'      => false,
        'procedures_text_enabled' => false,
    ];

    protected $fillable = [
        'company_id',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled'                => 'boolean',
            'enabled_at'                => 'datetime',
            'data_tools_enabled'        => 'boolean',
            'data_tools_agreed_at'      => 'datetime',
            'procedures_text_enabled'   => 'boolean',
            'procedures_text_agreed_at' => 'datetime',
            'monthly_token_budget'      => 'integer',
        ];
    }

    public static function forCompany(int $companyId): self
    {
        return static::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)
            ->first()
            ?? new static(['company_id' => $companyId]);
    }

    public function monthlyBudget(): int
    {
        return $this->monthly_token_budget ?? (int) config('assistant.default_monthly_tokens');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function enabledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enabled_by_id');
    }

    public function dataToolsAgreedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'data_tools_agreed_by_id');
    }

    public function proceduresTextAgreedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'procedures_text_agreed_by_id');
    }
}
