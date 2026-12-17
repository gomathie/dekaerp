<?php

namespace Systems365\Fleet\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * A stored GPS position (Fleet plan T5), kept for VB12 and pruned after
 * TelematicsPositions::RETENTION_DAYS. Written only by TelematicsPositions;
 * the company is the vehicle's, never the session's.
 */
class VehiclePosition extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    public const UPDATED_AT = null;

    protected $table = 'fleet_vehicle_positions';

    protected static string $parentCompanyModel = Vehicle::class;

    protected static string $parentCompanyKey = 'vehicle_id';

    protected $fillable = [
        'vehicle_id',
        'latitude',
        'longitude',
        'speed_kmh',
        'located_at',
        'without_cover',
    ];

    protected $casts = [
        'latitude'      => 'decimal:7',
        'longitude'     => 'decimal:7',
        'speed_kmh'     => 'decimal:1',
        'located_at'    => 'datetime',
        'without_cover' => 'boolean',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }
}
