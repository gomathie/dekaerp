<?php

namespace Systems365\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Inventory\Enums\LotQualityState;
use Systems365\Security\Models\User;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * One quality decision on a lot. Append-only: a later decision is a new
 * row, never an edit, so who released a lot and when cannot be rewritten.
 * The company is the lot's, never the acting user's (InheritsParentCompany).
 */
class LotQualityDecision extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected static string $parentCompanyModel = Lot::class;

    protected static string $parentCompanyKey = 'lot_id';

    protected $table = 'inventories_lot_quality_decisions';

    protected $fillable = [
        'lot_id',
        'state',
        'reason',
        'checklist',
        'maker_id',
        'decided_by_id',
    ];

    protected function casts(): array
    {
        return [
            'state'     => LotQualityState::class,
            'checklist' => 'array',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::updating(function (): void {
            throw new \RuntimeException(__('inventories::lot-quality.errors.decision-immutable'));
        });

        static::deleting(function (): void {
            throw new \RuntimeException(__('inventories::lot-quality.errors.decision-immutable'));
        });
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_id');
    }

    public function maker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'maker_id');
    }
}
