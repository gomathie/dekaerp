<?php

namespace Systems365\Fleet\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Systems365\Fleet\Database\Factories\VehicleTypeFactory;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * Shared configuration (see ServiceType).
 */
class VehicleType extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $table = 'logistics_vehicle_types';

    /**
     * Mirrors the column default, so a type made in memory is not a trailer.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_trailer' => false,
    ];

    protected $fillable = [
        'name',
        'code',
        'capacity_kg',
        'capacity_m3',
        // Logistics WP-22: a trailer rides behind a vehicle on a trip.
        'is_trailer',
        'is_active',
        'sort',
        'company_id',
        'creator_id',
    ];

    protected $casts = [
        'capacity_kg' => 'decimal:3',
        'capacity_m3' => 'decimal:3',
        'is_trailer'  => 'boolean',
        'is_active'   => 'boolean',
        'sort'        => 'integer',
    ];

    public static function autoAssignsCompany(): bool
    {
        return false;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    protected static function newFactory(): VehicleTypeFactory
    {
        return VehicleTypeFactory::new();
    }

    protected static function booted(): void
    {
        static::creating(function (self $record): void {
            $record->creator_id ??= Auth::id();
        });
    }
}
