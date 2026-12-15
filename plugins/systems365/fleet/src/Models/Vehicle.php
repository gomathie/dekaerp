<?php

namespace Systems365\Fleet\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Systems365\Field\Traits\HasCustomFields;
use Systems365\Fleet\Database\Factories\VehicleFactory;
use Systems365\Fleet\Enums\VehicleOwnership;
use Systems365\Partner\Models\Partner;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * trips() is added by Logistics (LogisticsServiceProvider) when it is
 * installed: Fleet is sold on its own and must not name a Logistics class.
 */
class Vehicle extends Model
{
    use BelongsToCompany;
    use HasCustomFields, HasFactory, SoftDeletes;

    protected $table = 'logistics_vehicles';

    /**
     * Mirrors the column defaults in the vehicles migration. See Logistics' Trip for why.
     *
     * `is_active` matters most here: DispatchService refuses to dispatch an
     * archived vehicle, and a freshly created one reading back null would be
     * treated as archived until reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'ownership'   => 'owned',
        'is_active'   => true,
        'is_bookable' => true,
    ];

    protected $fillable = [
        'registration_no',
        'name',
        'ownership',
        'capacity_kg',
        'capacity_m3',
        'equipment_id',
        'telematics_device_ref',
        'telematics_agent_id',
        'last_latitude',
        'last_longitude',
        'last_located_at',
        'is_active',
        'is_bookable',
        'vehicle_type_id',
        'carrier_id',
        'default_driver_id',
        'company_id',
        'creator_id',
    ];

    protected $casts = [
        'ownership'       => VehicleOwnership::class,
        'capacity_kg'     => 'decimal:3',
        'capacity_m3'     => 'decimal:3',
        'last_latitude'   => 'decimal:7',
        'last_longitude'  => 'decimal:7',
        'last_located_at' => 'datetime',
        'is_active'       => 'boolean',
        'is_bookable'     => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Vehicles staff may book (Fleet plan B1, VB11): active and ticked
     * Bookable. Bookings read this, never the flag on its own.
     */
    public function scopeBookable(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_bookable', true);
    }

    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'carrier_id');
    }

    public function defaultDriver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'default_driver_id');
    }

    /**
     * Off-the-road periods (WP-25). Written by VehicleDowntimeService only.
     */
    public function downtimes(): HasMany
    {
        return $this->hasMany(VehicleDowntime::class);
    }

    /**
     * Bookings (Fleet plan B2). Written by VehicleBookingService only.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(VehicleBooking::class);
    }

    /**
     * Papers: insurance, roadworthiness, permits, contracts (WP-14, O1).
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * Who drove it when (O4). Written by AssignmentLog only.
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(VehicleAssignment::class);
    }

    /**
     * Fuel and service log (WP-15, O2). Written by VehicleLogService only.
     */
    public function fuelEntries(): HasMany
    {
        return $this->hasMany(FuelEntry::class);
    }

    public function serviceEntries(): HasMany
    {
        return $this->hasMany(ServiceEntry::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    protected static function newFactory(): VehicleFactory
    {
        return VehicleFactory::new();
    }

    protected static function booted(): void
    {
        static::creating(function (self $vehicle): void {
            $vehicle->creator_id ??= Auth::id();
        });
    }
}
