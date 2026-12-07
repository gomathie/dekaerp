<?php

namespace Systems365\Account\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Models\Expense;

/**
 * The expenses that count as money paid out between two dates: posted, by
 * the date paid, in the company scope, amounts in company currency
 * (accounts_expenses.amount_total_company).
 *
 * An expense is paid straight from a bank or cash journal and has no payment
 * row, so RecordedPayments never sees it; the Overview showed "Money out 0"
 * for a company that had recorded hundreds of expenses (HiTrace, 2026-12-07).
 * One rule for the cash chart and the Expenses panel, so the two agree.
 * Only a posted entry counts: a cancelled expense paid nothing.
 */
class RecordedExpenses
{
    public static function between(Carbon $start, Carbon $end): Builder
    {
        return Expense::query()
            ->join('accounts_account_moves', 'accounts_account_moves.id', '=', 'accounts_expenses.move_id')
            ->where('accounts_account_moves.state', MoveState::POSTED)
            ->whereBetween('accounts_expenses.date', [$start->toDateString(), $end->toDateString()]);
    }
}
