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

    /**
     * The parts of the factory flow a company may switch on (plan 13 GF-1).
     * Later packages ask uses(); nothing reads the columns directly.
     */
    public const PARTS = [
        'gate_sales',
        'truck_deliveries',
        'bagger_register',
        'material_check',
        'security_collections',
        'day_close',
    ];

    /**
     * The two starting set-ups (D-GF-3). "standard" is plan 11's flow; "gate"
     * is the Blue Water workflow (docs/planned/11-water-factory-workflow.md)
     * with their own trucks kept on (D-GF-5). A preset only fills the parts;
     * each part can still be changed afterwards.
     *
     * @var array<string, array<string, bool>>
     */
    public const PRESETS = [
        'standard' => [
            'gate_sales'           => false,
            'truck_deliveries'     => true,
            'bagger_register'      => false,
            'material_check'       => false,
            'security_collections' => false,
            'day_close'            => false,
        ],
        'gate' => [
            'gate_sales'           => true,
            'truck_deliveries'     => true,
            'bagger_register'      => true,
            'material_check'       => true,
            'security_collections' => true,
            'day_close'            => true,
        ],
    ];

    protected $table = 'water_factory_company_settings';

    /**
     * Mirrors the column default, so an unsaved instance from forCompany()
     * reads as switched off rather than null.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_enabled'           => false,
        'lot_prefix'           => 'WF',
        'gate_sales'           => false,
        'truck_deliveries'     => true,
        'bagger_register'      => false,
        'material_check'       => false,
        'security_collections' => false,
        'day_close'            => false,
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
            // Parts and the floor location are written only by FlowSetup
            // (forceFill), so they are deliberately not fillable.
            'gate_sales'           => 'boolean',
            'truck_deliveries'     => 'boolean',
            'bagger_register'      => 'boolean',
            'material_check'       => 'boolean',
            'security_collections' => 'boolean',
            'day_close'            => 'boolean',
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

    /** Whether the company uses this part of the flow (PARTS). */
    public function uses(string $part): bool
    {
        if (! in_array($part, self::PARTS, true)) {
            throw new \InvalidArgumentException("Unknown water factory part [{$part}].");
        }

        return (bool) $this->getAttribute($part);
    }

    /** The preset the parts match exactly, or null for a mix of the two. */
    public function preset(): ?string
    {
        foreach (self::PRESETS as $name => $parts) {
            if (collect($parts)->every(fn (bool $on, string $part): bool => $this->uses($part) === $on)) {
                return $name;
            }
        }

        return null;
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
