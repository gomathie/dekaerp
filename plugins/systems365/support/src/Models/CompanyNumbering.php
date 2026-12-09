<?php

namespace Systems365\Support\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Systems365\Support\Enums\SequenceResetFrequency;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A company's numbering choices, one row per company (owner, 2026-12-09).
 * Read through forCompany(), never through the scoped model: the choice must
 * be found whoever is acting, a queued job and the console included.
 * Written only by CompanyNumberingChoice (the choice) and
 * SequenceFormatUpgrade (the pending flag).
 */
class CompanyNumbering extends Model
{
    use BelongsToCompany;

    protected $table = 'support_company_numbering';

    /**
     * Mirrors the column defaults, so an unsaved row from forCompany() reads
     * the same as a saved one (the users.is_active trap).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'orders_restart_yearly'  => true,
        'layout_upgrade_pending' => false,
    ];

    protected $fillable = [
        'company_id',
        'orders_restart_yearly',
    ];

    protected function casts(): array
    {
        return [
            'orders_restart_yearly'  => 'boolean',
            'layout_upgrade_pending' => 'boolean',
        ];
    }

    public static function forCompany(?int $companyId): self
    {
        // No row for a shared sequence; and none before support's
        // 2026_12_07_000000 migration has run (a deploy's code is live a
        // moment before its migrate), when every company has the default.
        if ($companyId === null || ! Schema::hasTable('support_company_numbering')) {
            return new static(['company_id' => $companyId]);
        }

        return static::withoutGlobalScopes()->where('company_id', $companyId)->first()
            ?? new static(['company_id' => $companyId]);
    }

    /**
     * How a sequence the choice governs restarts in this company: yearly
     * unless the company chose to keep counting. A shared sequence (no
     * company) always restarts yearly, the default.
     */
    public static function restartFor(?int $companyId): SequenceResetFrequency
    {
        return static::forCompany($companyId)->orders_restart_yearly
            ? SequenceResetFrequency::YEARLY
            : SequenceResetFrequency::NEVER;
    }
}
