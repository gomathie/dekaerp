<?php

namespace Systems365\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * Per-company accounting switches, one row per company (plan #10 MC-2,
 * 2026-11-24). Read through forCompany(), never through the scoped model: a
 * company's switch must be found whoever is acting.
 */
class CompanySetting extends Model
{
    use BelongsToCompany;

    protected $table = 'accounts_company_settings';

    /**
     * Mirrors the column defaults, so an unsaved row from forCompany() reads
     * the same as a saved one (the users.is_active trap).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'ask_sale_currency'            => false,
        'invoice_reminders_enabled'    => false,
        'invoice_reminder_days'        => 7,
        'invoice_reminder_user_id'     => null,
        'invoice_reminders_started_at' => null,
        'goods_cost_account_id'        => null,
        'write_off_account_id'         => null,
    ];

    protected $fillable = [
        'company_id',
        'ask_sale_currency',
    ];

    protected function casts(): array
    {
        return [
            'ask_sale_currency'            => 'boolean',
            'invoice_reminders_enabled'    => 'boolean',
            'invoice_reminder_days'        => 'integer',
            'invoice_reminder_user_id'     => 'integer',
            'invoice_reminders_started_at' => 'immutable_datetime',
            'goods_cost_account_id'        => 'integer',
            'write_off_account_id'         => 'integer',
        ];
    }

    /**
     * The company's row, or an unsaved one with the defaults.
     */
    public static function forCompany(int $companyId): self
    {
        return static::withoutGlobalScopes()->where('company_id', $companyId)->first()
            ?? new static(['company_id' => $companyId]);
    }
}
