<?php

namespace Systems365\Logistics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * One load of a trip. The submission key makes a second load of the same
 * trip return this row instead of writing stock twice.
 */
class TripLoad extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected static string $parentCompanyModel = Trip::class;

    protected static string $parentCompanyKey = 'trip_id';

    protected $table = 'logistics_trip_loads';

    protected $fillable = [
        'submission_key',
        'loaded_at',
        'trip_id',
        'loaded_by_id',
        'company_id',
    ];

    protected $casts = [
        'loaded_at' => 'datetime',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StopLine::class, 'trip_id', 'trip_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
