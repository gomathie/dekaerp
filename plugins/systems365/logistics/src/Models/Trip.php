<?php

namespace Systems365\Logistics\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Systems365\Chatter\Traits\HasChatter;
use Systems365\Chatter\Traits\HasLogActivity;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Logistics\Database\Factories\TripFactory;
use Systems365\Logistics\Enums\RoutingSource;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Support\LogisticsSequences;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * An operational vehicle and driver movement. One trip can carry several
 * shipments. State changes go through DispatchService (WP-4).
 */
class Trip extends Model
{
    use BelongsToCompany;
    use HasChatter, HasFactory, HasLogActivity, SoftDeletes;

    protected $table = 'logistics_trips';

    /**
     * Mirrors the column defaults in the trips migration.
     *
     * Postgres fills these on insert, but a model created in memory does not
     * know that and reads them back as null until it is reloaded - so a trip
     * returned straight from create() would have a null state, and
     * `$trip->state->value` a fatal error. Same trap as `users.is_active` and
     * `logistics_shipments.state`. Keep in step with the migration.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'state' => 'planned',
    ];

    protected $fillable = [
        'name',
        'state',
        'planned_start_at',
        'actual_start_at',
        'planned_end_at',
        'actual_end_at',
        'odometer_start',
        'odometer_end',
        'notes',
        'vehicle_id',
        // WP-22: an optional trailer hitched to the vehicle.
        'trailer_id',
        // WP-17 (O7): where the vehicle loads.
        'loading_dock',
        'driver_id',
        'dispatcher_id',
        'company_id',
        'creator_id',
    ];

    protected $casts = [
        'state'            => TripState::class,
        'planned_start_at' => 'datetime',
        'actual_start_at'  => 'datetime',
        'planned_end_at'   => 'datetime',
        'actual_end_at'    => 'datetime',
        'odometer_start'   => 'decimal:1',
        'odometer_end'     => 'decimal:1',
        // Fleet plan T6 (D18): from the GPS platform, written only by
        // FillTripDistance; not fillable, so a form or API cannot set it.
        'actual_distance_km' => 'decimal:1',
        // WP-18: written only by RoutePlanner, so not fillable.
        'planned_distance_km'      => 'decimal:2',
        'planned_duration_minutes' => 'integer',
        'routing_source'           => RoutingSource::class,
    ];

    public string $recordTitleAttribute = 'name';

    public function getModelTitle(): string
    {
        return __('logistics::models/trip.title');
    }

    protected function getLogAttributeLabels(): array
    {
        return [
            'state'                   => __('logistics::models/trip.log-attributes.state'),
            'vehicle.registration_no' => __('logistics::models/trip.log-attributes.vehicle'),
            'driver.name'             => __('logistics::models/trip.log-attributes.driver'),
            'planned_start_at'        => __('logistics::models/trip.log-attributes.planned-start-at'),
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    /**
     * WP-22: a Fleet vehicle whose type is a trailer. Adds its capacity to
     * the vehicle's; DispatchService refuses anything else in this place.
     */
    public function trailer(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'trailer_id')->withTrashed();
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class)->withTrashed();
    }

    public function dispatcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatcher_id');
    }

    public function shipments(): BelongsToMany
    {
        return $this->belongsToMany(Shipment::class, 'logistics_trip_shipments', 'trip_id', 'shipment_id')
            ->withPivot('leg_sequence', 'loading_sequence');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(Stop::class)->orderBy('planned_arrival_at');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ShipmentEvent::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * Fuel bought while this trip was on the road (WP-15). The link is set
     * by BookVehicleCostAsExpense, never from a form.
     */
    public function fuelEntries(): HasMany
    {
        return $this->hasMany(FuelEntry::class);
    }

    /**
     * CO2 of the fuel bought on this trip, in kg (O14): litres times the
     * fuel type's factor, the one rule in FuelEntry::co2Kg(). Read past the
     * scopes and held to the trip's company, so the figure does not depend
     * on who looks.
     */
    public function co2Kg(): float
    {
        return round(FuelEntry::withoutGlobalScopes()
            ->where('trip_id', $this->getKey())
            ->where('company_id', $this->company_id)
            ->get()
            ->sum(fn (FuelEntry $entry): float => $entry->co2Kg()), 1);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    protected static function newFactory(): TripFactory
    {
        return TripFactory::new();
    }

    protected static function booted(): void
    {
        static::creating(function (self $trip): void {
            $trip->creator_id ??= Auth::id();

            if (blank($trip->name) && $trip->company_id) {
                $trip->name = LogisticsSequences::next(LogisticsSequences::TRIP, (int) $trip->company_id);
            }
        });
    }
}
