<?php

namespace Systems365\Account\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Systems365\Account\Database\Factories\ExpenseFactory;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A cost paid straight from a bank or cash journal (plan #10 Z1).
 *
 * Written only through Account\Services\ExpenseRecorder, which also posts,
 * rewrites and cancels the entry in move_id. None of company_id, number,
 * move_id, the computed amounts or the rate is fillable: a form or a
 * tampered Livewire payload must not choose which company an expense is
 * filed under, which entry it owns, or what the books say it cost.
 */
class Expense extends Model
{
    use BelongsToCompany, HasFactory, SoftDeletes;

    protected $table = 'accounts_expenses';

    protected $fillable = [
        'date',
        'currency_id',
        'amount',
        'expense_account_id',
        'journal_id',
        'partner_id',
        'tax_id',
        'amount_includes_tax',
        'reference',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'date'                 => 'date',
            'amount'               => 'decimal:4',
            'currency_rate'        => 'decimal:10',
            'amount_total'         => 'decimal:4',
            'amount_tax'           => 'decimal:4',
            'amount_total_company' => 'decimal:4',
            'amount_includes_tax'  => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'expense_account_id');
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }

    public function partner(): BelongsTo
    {
        // A deleted contact keeps its name on its old documents (UF-041, upstream
        // #1732/#1739); without it they showed no name and could not be printed.
        // Emails and SMS still refuse a deleted contact.
        return $this->belongsTo(Partner::class)->withTrashed();
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }

    public function move(): BelongsTo
    {
        return $this->belongsTo(Move::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * Whether the entry is an expense's own, posted in the journal the
     * expense was paid from (Z2). Read past the global scopes: Move's
     * saving hook asks this for whoever is acting, and a scoped miss would
     * silently move the entry out of its bank journal. Deleted expenses
     * count too: their cancelled entry stays where it was posted.
     */
    public static function ownsMove(Move $move): bool
    {
        if (! $move->exists) {
            return false;
        }

        return static::withoutGlobalScopes()
            ->where('move_id', $move->getKey())
            ->where('journal_id', $move->journal_id)
            ->exists();
    }

    protected static function newFactory(): ExpenseFactory
    {
        return ExpenseFactory::new();
    }
}
