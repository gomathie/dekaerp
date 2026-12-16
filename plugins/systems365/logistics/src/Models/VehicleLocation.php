<?php

namespace Systems365\Logistics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * Van stock lives on an Inventory location owned by Logistics, so Fleet
 * files stay untouched (A-WF-14). Only an internal location of the
 * vehicle's company is stored.
 */
class VehicleLocation extends Model
{
    use BelongsToCompany;

    protected $table = 'logistics_vehicle_locations';

    protected $fillable = [
        'vehicle_id',
        'location_id',
        'warehouse_id',
        'company_id',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
