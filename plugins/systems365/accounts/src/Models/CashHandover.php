<?php

namespace Systems365\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Fleet\Models\Driver;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * Driver cash counted by the cashier. The difference is a driver shortage,
 * never a change to the customer's invoice (D-WF-6).
 */
class CashHandover extends Model
{
    use BelongsToCompany;

    protected $table = 'accounts_cash_handovers';

    protected $fillable = [
        'expected_cash',
        'counted_cash',
        'difference',
        'idempotency_key',
        'driver_id',
        'trip_id',
        'from_journal_id',
        'to_journal_id',
        'transfer_move_id',
        'shortage_move_id',
        'company_id',
        'creator_id',
    ];

    protected $casts = [
        'expected_cash' => 'decimal:4',
        'counted_cash'  => 'decimal:4',
        'difference'    => 'decimal:4',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
