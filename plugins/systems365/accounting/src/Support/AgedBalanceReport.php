<?php

namespace Systems365\Accounting\Support;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\PartialReconcile;

class AgedBalanceReport
{
    /**
     * @param  list<int>  $journalIds
     * @param  list<int>  $partnerIds
     * @param  list<int>|null  $companyIds
     * @return array{partners: array<int, array<string, mixed>>, as_of_date: Carbon, period: int, has_unposted: bool}
     */
    public function data(
        AccountType $type,
        Carbon $asOfDate,
        string $basis = 'due_date',
        int $period = 30,
        array $journalIds = [],
        array $partnerIds = [],
        bool $postedOnly = true,
        ?array $companyIds = null,
    ): array {
        $rateMap = CompanyRateMap::make($companyIds, $asOfDate->toDateString());
        $companyIds = $companyIds ?? $rateMap->companyIds();
        $factor = $type === AccountType::LIABILITY_PAYABLE ? -1 : 1;

        // The ageing pages and this summary must share residual, posting, date and currency rules.
        $query = MoveLine::select(
            'accounts_account_move_lines.*',
            'accounts_account_moves.name as move_name',
            'accounts_account_moves.invoice_date',
            'accounts_account_moves.invoice_date_due',
            'accounts_account_moves.reference',
            'accounts_account_moves.state',
            'accounts_journals.name as journal_name',
            'partners_partners.name as partner_name',
            'partners_partners.id as partner_id',
            'accounts_account_moves.company_id as move_company_id'
        )
            ->join('accounts_account_moves', 'accounts_account_move_lines.move_id', '=', 'accounts_account_moves.id')
            ->join('accounts_accounts', 'accounts_account_move_lines.account_id', '=', 'accounts_accounts.id')
            ->leftJoin('accounts_journals', 'accounts_account_moves.journal_id', '=', 'accounts_journals.id')
            ->leftJoin('partners_partners', 'accounts_account_move_lines.partner_id', '=', 'partners_partners.id')
            ->where('accounts_accounts.account_type', $type)
            ->whereIn('accounts_account_moves.company_id', $companyIds)
            ->whereNotNull('accounts_account_move_lines.partner_id');

        self::openAt($query, $asOfDate);

        if ($postedOnly) {
            $query->where('accounts_account_moves.state', MoveState::POSTED);
        }

        if ($journalIds !== []) {
            $query->whereIn('accounts_account_moves.journal_id', $journalIds);
        }

        if ($partnerIds !== []) {
            $query->whereIn('accounts_account_move_lines.partner_id', $partnerIds);
        }

        $partners = [];

        foreach ($query->orderBy('partners_partners.name')->orderBy('accounts_account_moves.invoice_date')->get() as $line) {
            $partnerId = (int) $line->partner_id;
            $partners[$partnerId] ??= [
                'id'           => $partnerId,
                'partner_name' => $line->partner_name,
                'at_date'      => 0.0,
                'period_1'     => 0.0,
                'period_2'     => 0.0,
                'period_3'     => 0.0,
                'period_4'     => 0.0,
                'older'        => 0.0,
                'total'        => 0.0,
            ];

            $daysOverdue = self::referenceDate($line, $basis)->diffInDays($asOfDate, false);
            $amount = $factor * (float) $line->open_residual * $rateMap->rateFor((int) $line->move_company_id);
            $bucket = match (true) {
                $daysOverdue < 0            => 'at_date',
                $daysOverdue <= $period     => 'period_1',
                $daysOverdue <= $period * 2 => 'period_2',
                $daysOverdue <= $period * 3 => 'period_3',
                $daysOverdue <= $period * 4 => 'period_4',
                default                     => 'older',
            };

            $partners[$partnerId][$bucket] += $amount;
            $partners[$partnerId]['total'] += $amount;
        }

        $partners = array_filter($partners, fn (array $partner): bool => abs($partner['total']) > 0.01);

        $hasUnposted = MoveLine::join('accounts_account_moves', 'accounts_account_move_lines.move_id', '=', 'accounts_account_moves.id')
            ->join('accounts_accounts', 'accounts_account_move_lines.account_id', '=', 'accounts_accounts.id')
            ->where('accounts_accounts.account_type', $type)
            ->whereIn('accounts_account_moves.company_id', $companyIds)
            ->where('accounts_account_moves.state', '!=', MoveState::POSTED)
            ->exists();

        return [
            'partners'     => $partners,
            'as_of_date'   => $asOfDate,
            'period'       => $period,
            'has_unposted' => $hasUnposted,
        ];
    }

    /**
     * Keep the lines still open on a date and select what was open then as
     * `open_residual` (user, 2026-12-20). The stored residual is today's: an
     * invoice paid in March was missing from a report as of 28 February. What
     * was matched after the date is added back, and an entry dated after it is
     * left out. The report, its customer lines and the monthly summary all
     * call this; do not read `amount_residual` for a dated report again.
     *
     * The matches are read past the scopes because the lines are already
     * limited to their companies.
     */
    public static function openAt(Builder $query, Carbon $asOfDate): Builder
    {
        $date = $asOfDate->toDateString();

        $matchedLater = fn (string $side): Builder => PartialReconcile::withoutGlobalScopes()
            ->select($side)
            ->selectRaw('SUM(amount) AS amount')
            ->whereRaw('COALESCE(max_date, DATE(created_at)) > ?', [$date])
            ->groupBy($side);

        $open = 'accounts_account_move_lines.amount_residual + COALESCE(later_debits.amount, 0) - COALESCE(later_credits.amount, 0)';

        return $query
            ->leftJoinSub($matchedLater('debit_move_id'), 'later_debits', 'later_debits.debit_move_id', '=', 'accounts_account_move_lines.id')
            ->leftJoinSub($matchedLater('credit_move_id'), 'later_credits', 'later_credits.credit_move_id', '=', 'accounts_account_move_lines.id')
            ->selectRaw("{$open} AS open_residual")
            ->whereRaw("{$open} <> 0")
            ->where(fn (Builder $query) => $query
                ->whereNull('accounts_account_moves.date')
                ->orWhereDate('accounts_account_moves.date', '<=', $date));
    }

    /**
     * The date a line is aged from. Each instalment has its own due date
     * (UF-041, upstream #1722): aged by the invoice's, the last one, an
     * instalment two months late was shown as not due. An entry with no invoice
     * date (a payment, an opening balance) is aged from its own date, never
     * from today.
     */
    public static function referenceDate(MoveLine $line, string $basis): Carbon
    {
        $date = $basis === 'due_date'
            ? self::dueDate($line) ?? $line->invoice_date ?? $line->date
            : $line->invoice_date ?? $line->date;

        return Carbon::parse($date);
    }

    public static function dueDate(MoveLine $line): mixed
    {
        return $line->date_maturity ?? $line->invoice_date_due;
    }
}
