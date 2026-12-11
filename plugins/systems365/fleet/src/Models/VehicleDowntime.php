<?php

namespace Systems365\Fleet\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Systems365\Fleet\Database\Factories\VehicleDowntimeFactory;
use Systems365\Fleet\Enums\DowntimeReason;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * A period a vehicle was off the road (WP-25): open while ends_at is null.
 *
 * Written only through Fleet\Services\VehicleDowntimeService, read through
 * Fleet\Services\VehicleAvailability. The company is the vehicle's, never
 * the session's (InheritsParentCompany).
 */
class VehicleDowntime extends Model
{
    use BelongsToCompany;
    use HasFactory, InheritsParentCompany;

    protected $table = 'logistics_vehicle_downtimes';

    protected static string $parentCompanyModel = Vehicle::class;

    protected static string $parentCompanyKey = 'vehicle_id';

    /**
     * Mirrors the column default, so an unsaved instance reads a reason.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'reason' => 'repair',
    ];

    // company_id, creator_id and ended_by_id are not fillable: the company
    // comes from the vehicle and the people from the signed-in user.
    protected $fillable = [
        'vehicle_id',
        'starts_at',
        'ends_at',
        'reason',
        'notes',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at'   => 'datetime',
        'reason'    => DowntimeReason::class,
    ];

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('ends_at');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function endedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ended_by_id');
    }

    protected static function newFactory(): VehicleDowntimeFactory
    {
        return VehicleDowntimeFactory::new();
    }

    protected static function booted(): void
    {
        static::creating(function (self $downtime): void {
            $downtime->creator_id ??= Auth::id();
        });
    }
}
