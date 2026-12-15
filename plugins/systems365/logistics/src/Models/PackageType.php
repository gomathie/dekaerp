<?php

namespace Systems365\Logistics\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Systems365\Logistics\Database\Factories\PackageTypeFactory;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * Shared configuration (see ServiceType). Not Inventory's PackageType, which
 * describes warehouse packaging.
 */
class PackageType extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $table = 'logistics_package_types';

    protected $fillable = [
        'name',
        'code',
        'length_cm',
        'width_cm',
        'height_cm',
        'weight_kg',
        'max_weight_kg',
        'is_active',
        'sort',
        'company_id',
        'creator_id',
    ];

    protected $casts = [
        'length_cm'     => 'decimal:2',
        'width_cm'      => 'decimal:2',
        'height_cm'     => 'decimal:2',
        'weight_kg'     => 'decimal:3',
        'max_weight_kg' => 'decimal:3',
        'is_active'     => 'boolean',
        'sort'          => 'integer',
    ];

    public static function autoAssignsCompany(): bool
    {
        return false;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * What a cargo line of $quantity packages of this type fills in (WP-20):
     * each dimension as typed, weight and volume for the whole line, since
     * a line's weight_kg and volume_m3 are line totals (ShipmentTotals sums
     * them). Only what the template knows; the line stays editable.
     *
     * @return array<string, float>
     */
    public function lineDefaults(float $quantity): array
    {
        $quantity = max($quantity, 0);
        $values = [];

        if ($this->length_cm !== null && $this->width_cm !== null && $this->height_cm !== null) {
            $values['length_cm'] = (float) $this->length_cm;
            $values['width_cm'] = (float) $this->width_cm;
            $values['height_cm'] = (float) $this->height_cm;
            $values['volume_m3'] = round((float) $this->length_cm * (float) $this->width_cm * (float) $this->height_cm / 1_000_000 * $quantity, 3);
        }

        if ($this->weight_kg !== null) {
            $values['weight_kg'] = round((float) $this->weight_kg * $quantity, 3);
        }

        return $values;
    }

    /**
     * Does a line of this type carry more per package than the type allows
     * (O8)? Only a warning: the line is still saved, because the scale at
     * the dock knows better than the template. A line with no quantity is
     * read as one package.
     */
    public function isExceededBy(mixed $lineWeightKg, mixed $quantity): bool
    {
        if ($this->max_weight_kg === null || ! is_numeric($lineWeightKg)) {
            return false;
        }

        $packages = is_numeric($quantity) && (float) $quantity > 0 ? (float) $quantity : 1.0;

        return round((float) $lineWeightKg / $packages, 3) > (float) $this->max_weight_kg;
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    protected static function newFactory(): PackageTypeFactory
    {
        return PackageTypeFactory::new();
    }

    protected static function booted(): void
    {
        static::creating(function (self $record): void {
            $record->creator_id ??= Auth::id();
        });
    }
}
