<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Account\Models\CashHandover;
use Systems365\Logistics\Models\Trip;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;
use Systems365\WaterFactory\Enums\CloseoutState;

class Closeout extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected static string $parentCompanyModel = Trip::class;

    protected static string $parentCompanyKey = 'trip_id';

    protected $table = 'water_factory_closeouts';

    protected $fillable = [
        'state',
        'submission_key',
        'cash_collected',
        'momo_verified',
        'momo_pending',
        'credit',
        'counted_cash',
        'shortage',
        'collection_payment_ids',
        'trip_id',
        'handover_id',
        'closed_by_id',
        'closed_at',
        'company_id',
    ];

    protected $casts = [
        'state'                  => CloseoutState::class,
        'cash_collected'         => 'decimal:4',
        'momo_verified'          => 'decimal:4',
        'momo_pending'           => 'decimal:4',
        'credit'                 => 'decimal:4',
        'counted_cash'           => 'decimal:4',
        'shortage'               => 'decimal:4',
        'collection_payment_ids' => 'array',
        'closed_at'              => 'datetime',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function handover(): BelongsTo
    {
        return $this->belongsTo(CashHandover::class, 'handover_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
