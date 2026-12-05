<?php

namespace Systems365\Sale\Filament\Widgets;

use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;
use Systems365\Sale\Filament\Widgets\Concerns\GuardsSaleDashboardWidget;
use Systems365\Sale\Filament\Widgets\Concerns\HasSaleDashboardFilters;
use Systems365\Support\Filament\DashboardCurrency;
use Systems365\Support\Filament\Widgets\DashboardStatsWidget;

class SaleStatsOverview extends DashboardStatsWidget
{
    use GuardsSaleDashboardWidget, HasSaleDashboardFilters;

    protected static ?int $sort = 1;

    /**
     * Set when these cards sit above the sales orders list (plan #9 R-9),
     * which has no period bar: the heading then names the period instead of
     * "Key Metrics". Locked: only the page that places it sets it.
     */
    #[Locked]
    public ?string $periodHeading = null;

    public function getHeading(): ?string
    {
        return $this->periodHeading ?? __('sales::filament/widgets/sales-dashboard.stats.heading');
    }

    protected function getStats(): array
    {
        [$start, $end] = $this->periodRange();

        [$previousStart, $previousEnd] = $this->previousPeriodRange();

        $currency = DashboardCurrency::displayCurrencyName($this->pageFilters ?? []);

        $quotations = $this->quotations()->count();
        $previousQuotations = $this->quotations($previousStart, $previousEnd)->count();

        // Sales are the invoiced sales behind Revenue (user, 2026-11-25:
        // salesCount() explains), so the average is revenue per invoiced
        // sale. Revenue is invoiced sales (DB-8).
        $orders = $this->salesCount();
        $previousOrders = $this->salesCount($previousStart, $previousEnd);

        $revenue = $this->invoicedRevenue();
        $previousRevenue = $this->invoicedRevenue($previousStart, $previousEnd);
        $missingRevenueCurrencies = DashboardCurrency::missingRateCurrencies($this->invoicedSales(), 'accounts_account_moves', 'invoice_currency_rate');
        $revenueCurrencies = $this->revenueCurrencies();
        $revenueSplit = count($revenueCurrencies) > 1
            ? __('support::filament/dashboard.by-currency', ['amounts' => implode(' · ', $revenueCurrencies)])
            : null;

        $average = $orders > 0 ? $revenue / $orders : 0;
        $previousAverage = $previousOrders > 0 ? $previousRevenue / $previousOrders : 0;

        $dailySales = $this->dailySalesCounts($start, $end);
        $orderCountSeries = [];

        for ($date = $start->copy()->startOfDay(); $date->lte($end); $date->addDay()) {
            $orderCountSeries[] = (float) ($dailySales[$date->toDateString()] ?? 0);
        }

        $revenueSeries = $this->invoicedRevenueSeries($start, $end);

        $averageSeries = array_map(
            fn (float $revenue, float $count): float => $count > 0 ? round($revenue / $count, 2) : 0.0,
            $revenueSeries,
            $orderCountSeries,
        );

        return [
            $this->themedStat(
                __('sales::filament/widgets/sales-dashboard.stats.total-quotations'),
                'heroicon-o-document-text',
                'info',
                number_format($quotations),
                $quotations,
                $previousQuotations,
                $this->trendData($this->quotations(), 'COUNT', '*', $start, $end),
                baseline: $this->baselineLabel(),
            ),
            $this->themedStat(
                __('sales::filament/widgets/sales-dashboard.stats.total-sales-orders'),
                'heroicon-o-shopping-cart',
                'primary',
                number_format($orders),
                $orders,
                $previousOrders,
                $orderCountSeries,
                baseline: $this->baselineLabel(),
            ),
            $this->themedStat(
                __('sales::filament/widgets/sales-dashboard.stats.total-revenue'),
                'heroicon-o-banknotes',
                'success',
                DashboardCurrency::displayMoney($revenue, $this->pageFilters ?? []),
                $revenue,
                $previousRevenue,
                $revenueSeries,
                $revenue === 0.0 && $missingRevenueCurrencies !== [] ? null : money((float) DashboardCurrency::displayAmount($revenue, $this->pageFilters ?? []), $currency),
                previousRecords: (float) $previousOrders,
                money: true,
                baseline: $this->baselineLabel(),
                missingRateCurrencies: $missingRevenueCurrencies,
                detail: $revenueSplit,
            ),
            $this->themedStat(
                __('sales::filament/widgets/sales-dashboard.stats.average-revenue'),
                'heroicon-o-chart-bar',
                'warning',
                DashboardCurrency::displayMoney($average, $this->pageFilters ?? []),
                $average,
                $previousAverage,
                $averageSeries,
                $average === 0.0 && $missingRevenueCurrencies !== [] ? null : money((float) DashboardCurrency::displayAmount($average, $this->pageFilters ?? []), $currency),
                previousRecords: (float) $previousOrders,
                money: true,
                baseline: $this->baselineLabel(),
                missingRateCurrencies: $missingRevenueCurrencies,
                detail: implode(' · ', array_filter([
                    DashboardCurrency::estimateLabel($this->pageFilters ?? []),
                    DashboardCurrency::unavailableEstimateWarning($this->pageFilters ?? []),
                ])),
            ),
        ];
    }

    /**
     * Daily invoiced revenue, grouped by the invoice date itself.
     *
     * Not through Trend: it groups by the alias "date", and invoices have a
     * real `date` column, which PostgreSQL prefers over the alias - the query
     * failed on every load and blanked the Sales dashboard (Sentry DEKAERP-1X).
     *
     * @return array<int, float>
     */
    protected function invoicedRevenueSeries(Carbon $start, Carbon $end): array
    {
        $query = $this->invoicedRevenueDocuments($start, $end);
        $day = 'CAST('.$query->getQuery()->getGrammar()->wrap($query->qualifyColumn('invoice_date')).' AS date)';

        $totals = $query->toBase()
            ->selectRaw("{$day} as day, SUM(".$query->qualifyColumn('amount_total_signed').') as total')
            ->groupByRaw($day)
            ->pluck('total', 'day')
            ->mapWithKeys(fn ($total, $day): array => [Carbon::parse($day)->toDateString() => (float) $total]);

        $series = [];

        for ($date = $start->copy()->startOfDay(); $date->lte($end); $date->addDay()) {
            $series[] = round($totals[$date->toDateString()] ?? 0.0, 2);
        }

        return $series;
    }

    /**
     * @return array<int, float>
     */
    protected function trendData(Builder $query, string $aggregate, string $column, Carbon $start, Carbon $end, string $dateColumn = 'date_order'): array
    {
        return Trend::query($query)
            ->dateColumn($dateColumn)
            ->between(start: $start, end: $end)
            ->perDay()
            ->aggregate($column, $aggregate)
            ->map(fn (TrendValue $value) => round((float) $value->aggregate, 2))
            ->toArray();
    }
}
