<?php

namespace Systems365\Accounting\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Models\Expense;
use Systems365\Account\Support\RecordedPayments;
use Systems365\Accounting\Support\AgedBalanceReport;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Sale\Filament\Widgets\Concerns\HasSaleDashboardFilters;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\DashboardAccess;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Support\ReportPdf;

class MonthlySummary
{
    /**
     * Build the report only from the authenticated member's one selected company.
     *
     * @return array<string, mixed>
     */
    public function report(string $month): array
    {
        $user = auth()->user();
        $context = app(CompanyContext::class);
        $companyId = $context->currentId();

        // Gate::before grants platform staff policy bypasses, so this service repeats every access condition.
        if (
            ! $user instanceof User
            || ! $user->is_active
            || ! $companyId
            || ! $user->hasPermissionInCompany('page_accounting_overview', $companyId)
            || ! DashboardAccess::mayViewMoney()
            || $context->allCompaniesActive()
            || $context->activeIds() !== [$companyId]
            || ! $user->allowedCompanies()->whereKey($companyId)->exists()
        ) {
            throw new AuthorizationException(__('accounting::monthly-summary.unavailable'));
        }

        $matchesDate = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $month, $dateParts) === 1;

        if (! $matchesDate || ! checkdate((int) $dateParts[2], (int) $dateParts[3], (int) $dateParts[1])) {
            // Validate the month again in the service because Livewire action state is client-controlled.
            throw ValidationException::withMessages(['month' => __('accounting::monthly-summary.invalid-month')]);
        }

        $monthStart = Carbon::createFromFormat('!Y-m-d', $month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();
        $previousStart = $monthStart->copy()->subMonth()->startOfMonth();
        $previousEnd = $previousStart->copy()->endOfMonth();
        $company = Company::query()->withoutGlobalScopes()->with('currency')->whereKey($companyId)->firstOrFail();
        $currency = $company->currency?->name;
        $rows = [];

        // A disabled module has no section; showing zero would confuse unavailable data with an empty ledger.
        if (PluginEntitlement::enabledForCompany('sales', $companyId)) {
            $sales = new class($companyId)
            {
                use HasSaleDashboardFilters {
                    invoicedSales as protected baseInvoicedSales;
                    invoicedSoldQuery as protected baseInvoicedSoldQuery;
                }

                public function __construct(private int $companyId) {}

                protected function invoicedSales(?Carbon $start = null, ?Carbon $end = null): Builder
                {
                    return $this->baseInvoicedSales($start, $end)
                        ->where('accounts_account_moves.company_id', $this->companyId);
                }

                protected function invoicedSoldQuery(?Carbon $start = null, ?Carbon $end = null): Builder
                {
                    return $this->baseInvoicedSoldQuery($start, $end)
                        ->where('accounts_account_moves.company_id', $this->companyId);
                }

                public function figures(Carbon $start, Carbon $end): array
                {
                    return [
                        'count'   => $this->salesCount($start, $end),
                        'revenue' => $this->invoicedRevenue($start, $end),
                    ];
                }
            };

            $current = $sales->figures($monthStart, $monthEnd);
            $previous = $sales->figures($previousStart, $previousEnd);

            $rows[] = $this->group(__('accounting::monthly-summary.sales'));
            $rows[] = $this->values(__('accounting::monthly-summary.invoiced-sales'), (string) $current['count'], money($current['revenue'], $currency));
            $rows[] = $this->values(__('accounting::monthly-summary.previous-month'), (string) $previous['count'], money($previous['revenue'], $currency));
        }

        if (PluginEntitlement::enabledForCompany('invoices', $companyId)) {
            $received = RecordedPayments::between(PaymentType::RECEIVE, $monthStart, $monthEnd)
                ->where('company_id', $companyId)
                ->toBase()
                ->selectRaw('SUM(ABS(amount_company_currency_signed)) as total')
                ->value('total');

            $rows[] = $this->group(__('accounting::monthly-summary.payments'));
            $rows[] = $this->values(__('accounting::monthly-summary.received'), '', money((float) $received, $currency));

            $expenses = Expense::query()
                ->join('accounts_account_moves', 'accounts_account_moves.id', '=', 'accounts_expenses.move_id')
                ->leftJoin('accounts_accounts', 'accounts_accounts.id', '=', 'accounts_expenses.expense_account_id')
                ->where('accounts_expenses.company_id', $companyId)
                ->whereBetween('accounts_expenses.date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->where('accounts_account_moves.company_id', $companyId)
                ->where('accounts_account_moves.state', MoveState::POSTED)
                ->selectRaw('accounts_expenses.expense_account_id, COALESCE(accounts_accounts.name, ?) as account_name, SUM(accounts_expenses.amount_total_company) as total', [__('accounting::monthly-summary.other')])
                ->groupBy('accounts_expenses.expense_account_id', 'accounts_accounts.name')
                ->orderByDesc('total')
                ->get();

            $rows[] = $this->group(__('accounting::monthly-summary.expenses'));
            // Five account rows keep the page readable; the rest stay visible as one total.
            foreach ($expenses->take(5) as $expense) {
                $rows[] = $this->values((string) $expense->account_name, '', money((float) $expense->total, $currency));
            }

            if ($expenses->count() > 5) {
                $rows[] = $this->values(__('accounting::monthly-summary.other'), '', money((float) $expenses->skip(5)->sum('total'), $currency));
            }
        }

        if (PluginEntitlement::enabledForCompany('accounting', $companyId)) {
            $aging = app(AgedBalanceReport::class);
            $asOfDate = $monthEnd->copy();
            $receivables = $aging->data(AccountType::ASSET_RECEIVABLE, $asOfDate, companyIds: [$companyId]);
            $payables = $aging->data(AccountType::LIABILITY_PAYABLE, $asOfDate, companyIds: [$companyId]);

            foreach ([
                __('accounting::monthly-summary.receivables') => $receivables,
                __('accounting::monthly-summary.payables')    => $payables,
            ] as $label => $report) {
                $total = array_sum(array_column($report['partners'], 'total'));
                $overdue = array_sum(array_map(
                    fn (array $partner): float => (float) $partner['period_1'] + (float) $partner['period_2']
                        + (float) $partner['period_3'] + (float) $partner['period_4'] + (float) $partner['older'],
                    $report['partners'],
                ));

                $rows[] = $this->group($label);
                $rows[] = $this->values(__('accounting::monthly-summary.total-owed'), '', money((float) $total, $currency));
                $rows[] = $this->values(__('accounting::monthly-summary.overdue'), '', money((float) $overdue, $currency));
            }
        }

        return ReportPdf::make(
            __('accounting::monthly-summary.title'),
            [__('accounting::monthly-summary.month', ['month' => $monthStart->translatedFormat('F Y')])],
            [[
                'columns' => [
                    ['label' => __('accounting::monthly-summary.item'), 'end' => false],
                    ['label' => __('accounting::monthly-summary.count'), 'end' => true],
                    ['label' => __('accounting::monthly-summary.amount'), 'end' => true],
                ],
                'rows'  => $rows,
                'empty' => __('accounting::monthly-summary.no-sections'),
                'note'  => PluginEntitlement::enabledForCompany('accounting', $companyId)
                    ? __('accounting::monthly-summary.balance-note')
                    : null,
            ]],
        );
    }

    protected function group(string $label): array
    {
        return ['kind' => 'group', 'label' => $label];
    }

    protected function values(string $label, string $count, string $amount): array
    {
        return ['kind' => 'row', 'cells' => [$label, $count, $amount]];
    }
}
