<?php

namespace Systems365\Fleet\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Systems365\Employee\Models\Employee;
use Systems365\Fleet\Database\Factories\VehicleBookingFactory;
use Systems365\Fleet\Enums\BookingPurpose;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A request to use a company vehicle for a period (Fleet plan §4, B2).
 *
 * Written only through Fleet\Services\VehicleBookingService. The company is
 * set there from the vehicle (or the requester's checked company when only a
 * type is asked for), never from the form. State, decision and check-out
 * fields are not fillable: a request cannot approve itself.
 */
class VehicleBooking extends Model
{
    use BelongsToCompany;
    use HasFactory, SoftDeletes;

    protected $table = 'logistics_vehicle_bookings';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'state'           => 'requested',
        'needs_driver'    => false,
        'self_approved'   => false,
        'damage_reported' => false,
    ];

    protected $fillable = [
        'vehicle_id',
        'vehicle_type_id',
        'employee_id',
        'driver_id',
        'starts_at',
        'ends_at',
        'purpose',
        'reason',
        'destination',
        'passengers',
        'needs_driver',
    ];

    protected $casts = [
        'starts_at'               => 'datetime',
        'ends_at'                 => 'datetime',
        'decided_at'              => 'datetime',
        'checked_out_at'          => 'datetime',
        'checked_in_at'           => 'datetime',
        'late_return_notified_at' => 'datetime',
        'state'                   => BookingState::class,
        'purpose'                 => BookingPurpose::class,
        'needs_driver'            => 'boolean',
        'self_approved'           => 'boolean',
        'damage_reported'         => 'boolean',
        'passengers'              => 'integer',
        'odometer_out'            => 'decimal:1',
        'odometer_in'             => 'decimal:1',
        'fuel_out'                => 'integer',
        'fuel_in'                 => 'integer',
        'photos_out'              => 'array',
        'photos_in'               => 'array',
    ];

    /**
     * Bookings that hold their vehicle in [from, until): approved or in use,
     * half-open, so one ending at 12:00 and one starting at 12:00 do not
     * clash.
     */
    public function scopeHoldingBetween(Builder $query, mixed $from, mixed $until): Builder
    {
        return $query
            ->whereIn('state', BookingState::holdingVehicle())
            ->where('starts_at', '<', $until)
            ->where('ends_at', '>', $from);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    protected static function newFactory(): VehicleBookingFactory
    {
        return VehicleBookingFactory::new();
    }
}
