<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Support\Traits\BelongsToCompany;

/** The office counting security's money in (plan 13 §6.5). Written only by GateCollections. */
class GateHandover extends Model
{
    use BelongsToCompany;

    protected $table = 'water_factory_gate_handovers';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'recorded_total' => 'decimal:4',
            'counted_total'  => 'decimal:4',
        ];
    }

    public function collections(): HasMany
    {
        return $this->hasMany(GateCollection::class, 'handover_id');
    }
}
