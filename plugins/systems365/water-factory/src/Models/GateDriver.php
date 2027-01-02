<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Models\Driver;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\WaterFactory\Support\TruckDeliveries;

/**
 * A driver who buys and loads at the gate (plan 13 D-GF-15). Any vehicle,
 * any employer; linked to a Fleet driver only when he is one of the
 * company's own. Removed drivers are soft deleted so past loads keep him.
 */
class GateDriver extends Model
{
    use BelongsToCompany;
    use SoftDeletes;

    protected $table = 'water_factory_gate_drivers';

    protected $fillable = ['company_id', 'name', 'phone', 'customer_id', 'fleet_driver_id'];

    protected $casts = [
        'last_seen_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $driver): void {
            $driver->name = trim((string) preg_replace('/\s+/', ' ', (string) $driver->name));

            if ($driver->name === '') {
                throw ValidationException::withMessages(['name' => __('water-factory::exceptions.driver-name-required')]);
            }

            // Ids come from a form or the API: another tenant's customer or
            // Fleet driver is refused, never linked.
            if ($driver->customer_id) {
                $customerCompany = Partner::withoutGlobalScopes()->whereKey($driver->customer_id)->whereNull('deleted_at')->first(['id', 'company_id']);

                if (! $customerCompany || ($customerCompany->company_id !== null && (int) $customerCompany->company_id !== (int) $driver->company_id)) {
                    throw ValidationException::withMessages(['customer_id' => __('water-factory::exceptions.other-company')]);
                }
            }

            // Fleet is optional: without it no Fleet driver can be named.
            if ($driver->fleet_driver_id && ! TruckDeliveries::fleetAvailableFor((int) $driver->company_id)) {
                throw ValidationException::withMessages(['fleet_driver_id' => __('water-factory::exceptions.other-company')]);
            }

            if ($driver->fleet_driver_id) {
                $fleetCompany = Driver::withoutGlobalScopes()->whereKey($driver->fleet_driver_id)->value('company_id');

                if ((int) $fleetCompany !== (int) $driver->company_id) {
                    throw ValidationException::withMessages(['fleet_driver_id' => __('water-factory::exceptions.other-company')]);
                }
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'customer_id')->withTrashed();
    }

    public function fleetDriver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'fleet_driver_id');
    }

    public function loads(): HasMany
    {
        return $this->hasMany(GateLoad::class, 'gate_driver_id');
    }
}
