<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Systems365\Support\Traits\BelongsToCompany;

/** A closed factory day (plan 13 §6.6). Written only by FactoryDays. */
class FactoryDay extends Model
{
    use BelongsToCompany;

    protected $table = 'water_factory_days';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'business_date' => 'date',
            'opening'       => 'decimal:4',
            'produced'      => 'decimal:4',
            'loaded_gate'   => 'decimal:4',
            'loaded_trucks' => 'decimal:4',
            'expected'      => 'decimal:4',
            'floor_count'   => 'decimal:4',
            'variance'      => 'decimal:4',
            'closed_at'     => 'datetime',
        ];
    }
}
