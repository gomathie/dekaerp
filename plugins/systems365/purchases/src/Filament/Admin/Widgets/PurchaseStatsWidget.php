<?php

namespace Systems365\Purchase\Filament\Admin\Widgets;

use Filament\Widgets\StatsOverviewWidget\Stat;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;
use Systems365\Purchase\Filament\Admin\Widgets\Concerns\GuardsPurchaseDashboardWidget;
use Systems365\Purchase\Filament\Admin\Widgets\Concerns\HasPurchaseDashboardFilters;
use Systems365\Support\Filament\DashboardCurrency;
use Systems365\Support\Filament\Widgets\DashboardStatsWidget;

class PurchaseStatsWidget extends DashboardStatsWidget
{
    use GuardsPurchaseDashboardWidget, HasPurchaseDashboardFilters;

    protected static ?int $sort = 1;

    /**
     * Set when these cards sit above the purchase order list (plan #9 R-9),
     * which has no period bar: the heading then names the period instead of
     * "Key Metrics". Locked: only the page that places it sets it.
     */
    #[Locked]
    public ?string $periodHeading = null;

    public function getHeading(): ?string
    {
        return $this->periodHeading ?? __('purchases::filament/admin/widgets/purchase-dashboard.stats.heading');
    }

    protected function getStats(): array
    {
        $confirmed = ['purchase', 'done'];

        return [
            $this->buildStat(
                __('purchases::filament/admin/widgets/purchase-dashboard.stats.draft-rfqs'),
                'heroicon-o-document-text',
                'warning',
                ['draft'],
            ),
            $this->buildStat(
                __('purchases::filament/admin/widgets/purchase-dashboard.stats.sent-rfqs'),
                'heroicon-o-paper-airplane',
                'info',
                ['sent'],
            ),
            $this->buildStat(
                __('purchases::filament/admin/widgets/purchase-dashboard.stats.confirmed-orders'),
                'heroicon-o-check-circle',
                'success',
                $confirmed,
            ),
            $this->buildStat(
                __('purchases::filament/admin/widgets/purchase-dashboard.stats.total-purchase-value'),
                'heroicon-o-currency-dollar',
                'primary',
                $confirmed,
                money: true,
            ),
        ];
    }

    /**
     * @param  list<string>  $states
     */
    protected function buildStat(string $label, string $icon, string $color, array $states, bool $money = false): Stat
    {
        [$previousStart, $previousEnd] = $this->previousPeriodRange();

        $current = $money ? $this->sumByState($states) : $this->countByState($states);

        $previous = $money
            ? $this->sumByState($states, $previousStart, $previousEnd)
            : $this->countByState($states, $previousStart, $previousEnd);

        $value = $money ? compact_money($current, $this->dashboardCurrency()) : number_format($current);

        $series = $this->trendSeries($states, $money ? 'sum' : 'count', $money ? 'total_cc_amount' : null);

        // Purchase value is a cost: a rise is shown red (D-DB-2).
        return $this->themedStat($label, $icon, $color, $value, $current, $previous, $series, lowerIsBetter: $money, money: $money, baseline: $this->baselineLabel());
    }

    /**
     * @param  list<string>  $states
     * @return list<float>
     */
    protected function trendSeries(array $states, string $aggregate, ?string $column = null): array
    {
        [$start, $end] = $this->periodRange();

        $query = $this->scopedToStates($states, $start, $end);

        if ($aggregate === 'sum') {
            $query = DashboardCurrency::whereRateIsUsable($query, 'purchases_orders');
        }

        $trend = Trend::query($query)
            ->dateColumn('ordered_at')
            ->between(start: $start, end: $end)
            ->perDay();

        $result = $aggregate === 'sum' ? $trend->sum($column) : $trend->count();

        return $result->map(fn (TrendValue $value): float => round((float) $value->aggregate, 2))->all();
    }

    protected function countByState(array $states, ?Carbon $start = null, ?Carbon $end = null): float
    {
        return (float) collect($states)->sum(fn (string $state): float => (float) ($this->totalsByState($start, $end)[$state]['orders'] ?? 0));
    }

    protected function sumByState(array $states, ?Carbon $start = null, ?Carbon $end = null): float
    {
        return (float) collect($states)->sum(fn (string $state): float => (float) ($this->totalsByState($start, $end)[$state]['amount'] ?? 0));
    }

    /**
     * Order count and amount per state for one period, in one grouped query
     * (Sentry DEKAERP-2F, 2026-12-01): the four cards asked the same count
     * eight times, one per state and period. Same filters as before
     * (purchaseOrders()), so the figures do not change.
     *
     * @var array<string, array<string, array{orders: float, amount: float}>>
     */
    protected array $periodTotals = [];

    /**
     * @return array<string, array{orders: float, amount: float}>
     */
    protected function totalsByState(?Carbon $start, ?Carbon $end): array
    {
        $key = ($start?->toDateTimeString() ?? '-').'|'.($end?->toDateTimeString() ?? '-');

        if (! isset($this->periodTotals[$key])) {
            $query = $this->purchaseOrders($start, $end);
            $state = $query->qualifyColumn('state');

            $base = $query->toBase();

            DashboardCurrency::joinCompany($base, 'purchases_orders');

            $storedAmount = DashboardCurrency::storedCompanyAmountSql('purchases_orders', 'total_cc_amount');

            $this->periodTotals[$key] = $base
                ->selectRaw("{$state} as state, COUNT(*) as orders, COALESCE(SUM({$storedAmount}), 0) as amount")
                ->groupBy($state)
                ->get()
                ->mapWithKeys(fn ($row): array => [
                    ($row->state instanceof \BackedEnum ? $row->state->value : (string) $row->state) => ['orders' => (float) $row->orders, 'amount' => (float) $row->amount],
                ])
                ->all();
        }

        return $this->periodTotals[$key];
    }

    protected function scopedToStates(array $states, ?Carbon $start, ?Carbon $end): Builder
    {
        $query = $this->purchaseOrders($start, $end);

        return $query->whereIn($query->qualifyColumn('state'), $states);
    }
}
