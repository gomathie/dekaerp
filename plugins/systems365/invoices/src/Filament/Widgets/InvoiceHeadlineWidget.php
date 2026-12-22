<?php

namespace Systems365\Invoice\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Support\RecordedExpenses;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ExpenseResource;
use Systems365\Invoice\Filament\Overview\InvoiceAttention;
use Systems365\Invoice\Filament\Pages\Invoices;
use Systems365\Invoice\Filament\Widgets\Concerns\HasInvoiceDashboardFilters;
use Systems365\Invoice\Models\Invoice;
use Systems365\Support\Filament\DashboardCurrency;

/**
 * The Invoices card in the Overview's "At a glance" row (user, 2026-11-11:
 * relevant figures from every part first, without scrolling). What is owed
 * to the company and what it owes, in company currency, with overdue counts.
 *
 * Visible exactly when the Invoices section is (its dashboard's canAccess()).
 * Not a Shield widget: a new widget permission would reach only the Admin
 * role through erp:sync-permissions, so tenant roles would never see it.
 */
class InvoiceHeadlineWidget extends StatsOverviewWidget
{
    // No 5-second refresh (Filament default): every open dashboard re-ran all
    // its queries 12 times a minute (Sentry DEKAERP-11). Filters reload it.
    protected ?string $pollingInterval = null;

    use HasInvoiceDashboardFilters;

    protected static bool $isLazy = false;

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 1];

    public static function canView(): bool
    {
        return Invoices::canAccess();
    }

    /**
     * What customers owe the company now, in company currency, outside a
     * dashboard: the card's own sum over every open customer invoice.
     */
    public static function owedByCustomers(): float
    {
        return (new static)->owed(InvoiceAttention::open(MoveType::OUT_INVOICE));
    }

    public function getHeading(): ?string
    {
        return __('invoices::filament/pages/overview.headline.invoices');
    }

    protected function getColumns(): int
    {
        return 2;
    }

    /**
     * This section's figures for the Overview's combined "At a glance"
     * row, computed with the page filters handed in.
     *
     * @param  array<string, mixed>  $filters
     * @return array<int, Stat>
     */
    public function headlineStats(array $filters): array
    {
        $this->pageFilters = $filters;

        return $this->getStats();
    }

    /**
     * The date of the latest invoice or bill before the period, when the
     * period itself has none (U69, 2026-11-23): an empty tab said nothing,
     * and TRACE365's figures looked lost when they were only older.
     *
     * @param  array<string, mixed>  $filters
     */
    public function latestBeforePeriod(array $filters): ?Carbon
    {
        $this->pageFilters = $filters;

        if ($this->customerInvoices()->exists() || $this->vendorBills()->exists()) {
            return null;
        }

        [$start] = $this->periodRange();

        $query = Invoice::query();

        $latest = $query
            ->whereIn($query->qualifyColumn('move_type'), [MoveType::OUT_INVOICE, MoveType::IN_INVOICE])
            ->where($query->qualifyColumn('state'), MoveState::POSTED)
            ->whereDate($query->qualifyColumn('invoice_date'), '<', $start)
            ->max($query->qualifyColumn('invoice_date'));

        return $latest ? Carbon::parse($latest) : null;
    }

    protected function getStats(): array
    {
        $receivable = $this->open($this->customerInvoices());
        $payable = $this->open($this->vendorBills());

        // DB-4 (approved mockup, 2026-11-23): Invoiced, To collect, Billed,
        // To pay. Invoiced and Billed are read from their own widgets, net of
        // credit notes, and only for someone those widgets admit.
        [$invoiced] = $this->borrowedStats(InvoiceStatsWidget::class, [0]) + [null];
        [$billed] = $this->borrowedStats(BillStatsWidget::class, [0]) + [null];

        return array_values(array_filter([
            $invoiced,
            Stat::make(__('invoices::filament/pages/overview.headline.to-collect'), DashboardCurrency::displayMoney($this->owed($receivable), $this->pageFilters ?? []))
                ->url(InvoiceResource::canViewAny() ? InvoiceResource::getUrl('index') : null)
                ->icon('heroicon-o-arrow-down-tray')
                ->description($this->withCurrencySplit(trans_choice('invoices::filament/pages/overview.headline.overdue', $overdue = $this->overdue($receivable), ['count' => $overdue]), $receivable))
                ->color($overdue > 0 ? 'warning' : 'success')
                ->extraAttributes(['class' => 'overview-headline-stat']),

            $billed,

            Stat::make(__('invoices::filament/pages/overview.headline.to-pay'), DashboardCurrency::displayMoney($this->owed($payable), $this->pageFilters ?? []))
                ->url(BillResource::canViewAny() ? BillResource::getUrl('index') : null)
                ->icon('heroicon-o-arrow-up-tray')
                ->description($this->withCurrencySplit(trans_choice('invoices::filament/pages/overview.headline.overdue', $overdueBills = $this->overdue($payable), ['count' => $overdueBills]), $payable))
                ->color($overdueBills > 0 ? 'danger' : 'success')
                ->extraAttributes(['class' => 'overview-headline-stat']),
        ]));
    }

    /**
     * The Invoices panel on the Overview's All tab (mockup approved
     * 2026-11-13): the period's invoices split into paid, still open and
     * overdue (company currency), and the open invoices to act on in three
     * lists. The lists are today's state, not the date filter: an invoice
     * overdue since last quarter still needs chasing.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function panel(array $filters): array
    {
        $this->pageFilters = $filters;

        $lang = 'invoices::filament/pages/overview.board';
        $currency = current_company()?->currency?->name;
        $today = now()->toDateString();

        $period = $this->customerInvoices();

        $moneyPeriod = DashboardCurrency::whereRateIsUsable(clone $period, 'accounts_account_moves', 'invoice_currency_rate');
        $paid = abs((float) (clone $moneyPeriod)->where($period->qualifyColumn('payment_state'), 'paid')->sum($period->qualifyColumn('amount_total_signed')));
        $openPeriod = $this->open(clone $period);
        $openMoneyPeriod = DashboardCurrency::whereRateIsUsable(clone $openPeriod, 'accounts_account_moves', 'invoice_currency_rate');
        $overdue = abs((float) (clone $openMoneyPeriod)->whereDate($period->qualifyColumn('invoice_date_due'), '<', $today)->sum($period->qualifyColumn('amount_residual_signed')));
        $notDue = abs((float) (clone $openMoneyPeriod)->where(fn (Builder $q) => $q
            ->whereNull($period->qualifyColumn('invoice_date_due'))
            ->orWhereDate($period->qualifyColumn('invoice_date_due'), '>=', $today))
            ->sum($period->qualifyColumn('amount_residual_signed')));

        $total = $paid + $notDue + $overdue;
        $share = fn (float $amount): int => $total > 0 ? (int) round($amount / $total * 100) : 0;
        $detail = implode(' · ', array_filter([
            DashboardCurrency::estimateLabel($filters),
            DashboardCurrency::missingRateWarning(DashboardCurrency::missingRateCurrencies($period, 'accounts_account_moves', 'invoice_currency_rate')),
            DashboardCurrency::unavailableEstimateWarning($filters),
        ]));

        $openNow = fn (): Builder => $this->open(
            Invoice::query()
                ->where('move_type', MoveType::OUT_INVOICE)
                ->where('state', MoveState::POSTED)
        );

        $lists = [
            'overdue' => $openNow()->whereDate('invoice_date_due', '<', $today)->orderBy('invoice_date_due'),
            'soon'    => $openNow()->whereDate('invoice_date_due', '>=', $today)->whereDate('invoice_date_due', '<=', now()->addDays(7)->toDateString())->orderBy('invoice_date_due'),
            'open'    => $openNow()->orderBy('invoice_date_due'),
        ];

        $rows = [];
        $counts = [];

        foreach ($lists as $key => $query) {
            $counts[$key] = (clone $query)->count();
            $rows[$key] = $query->with(['partner:id,name', 'currency:id,name'])->limit(5)->get()
                ->map(fn ($invoice): array => [
                    'name'   => $invoice->partner?->name ?? $invoice->name,
                    'detail' => $this->dueLabel($invoice->invoice_date_due),
                    'late'   => $invoice->invoice_date_due !== null && $invoice->invoice_date_due->lt(now()->startOfDay()),
                    // A debt in another currency shows what is owed in that
                    // currency, with its code (DB-7 rule 3, 2026-11-22): the
                    // clerk chasing it needs "USD 100.00", not its cedi value.
                    'amount' => $invoice->currency_id !== null && $invoice->currency?->name !== $currency
                        ? money(abs((float) $invoice->amount_residual), $invoice->currency?->name)
                        : number_format(abs((float) $invoice->amount_residual_signed), 2),
                    'url'    => InvoiceResource::canView($invoice) ? InvoiceResource::getUrl('view', ['record' => $invoice]) : null,
                ])->all();
        }

        return [
            'label'    => __('invoices::filament/pages/overview.sections.invoices'),
            'url'      => InvoiceResource::canViewAny() ? InvoiceResource::getUrl('index') : null,
            'detail'   => $detail,
            'headline' => [
                'label'  => __('invoices::filament/pages/overview.headline.to-collect'),
                'value'  => DashboardCurrency::displayMoney($notDue + $overdue, $filters),
                'detail' => $detail,
                'url'    => InvoiceResource::canViewAny() ? InvoiceResource::getUrl('index') : null,
            ],
            'split'  => [
                ['label' => __($lang.'.paid'), 'value' => DashboardCurrency::displayMoney($paid, $filters), 'percent' => $share($paid), 'tone' => 'success'],
                ['label' => __($lang.'.open'), 'value' => DashboardCurrency::displayMoney($notDue, $filters), 'percent' => $share($notDue), 'tone' => 'warning'],
                ['label' => __($lang.'.overdue'), 'value' => DashboardCurrency::displayMoney($overdue, $filters), 'percent' => $share($overdue), 'tone' => 'danger'],
            ],
            'list' => [
                'currency' => $currency,
                'tabs'     => [
                    'overdue' => ['label' => __($lang.'.tab-overdue'), 'count' => $counts['overdue']],
                    'soon'    => ['label' => __($lang.'.tab-soon'), 'count' => $counts['soon']],
                    'open'    => ['label' => __($lang.'.tab-open'), 'count' => $counts['open']],
                ],
                'rows' => $rows,
            ],
        ];
    }

    /**
     * The Expenses panel on the Overview's All tab (HiTrace, 2026-12-07, as
     * Zoho Books' "Top expenses"): what was paid out in expenses this period,
     * against the previous one, and the three accounts that took most of it.
     * Null when the viewer may not open Expenses, or when neither period has
     * any, so a company that records none has no empty panel.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>|null
     */
    public function expensesPanel(array $filters): ?array
    {
        if (! ExpenseResource::canViewAny()) {
            return null;
        }

        $this->pageFilters = $filters;

        [$start, $end] = $this->periodRange();
        [$previousStart, $previousEnd] = $this->previousPeriodRange();

        $byAccount = RecordedExpenses::between($start, $end)
            ->toBase()
            ->leftJoin('accounts_accounts', 'accounts_accounts.id', '=', 'accounts_expenses.expense_account_id')
            ->selectRaw('accounts_accounts.name as name, SUM(accounts_expenses.amount_total_company) as total')
            ->groupBy('accounts_accounts.name')
            ->orderByDesc('total')
            ->get();

        $total = (float) $byAccount->sum('total');
        $previous = (float) RecordedExpenses::between($previousStart, $previousEnd)->toBase()->sum('accounts_expenses.amount_total_company');

        if ($total <= 0 && $previous <= 0) {
            return null;
        }

        [$text, $icon] = $this->statTrend($total, $previous, lowerIsBetter: true, money: true);

        $breakdown = [];

        foreach ($byAccount->take(3) as $row) {
            $breakdown[] = ['label' => (string) ($row->name ?? __('invoices::filament/pages/overview.board.other')), 'amount' => (float) $row->total];
        }

        $rest = (float) $byAccount->slice(3)->sum('total');

        if ($rest > 0) {
            $breakdown[] = ['label' => __('invoices::filament/pages/overview.board.other'), 'amount' => $rest];
        }

        foreach ($breakdown as &$item) {
            $item['percent'] = $total > 0 ? (int) round($item['amount'] / $total * 100) : 0;
            $item['value'] = DashboardCurrency::displayMoney($item['amount'], $filters);
        }

        unset($item);

        return [
            'label'   => __('invoices::filament/pages/overview.board.expenses'),
            'url'     => ExpenseResource::getUrl('index'),
            'metrics' => [[
                'label' => __('invoices::filament/pages/overview.board.expenses-paid'),
                'value' => DashboardCurrency::displayMoney($total, $filters),
                'trend' => ['text' => $text, 'direction' => str_contains($icon, 'down') ? 'down' : (str_contains($icon, 'up') ? 'up' : 'flat')],
                'viz'   => null,
            ]],
            'breakdown' => [
                'label' => __('invoices::filament/pages/overview.board.top-expenses'),
                'items' => $breakdown,
            ],
        ];
    }

    protected function dueLabel(mixed $due): string
    {
        $lang = 'invoices::filament/pages/overview.board';

        if ($due === null) {
            return __($lang.'.no-due-date');
        }

        $days = (int) now()->startOfDay()->diffInDays($due->copy()->startOfDay(), false);

        return match (true) {
            $days < 0   => trans_choice($lang.'.days-late', -$days, ['count' => -$days]),
            $days === 0 => __($lang.'.due-today'),
            default     => __($lang.'.due-on', ['date' => $due->translatedFormat('j M')]),
        };
    }

    /** Posted documents not yet fully paid. */
    protected function open(Builder $query): Builder
    {
        return $query->whereIn($query->qualifyColumn('payment_state'), ['not_paid', 'partial']);
    }

    /** Remaining amount in company currency (bills are signed negative). */
    protected function owed(Builder $query): float
    {
        $moneyQuery = DashboardCurrency::whereRateIsUsable(clone $query, 'accounts_account_moves', 'invoice_currency_rate');

        return abs((float) $moneyQuery->sum($query->qualifyColumn('amount_residual_signed')));
    }

    /**
     * The open amount split by the documents' own currencies, appended when
     * there is more than one (dashboard plan DB-7, D-DB-5, 2026-11-22):
     * "2 overdue · USD 9,800 · GHS 61,000". The headline total stays in
     * company currency; this says what is actually owed in each money.
     */
    protected function withCurrencySplit(string $description, Builder $open): string
    {
        $moneyOpen = DashboardCurrency::whereRateIsUsable(clone $open, 'accounts_account_moves', 'invoice_currency_rate');
        $split = (clone $moneyOpen)
            ->toBase()
            ->join('currencies', 'currencies.id', '=', $open->qualifyColumn('currency_id'))
            ->groupBy('currencies.name')
            ->selectRaw('currencies.name as code, SUM(ABS('.$open->qualifyColumn('amount_residual').')) as owed')
            ->orderByDesc('owed')
            ->pluck('owed', 'code');

        return implode(' · ', array_filter([
            $description,
            $split->count() > 1 ? __('support::filament/dashboard.by-currency', ['amounts' => $split->map(fn ($owed, string $code): string => compact_money((float) $owed, $code))->implode(' · ')]) : null,
            DashboardCurrency::estimateLabel($this->pageFilters ?? []),
            DashboardCurrency::missingRateWarning(DashboardCurrency::missingRateCurrencies($open, 'accounts_account_moves', 'invoice_currency_rate')),
            DashboardCurrency::unavailableEstimateWarning($this->pageFilters ?? []),
        ]));
    }

    protected function overdue(Builder $query): int
    {
        return (clone $query)->whereDate($query->qualifyColumn('invoice_date_due'), '<', now()->toDateString())->count();
    }
}
