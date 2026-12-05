<?php

namespace Systems365\Purchase\Models;

use Illuminate\Database\Eloquent\Model;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * Per-company purchase switches, one row per company (TRACE365, 2026-11-30).
 * Read through forCompany(), never through the scoped model: a company's
 * switch must be found whoever is acting.
 */
class CompanySetting extends Model
{
    use BelongsToCompany;

    protected $table = 'purchases_company_settings';

    /**
     * Mirrors the column default, so an unsaved row from forCompany() reads
     * the same as a saved one (the users.is_active trap).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'goods_received_on_confirm' => true,
    ];

    protected $fillable = [
        'company_id',
        'goods_received_on_confirm',
    ];

    protected function casts(): array
    {
        return [
            'goods_received_on_confirm' => 'boolean',
        ];
    }

    public static function forCompany(int $companyId): self
    {
        return static::withoutGlobalScopes()->where('company_id', $companyId)->first()
            ?? new static(['company_id' => $companyId]);
    }
}
