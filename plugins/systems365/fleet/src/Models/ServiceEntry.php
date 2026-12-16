<?php

namespace Systems365\Fleet\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Systems365\Fleet\Database\Factories\ServiceEntryFactory;
use Systems365\Fleet\Models\Concerns\IsVehicleCost;
use Systems365\Partner\Models\Partner;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * A repair or service paid for a vehicle (Logistics plan §6b O2), a sibling
 * of the fuel entry. Work orders stay in Maintenance (equipment_id on the
 * vehicle); this is what the work cost.
 *
 * Written only by Fleet\Services\VehicleLogService.
 */
class ServiceEntry extends Model
{
    use BelongsToCompany;
    use HasFactory, InheritsParentCompany, IsVehicleCost;

    protected $table = 'logistics_service_entries';

    public const FILE_DIRECTORY = 'fleet/services';

    protected static string $parentCompanyModel = Vehicle::class;

    protected static string $parentCompanyKey = 'vehicle_id';

    protected $fillable = [
        'vehicle_id',
        'vendor_id',
        'serviced_at',
        'description',
        'amount',
        'currency_id',
        'odometer',
        'receipt_path',
        'notes',
    ];

    protected $casts = [
        'serviced_at' => 'date',
        'amount'      => 'decimal:4',
        'odometer'    => 'decimal:1',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'vendor_id');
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

    protected static function newFactory(): ServiceEntryFactory
    {
        return ServiceEntryFactory::new();
    }

    protected static function booted(): void
    {
        static::creating(function (self $entry): void {
            $entry->creator_id ??= Auth::id();
        });
    }
}
