<?php

namespace Systems365\Logistics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Country;
use Systems365\Support\Models\State;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A destination for rate cards (WP-19, O6): a country, a state or region,
 * and postal-code prefixes. Empty conditions match every destination.
 */
class RateZone extends Model
{
    use BelongsToCompany;

    protected $table = 'logistics_rate_zones';

    protected $fillable = [
        'name',
        'country_id',
        'state_id',
        'zip_prefixes',
        'company_id',
        'creator_id',
    ];

    /**
     * @return array<int, string>
     */
    public function zipPrefixList(): array
    {
        return array_values(array_filter(array_map(
            fn (string $prefix): string => strtoupper(str_replace(' ', '', $prefix)),
            preg_split('/[,;\s]+/', (string) $this->zip_prefixes) ?: [],
        )));
    }

    /**
     * Does a destination fall in this zone? Every condition set must hold.
     */
    public function matches(?int $countryId, ?int $stateId, ?string $zip): bool
    {
        if ($this->country_id !== null && $this->country_id !== $countryId) {
            return false;
        }

        if ($this->state_id !== null && $this->state_id !== $stateId) {
            return false;
        }

        $prefixes = $this->zipPrefixList();

        if ($prefixes === []) {
            return true;
        }

        $zip = strtoupper(str_replace(' ', '', (string) $zip));

        if ($zip === '') {
            return false;
        }

        foreach ($prefixes as $prefix) {
            if (str_starts_with($zip, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * How narrow the zone is, so the narrowest matching zone wins: postal
     * codes, then a state, then a country, then everywhere.
     */
    public function specificity(): int
    {
        return match (true) {
            $this->zipPrefixList() !== [] => 3,
            $this->state_id !== null      => 2,
            $this->country_id !== null    => 1,
            default                       => 0,
        };
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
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
        static::creating(function (self $zone): void {
            $zone->creator_id ??= Auth::id();
        });
    }
}
