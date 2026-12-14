<?php

namespace Systems365\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * IZ-5 (invoice parity plan): an invoice's reminder switch and expected payment date.
 * Nothing is fillable: only `Account\Services\InvoiceFollowUps` writes it,
 * after its own permission and company checks.
 */
class InvoiceFollowUp extends Model
{
    use BelongsToCompany, InheritsParentCompany;

    protected static string $parentCompanyModel = Move::class;

    protected static string $parentCompanyKey = 'move_id';

    protected $table = 'accounts_invoice_follow_ups';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['reminders_stopped' => 'boolean', 'expected_payment_date' => 'date'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Move::class, 'move_id');
    }

    /**
     * The invoice's row, read past the scopes by its own key: the reminder
     * job runs with no user.
     */
    public static function forMove(Move $move): ?self
    {
        return static::withoutGlobalScopes()->where('move_id', $move->getKey())->first();
    }
}
