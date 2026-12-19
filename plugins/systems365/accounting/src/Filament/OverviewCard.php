<?php

namespace Systems365\Accounting\Filament;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\BankStatementLine;
use Systems365\Account\Models\Move;
use Systems365\Accounting\Filament\Clusters\Accounting\Pages\BankReconciliation;
use Systems365\Accounting\Filament\Clusters\Accounting\Resources\JournalEntryResource;
use Systems365\Accounting\Filament\Clusters\Reporting\Pages\CashFlow;
use Systems365\Accounting\Filament\Pages\Overview;
use Systems365\Accounting\Support\CompanyRateMap;
use Systems365\Support\Filament\DashboardTrend;
use Systems365\Support\Services\CompanyContext;

/**
 * Accounting on the combined Overview (accounting plan A5): the card on the
 * All tab, the section's headline figures, and the "needs attention" item.
 * One place computes the three figures, so the card, the headline and the
 * greeting never disagree.
 *
 * Visible exactly when the Accounting overview page is (module switch plus
 * its page permission). Each link appears only when its target opens for
 * this user.
 */
class OverviewCard
{
    public static function visible(): bool
    {
        return Overview::canAccess();
    }

    /**
     * @return array{cash: float, cash_accounts: list<array{account: string, currency: string, amount: float, company_amount: float}>, to_reconcile: int, drafts: int}
     */
    public static function figures(): array
    {
        $companyIds = app(CompanyContext::class)->activeIds();
        $rateMap = CompanyRateMap::make();

        $cash = static::cashMovement($rateMap);

        $cashAccounts = static::cashLines($rateMap)
            ->leftJoin('currencies', 'currencies.id', '=', DB::raw('COALESCE(accounts_account_move_lines.currency_id, accounts_accounts.currency_id, accounts_account_move_lines.company_currency_id)'))
            ->groupBy('accounts_accounts.id', 'accounts_accounts.name', 'currencies.name')
            ->selectRaw('accounts_accounts.name as account, currencies.name as currency, COALESCE(SUM(accounts_account_move_lines.amount_currency), 0) as amount, COALESCE(SUM('.$rateMap->weight('accounts_account_move_lines.balance').'), 0) as company_amount')
            ->orderBy('accounts_accounts.name')
            ->get()
            ->map(fn ($row): array => [
                'account'        => (string) $row->account,
                'currency'       => (string) $row->currency,
                'amount'         => round((float) $row->amount, 2),
                'company_amount' => round((float) $row->company_amount, 2),
            ])
            ->all();

        return [
            'cash'          => round($cash, 2),
            'cash_accounts' => $cashAccounts,
            'to_reconcile'  => BankStatementLine::query()
                ->whereIn('company_id', $companyIds)
                ->where('is_reconciled', false)
                ->count(),
            'drafts'       => Move::query()
                ->where('move_type', MoveType::ENTRY)
                ->where('state', MoveState::DRAFT)
                ->count(),
        ];
    }

    /**
     * Posted movement on the companies' bank and cash accounts, in company
     * currency: the balance when no dates are given, one month's net money
     * in and out with them. One query shape for the card and its chart.
     */
    protected static function cashMovement(CompanyRateMap $rateMap, ?Carbon $start = null, ?Carbon $end = null): float
    {
        return (float) static::cashLines($rateMap)
            ->when($start !== null && $end !== null, fn (Builder $query): Builder => $query->whereBetween('accounts_account_moves.date', [$start->toDateString(), $end->toDateString()]))
            ->value(DB::raw('COALESCE(SUM('.$rateMap->weight('accounts_account_move_lines.balance').'), 0)'));
    }

    /**
     * Raw ledger join, so the companies are filtered here explicitly;
     * CompanyScope would also count lines with no company.
     */
    protected static function cashLines(CompanyRateMap $rateMap): Builder
    {
        return DB::table('accounts_account_move_lines')
            ->join('accounts_account_moves', 'accounts_account_moves.id', '=', 'accounts_account_move_lines.move_id')
            ->join('accounts_accounts', 'accounts_accounts.id', '=', 'accounts_account_move_lines.account_id')
            ->where('accounts_account_moves.state', MoveState::POSTED)
            ->where('accounts_accounts.account_type', AccountType::ASSET_CASH)
            ->whereIn('accounts_account_moves.company_id', $rateMap->companyIds());
    }

    /**
     * @return array<string, mixed>
     */
    public static function data(array $filters = []): array
    {
        $lang = 'accounting::filament/overview-card';
        $figures = static::figures();

        // An account in the company's own currency reads "Bank: GHS 1,200.00".
        // The two-amount sentence is kept for a foreign-currency account
        // only: repeated on every line it buried the figures (2026-12-07).
        $companyCurrency = current_company()?->currency?->name;

        $cashAccountDetails = collect($figures['cash_accounts'])
            ->map(fn (array $account): string => $account['currency'] === $companyCurrency
                ? $account['account'].': '.compact_money($account['company_amount'], $companyCurrency)
                : __('accounting::filament/overview-card.cash-account-line', [
                    'account'         => $account['account'],
                    'amount'          => compact_money($account['amount'], $account['currency']),
                    'companyAmount'   => compact_money($account['company_amount'], current_company()?->currency?->name),
                    'companyCurrency' => current_company()?->currency?->name,
                ]))
            ->all();

        return [
            'label' => __($lang.'.label'),
            'url'   => Overview::getUrl(),
            'items' => [
                ['label' => __($lang.'.cash'), 'value' => compact_money($figures['cash'], current_company()?->currency?->name), 'details' => $cashAccountDetails],
                // Its own card on the Accounting tab, opening reconciliation
                // (only for someone who may open it); drafts become its note.
                ['label' => __($lang.'.to-reconcile'), 'value' => number_format($figures['to_reconcile']), 'tone' => $figures['to_reconcile'] > 0 ? 'warning' : null, 'own_figure' => true, 'url' => BankReconciliation::canAccess() ? BankReconciliation::getUrl() : null],
                ['label' => __($lang.'.drafts'), 'value' => number_format($figures['drafts'])],
            ],
            'bar' => null,
            // The Accounting tab's six-month area chart (DB-10 charts row,
            // "Money in and out" in the mockup): each month's net movement
            // on bank and cash, from the same ledger rule as the card.
            'chart' => fn (): ?array => static::moneyInAndOut(),
        ];
    }

    /**
     * @return array{title: string, summary: string, labels: list<string>, values: list<float>}|null
     */
    protected static function moneyInAndOut(): ?array
    {
        $rateMap = CompanyRateMap::make();
        $currency = current_company()?->currency?->name;

        return DashboardTrend::chart(
            __('accounting::filament/overview-card.chart-title'),
            fn (Carbon $start, Carbon $end): float => static::cashMovement($rateMap, $start, $end),
            fn (float $total): string              => __('accounting::filament/overview-card.chart-total', ['amount' => compact_money($total, $currency)]),
        );
    }

    /**
     * @return list<array{key: string, label: string, count: int, url: ?string, tone: string}>
     */
    public static function attention(): array
    {
        $count = static::figures()['to_reconcile'];

        return [[
            'key'   => 'bank_lines_to_reconcile',
            'label' => trans_choice('accounting::filament/overview-card.attention', $count, ['count' => $count]),
            'count' => $count,
            'url'   => BankReconciliation::canAccess() ? BankReconciliation::getUrl() : null,
            'tone'  => 'warning',
        ]];
    }

    /**
     * @return list<array{label: string, url: string, icon: string}>
     */
    public static function actions(): array
    {
        return BankReconciliation::canAccess() ? [[
            'label' => __('accounting::filament/overview-card.reconcile'),
            'url'   => BankReconciliation::getUrl(),
            'icon'  => 'heroicon-m-building-library',
        ]] : [];
    }

    /**
     * "Cash at bank" counts reconciled money only: a payment waits in the
     * outstanding account until its statement line is matched, so the
     * figure read GHS 0 right after a payment (dashboard plan DB-8, plan #9
     * R-4). The figure therefore opens the reconciliation page, where that
     * is fixed, and the cash flow report only for someone who cannot open
     * reconciliation. Each link only when its page opens for this user.
     */
    public static function cashUrl(): ?string
    {
        if (BankReconciliation::canAccess()) {
            return BankReconciliation::getUrl();
        }

        return CashFlow::canAccess() ? CashFlow::getUrl() : null;
    }

    public static function draftsUrl(): ?string
    {
        return JournalEntryResource::canViewAny() ? JournalEntryResource::getUrl('index') : null;
    }
}
