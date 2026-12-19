<?php

namespace Systems365\Accounting\Filament\Clusters\Reporting\Pages;

use Barryvdh\DomPDF\Facade\Pdf;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Livewire\Attributes\Computed;
use Maatwebsite\Excel\Facades\Excel;
use Malzariey\FilamentDaterangepickerFilter\Fields\DateRangePicker;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\MoveLine;
use Systems365\Accounting\Filament\Clusters\Reporting;
use Systems365\Accounting\Filament\Clusters\Reporting\Pages\Concerns\NormalizeDateFilter;
use Systems365\Accounting\Filament\Clusters\Reporting\Pages\Concerns\ShowsCurrencyNotice;
use Systems365\Accounting\Filament\Clusters\Reporting\Pages\Exports\ProfitAndLossExport;
use Systems365\Accounting\Support\CompanyRateMap;
use Systems365\Support\Filament\Concerns\ShowsReportOnDemand;

class ProfitLoss extends Page implements HasForms
{
    use HasPageShield, InteractsWithForms, NormalizeDateFilter, ShowsReportOnDemand;
    use ShowsCurrencyNotice;

    protected string $view = 'accounting::filament.clusters.reporting.pages.profit-loss';

    protected static ?string $cluster = Reporting::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?int $navigationSort = 2;

    public ?array $data = [];

    protected static function getPagePermission(): ?string
    {
        return 'page_accounting_profit_loss';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('accounting::filament/clusters/reporting.pages.profit-loss.navigation.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('accounting::filament/clusters/reporting.pages.profit-loss.navigation.title');
    }

    public function getTitle(): string
    {
        return __('accounting::filament/clusters/reporting.pages.profit-loss.navigation.title');
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    protected function getHeaderActions(): array
    {
        return $this->onDemandActions([
            Action::make('excel')
                ->label(__('accounting::filament/clusters/reporting.pages.profit-loss.actions.export-excel'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->action(function () {
                    $data = $this->profitLossData;
                    $dateFrom = Carbon::parse($data['date_from']);
                    $dateTo = Carbon::parse($data['date_to']);
                    $filename = 'profit-loss-'.$dateFrom->format('Y-m-d').'-to-'.$dateTo->format('Y-m-d').'.xlsx';

                    return Excel::download(new ProfitAndLossExport($data, $dateFrom, $dateTo), $filename);
                }),
            Action::make('pdf')
                ->label(__('accounting::filament/clusters/reporting.pages.profit-loss.actions.export-pdf'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('danger')
                ->action(function () {
                    $data = $this->profitLossData;
                    $dateFrom = Carbon::parse($data['date_from']);
                    $dateTo = Carbon::parse($data['date_to']);
                    $filename = 'profit-loss-'.$dateFrom->format('Y-m-d').'-to-'.$dateTo->format('Y-m-d').'.pdf';

                    $pdf = Pdf::loadView('accounting::filament.clusters.reporting.pages.pdfs.profit-loss', ['data' => $data]);

                    return response()->streamDownload(function () use ($pdf) {
                        echo $pdf->output();
                    }, $filename);
                }),
        ]);
    }

    protected function getFormSchema(): array
    {
        return [
            Section::make()
                ->columns([
                    'default' => 1,
                    'sm'      => 2,
                ])
                ->schema([
                    DateRangePicker::make('date_range')
                        ->label(__('accounting::filament/clusters/reporting.pages.profit-loss.filters.date-range'))
                        ->suffixIcon('heroicon-o-calendar')
                        ->defaultThisMonth()
                        ->ranges([
                            'Today'        => [now()->startOfDay(), now()->endOfDay()],
                            'Yesterday'    => [now()->subDay()->startOfDay(), now()->subDay()->endOfDay()],
                            'This Month'   => [now()->startOfMonth(), now()->endOfMonth()],
                            'Last Month'   => [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()],
                            'This Quarter' => [now()->startOfQuarter(), now()->endOfQuarter()],
                            'Last Quarter' => [now()->subQuarter()->startOfQuarter(), now()->subQuarter()->endOfQuarter()],
                            'This Year'    => [now()->startOfYear(), now()->endOfYear()],
                            'Last Year'    => [now()->subYear()->startOfYear(), now()->subYear()->endOfYear()],
                        ])
                        ->alwaysShowCalendar()
                        ->live()
                        ->afterStateUpdated(fn () => null),
                    Select::make('journals')
                        ->label(__('accounting::filament/clusters/reporting.pages.profit-loss.filters.journals'))
                        ->multiple()
                        ->options(fn () => Journal::pluck('name', 'id'))
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(fn () => null),
                ])
                ->columnSpanFull(),
        ];
    }

    protected function getFormStatePath(): ?string
    {
        return 'data';
    }

    #[Computed]
    public function profitLossData(): array
    {
        $dateRange = $this->parseDateRange();
        $dateFrom = $dateRange ? Carbon::parse($dateRange[0]) : now()->startOfMonth();
        $dateTo = $dateRange ? Carbon::parse($dateRange[1]) : now()->endOfMonth();

        $rateMap = CompanyRateMap::make(date: $dateTo->toDateString());
        $journalIds = $this->data['journals'] ?? [];

        $query = MoveLine::query()
            ->select([
                'accounts_account_move_lines.account_id',
                $rateMap->sum('accounts_account_move_lines.debit', 'total_debit'),
                $rateMap->sum('accounts_account_move_lines.credit', 'total_credit'),
                $rateMap->sum('accounts_account_move_lines.balance', 'balance'),
            ])
            ->join('accounts_account_moves', 'accounts_account_moves.id', '=', 'accounts_account_move_lines.move_id')
            ->whereIn('accounts_account_moves.company_id', $rateMap->companyIds())
            ->where('accounts_account_moves.state', MoveState::POSTED)
            ->whereBetween('accounts_account_moves.date', [$dateFrom, $dateTo])
            ->groupBy('accounts_account_move_lines.account_id');

        if (! empty($journalIds)) {
            $query->whereIn('accounts_account_moves.journal_id', $journalIds);
        }

        $balances = $query->get()->keyBy('account_id');

        $accounts = Account::whereIn('account_type', array_merge(
            array_keys(AccountType::income()),
            array_keys(AccountType::expenses())
        ))->get()->keyBy('id');

        $revenue = $this->buildRevenueSection($accounts, $balances);
        $costOfSales = $this->buildExpenseSection($accounts, $balances, [AccountType::EXPENSE_DIRECT_COST->value]);
        $expenses = $this->buildExpenseSection($accounts, $balances, [
            AccountType::EXPENSE->value,
            AccountType::EXPENSE_DEPRECIATION->value,
        ]);
        $grossProfit = $revenue['total'] - $costOfSales['total'];
        $netIncome = $grossProfit - $expenses['total'];

        $sections = [
            [
                'title'         => __('accounting::filament/clusters/reporting.pages.profit-loss.content.sections.revenue.title'),
                'accounts'      => $revenue['accounts'],
                'total_label'   => __('accounting::filament/clusters/reporting.pages.profit-loss.content.sections.revenue.total-label'),
                'total'         => $revenue['total'],
                'empty_message' => __('accounting::filament/clusters/reporting.pages.profit-loss.content.sections.revenue.empty-message'),
            ],
        ];

        // Cost of goods sold stands apart from the other expenses, with gross
        // profit under it (user, 2026-12-07, HiTrace: Zoho Books shows it so,
        // and listed with rent and fuel the margin on goods could not be read).
        // A company that used no cost-of-sales account keeps the report it had.
        if ($costOfSales['accounts'] !== []) {
            $sections[] = [
                'title'       => __('accounting::filament/clusters/reporting.pages.profit-loss.content.sections.cost-of-sales.title'),
                'accounts'    => $costOfSales['accounts'],
                'total_label' => __('accounting::filament/clusters/reporting.pages.profit-loss.content.sections.cost-of-sales.total-label'),
                'total'       => $costOfSales['total'],
                'is_expense'  => true,
                'subtotal'    => [
                    'label'     => __('accounting::filament/clusters/reporting.pages.profit-loss.content.sections.'.($grossProfit >= 0 ? 'cost-of-sales.gross-profit' : 'cost-of-sales.gross-loss')),
                    'amount'    => abs($grossProfit),
                    'is_profit' => $grossProfit >= 0,
                ],
            ];
        }

        $sections[] = [
            'title'         => __('accounting::filament/clusters/reporting.pages.profit-loss.content.sections.expenses.title'),
            'accounts'      => $expenses['accounts'],
            'total_label'   => __('accounting::filament/clusters/reporting.pages.profit-loss.content.sections.expenses.total-label'),
            'total'         => $expenses['total'],
            'is_expense'    => true,
            'empty_message' => __('accounting::filament/clusters/reporting.pages.profit-loss.content.sections.expenses.empty-message'),
        ];

        return [
            'sections'     => $sections,
            'gross_profit' => $grossProfit,
            'net_income'   => $netIncome,
            'is_profit'    => $netIncome >= 0,
            'date_from'    => $dateFrom,
            'date_to'      => $dateTo,
        ];
    }

    protected function buildRevenueSection($accounts, $balances): array
    {
        $incomeAccounts = $this->getAccountsByTypes($accounts, $balances, [
            AccountType::INCOME->value,
            AccountType::INCOME_OTHER->value,
        ], creditIsPositive: true);

        return [
            'accounts' => $incomeAccounts,
            'total'    => collect($incomeAccounts)->sum('balance'),
        ];
    }

    /**
     * @param  array<int, string>  $types
     */
    protected function buildExpenseSection($accounts, $balances, array $types): array
    {
        $expenseAccounts = $this->getAccountsByTypes($accounts, $balances, $types);

        return [
            'accounts' => $expenseAccounts,
            'total'    => collect($expenseAccounts)->sum('balance'),
        ];
    }

    /**
     * Every amount keeps its sign (UF-041, upstream #1727). An expense account
     * left in credit (a supplier refund, a corrected entry) lowers expenses; with
     * abs() it was added to them, and the profit was wrong by twice the amount.
     *
     * @param  array<int, string>  $types
     */
    protected function getAccountsByTypes($accounts, $balances, array $types, bool $creditIsPositive = false): array
    {
        return $accounts->filter(function ($account) use ($types, $balances) {
            $accountType = $account->account_type instanceof AccountType
                ? $account->account_type->value
                : $account->account_type;

            if (! in_array($accountType, $types)) {
                return false;
            }

            return isset($balances[$account->id]);
        })->map(function ($account) use ($balances, $creditIsPositive) {
            $balance = (float) ($balances[$account->id]->balance ?? 0);

            return [
                'id'      => $account->id,
                'code'    => $account->code,
                'name'    => $account->name,
                'balance' => $creditIsPositive ? 0 - $balance : $balance,
            ];
        })->sortBy('code')->values()->all();
    }
}
