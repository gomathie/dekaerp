<?php

namespace Systems365\Fleet\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Systems365\Fleet\Database\Factories\FuelEntryFactory;
use Systems365\Fleet\Enums\FuelType;
use Systems365\Fleet\Models\Concerns\IsVehicleCost;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * One fill-up (Logistics plan WP-15): litres, cost, odometer, station and
 * receipt. Written only by Fleet\Services\VehicleLogService, which checks the
 * odometer against the vehicle's history (O3) and, where the company uses
 * Logistics, has it booked as an expense on the WP-8 path.
 *
 * trip_id and expense_id are Logistics' keys and Fleet never reads them as
 * relations (Fleet is sold on its own); Logistics adds Trip::fuelEntries().
 */
class FuelEntry extends Model
{
    use BelongsToCompany;
    use HasFactory, InheritsParentCompany, IsVehicleCost;

    protected $table = 'logistics_fuel_entries';

    public const FILE_DIRECTORY = 'fleet/fuel';

    protected static string $parentCompanyModel = Vehicle::class;

    protected static string $parentCompanyKey = 'vehicle_id';

    protected $attributes = [
        'fuel_type' => 'diesel',
    ];

    // company_id, trip_id, expense_id and creator_id are not fillable: the
    // company comes from the vehicle; the trip (the vehicle's trip on the
    // road at filled_at) and the expense link are set by Logistics.
    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'filled_at',
        'fuel_type',
        'litres',
        'amount',
        'currency_id',
        'odometer',
        'station',
        'receipt_path',
        'notes',
    ];

    protected $casts = [
        'filled_at' => 'datetime',
        'fuel_type' => FuelType::class,
        'litres'    => 'decimal:2',
        'amount'    => 'decimal:4',
        'odometer'  => 'decimal:1',
    ];

    /**
     * O14: litres times the fuel's factor (FuelType::co2KgPerLitre()).
     */
    public function co2Kg(): float
    {
        return round((float) $this->litres * ($this->fuel_type ?? FuelType::DIESEL)->co2KgPerLitre(), 2);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class)->withTrashed();
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    protected static function newFactory(): FuelEntryFactory
    {
        return FuelEntryFactory::new();
    }

    protected static function booted(): void
    {
        static::creating(function (self $entry): void {
            $entry->creator_id ??= Auth::id();
        });
    }
}
