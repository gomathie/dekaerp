<?php

namespace Systems365\Fleet\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Systems365\Security\Models\User;
use Systems365\Support\Exceptions\CompanyMismatchException;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * Who drove a vehicle when, and who is planned to (Logistics plan §6b O4).
 * Open while ended_at is null; a planned row (is_planned) is a future
 * driver, not the person on the road.
 *
 * Written only by Fleet\Services\AssignmentLog. The company is the vehicle's
 * (InheritsParentCompany), and a driver of another company is refused.
 */
class VehicleAssignment extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected $table = 'logistics_vehicle_assignments';

    protected static string $parentCompanyModel = Vehicle::class;

    protected static string $parentCompanyKey = 'vehicle_id';

    protected $attributes = [
        'is_planned' => false,
    ];

    // company_id and creator_id are not fillable: the company comes from the
    // vehicle and the person from the signed-in user.
    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'started_at',
        'ended_at',
        'is_planned',
        'trip_id',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at'   => 'datetime',
        'is_planned' => 'boolean',
    ];

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('ended_at')->where('is_planned', false);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class)->withTrashed();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    protected static function booted(): void
    {
        static::creating(function (self $assignment): void {
            $assignment->creator_id ??= Auth::id();
        });

        // Registered after InheritsParentCompany's hook, so company_id is the
        // vehicle's here. A driver of another client on this vehicle's
        // history would name a stranger in a fine or an incident.
        static::saving(function (self $assignment): void {
            if (! $assignment->isDirty(['driver_id', 'company_id'])) {
                return;
            }

            $driverCompanyId = Driver::withoutGlobalScopes()->withTrashed()->whereKey($assignment->driver_id)->value('company_id');

            if ($driverCompanyId === null || (int) $driverCompanyId !== (int) $assignment->company_id) {
                throw CompanyMismatchException::between('VehicleAssignment', 'Driver');
            }
        });
    }
}
