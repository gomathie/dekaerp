<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Partner\Models\Partner;
use Systems365\Security\Models\User;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * Money security took at the gate (plan 13 §6.5). A record until the office
 * accepts it at handover (A-GF-4). Written only by GateCollections.
 */
class GateCollection extends Model
{
    use BelongsToCompany;

    protected $table = 'water_factory_gate_collections';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'amount'       => 'decimal:4',
            'collected_at' => 'datetime',
        ];
    }

    public function gateLoad(): BelongsTo
    {
        return $this->belongsTo(GateLoad::class, 'gate_load_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'customer_id')->withTrashed();
    }

    public function collectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_id');
    }

    /** The guard's name, from his account or as typed when he has none (D-GF-16). */
    public function holderName(): string
    {
        return (string) ($this->collected_by_name ?? $this->collectedBy?->name ?? '—');
    }
}
