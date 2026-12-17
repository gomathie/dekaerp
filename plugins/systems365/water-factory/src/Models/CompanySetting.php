<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Scopes\CompanyScope;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * Per-company water factory switch (one row per company).
 */
class CompanySetting extends Model
{
    use BelongsToCompany;

    public const DEFAULT_SHIFTS = ['morning', 'afternoon', 'night'];

    public const DEFAULT_CHECKLIST = [
        'seal-test',
        'fill-volume',
        'tds',
        'ph',
        'clarity',
        'micro-sample',
    ];

    protected $table = 'water_factory_company_settings';

    /**
     * Mirrors the column default, so an unsaved instance from forCompany()
     * reads as switched off rather than null.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_enabled' => false,
        'lot_prefix' => 'WF',
    ];

    protected $fillable = [
        'company_id',
        'is_enabled',
        'enabled_at',
        'disabled_at',
        'enabled_by_id',
        'lot_prefix',
        'shift_names',
        'checklist_items',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled'      => 'boolean',
            'enabled_at'      => 'datetime',
            'disabled_at'     => 'datetime',
            'shift_names'     => 'array',
            'checklist_items' => 'array',
        ];
    }

    /**
     * The settings row of a company, whether or not it is active in the
     * session; an unsaved default instance when there is none.
     */
    public static function forCompany(int $companyId): self
    {
        return static::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)
            ->first()
            ?? new static(['company_id' => $companyId]);
    }

    /**
     * @return array<int, string>
     */
    public function shiftNames(): array
    {
        $names = $this->shift_names ?: self::DEFAULT_SHIFTS;

        return array_values(array_filter(array_map('strval', $names)));
    }

    /**
     * @return array<int, string>
     */
    public function checklistItems(): array
    {
        $items = $this->checklist_items ?: self::DEFAULT_CHECKLIST;

        return array_values(array_filter(array_map('strval', $items)));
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
