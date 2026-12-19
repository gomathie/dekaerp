<?php

namespace Systems365\Purchase\Filament\Admin\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource;
use Systems365\Purchase\Filament\Admin\Pages\Purchases;
use Systems365\Purchase\Filament\Admin\Widgets\Concerns\HasPurchaseDashboardFilters;
use Systems365\Purchase\Models\PurchaseOrder;
use Systems365\Support\Filament\Concerns\BuildsDashboardStats;
use Systems365\Support\Filament\DashboardCurrency;
use Systems365\Support\Filament\DashboardTrend;

/**
 * The Purchases card in the Overview's "At a glance" row (user, 2026-11-11).
 * Confirmed spend and open requests for quotation for the chosen period, with
 * the same filters and currency conversion as the Purchases dashboard.
 *
 * Visible exactly when the Purchases section is; not a Shield widget (see
 * the Invoices headline widget for why).
 */
class PurchaseHeadlineWidget extends StatsOverviewWidget
{
    // No 5-second refresh (Filament default): every open dashboard re-ran all
    // its queries 12 times a minute (Sentry DEKAERP-11). Filters reload it.
    protected ?string $pollingInterval = null;

    use BuildsDashboardStats, HasPurchaseDashboardFilters;

    protected static bool $isLazy = false;

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 1];

    public static function canView(): bool
    {
        return Purchases::canAccess();
    }

    /**
     * Confirmed purchase spend between two dates in the company currency,
     * outside a dashboard: the rule behind the Spend figure and the
     * six-month chart, with no page filters. Deka AI's charts read it
     * (ChartMeasures), so they never keep a spend rule of their own.
     */
    public static function spendOver(Carbon $start, Carbon $end): float
    {
        $widget = new static;

        return $widget->companySpend($widget->confirmedPurchaseOrders($start, $end));
    }

    public function getHeading(): ?string
    {
        return __('invoices::filament/pages/overview.headline.purchases');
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
     * Overview "Needs attention" (2026-11-13): purchases waiting for approval.
     *
     * @return list<array{key: string, label: string, count: int, url: ?string, tone: string}>
     */
    public static function attention(): array
    {
        $toApprove = PurchaseOrder::query()->where('state', OrderState::TO_APPROVE)->count();

        return [[
            'key'   => 'purchase_orders_to_approve',
            'label' => trans_choice('invoices::filament/pages/overview.attention.rfqs-to-approve', $toApprove, ['count' => $toApprove]),
            'count' => $toApprove,
            'url'   => QuotationResource::canViewAny() ? QuotationResource::getUrl('index') : null,
            'tone'  => 'warning',
        ]];
    }

    /**
     * @return list<array{label: string, url: string, icon: string}>
     */
    public static function actions(): array
    {
        return QuotationResource::canCreate() ? [[
            'label' => __('invoices::filament/pages/overview.actions.new-rfq'),
            'url'   => QuotationResource::getUrl('create'),
            'icon'  => 'heroicon-m-clipboard-document-list',
        ]] : [];
    }

    /**
     * The date of the latest purchase order before the period, when the
     * period itself has none (U69, 2026-11-23): TRACE365's two July orders
     * left a 30-day Purchases tab at zero with no word of why.
     *
     * @param  array<string, mixed>  $filters
     */
    public function latestBeforePeriod(array $filters): ?Carbon
    {
        $this->pageFilters = $filters;

        if ($this->purchaseOrders()->exists()) {
            return null;
        }

        [$start] = $this->periodRange();

        $query = PurchaseOrder::query();

        $latest = $query->where($query->qualifyColumn('ordered_at'), '<', $start)->max($query->qualifyColumn('ordered_at'));

        return $latest ? Carbon::parse($latest) : null;
    }

    protected function getStats(): array
    {
        $currency = $this->dashboardCurrency();

        $confirmed = $this->confirmedPurchaseOrders();

        // total_cc_amount is already in company currency, and is what
        // PurchaseStatsWidget sums. purchases_orders has no amount_total
        // (that is Sales): using it 500'd the Overview (Sentry DEKAERP-12).
        $spend = $this->companySpend(clone $confirmed);

        $orders = (clone $confirmed)->count();

        // Trend against the period of the same length just before (user,
        // 2026-11-13). The same states as $confirmed, on the earlier dates.
        [$previousStart, $previousEnd] = $this->previousPeriodRange();

        $previousSpend = $this->companySpend($this->confirmedPurchaseOrders($previousStart, $previousEnd));

        $filters = $this->dashboardFilters();
        $displaySpend = DashboardCurrency::displayAmount($spend, $filters);
        $displayPreviousSpend = DashboardCurrency::displayAmount($previousSpend, $filters);
        $missingCurrencies = DashboardCurrency::missingRateCurrencies($confirmed, 'purchases_orders');

        if (($filters['show_usd'] ?? false) && $displaySpend === null) {
            $missingCurrencies[] = 'USD';
        }

        // Spend is a cost: a rise is shown red (D-DB-2).
        [$change, $trendIcon, $trendColor] = $displaySpend === null || $displayPreviousSpend === null
            ? ['—', 'heroicon-m-minus', 'gray']
            : $this->statTrend($displaySpend, $displayPreviousSpend, lowerIsBetter: true, money: true);

        $openRequests = $this->purchaseOrders()
            ->whereIn('state', [OrderState::DRAFT->value, OrderState::SENT->value, OrderState::TO_APPROVE->value])
            ->count();

        // DB-4 (approved mockup, 2026-11-23): Spend, Confirmed orders, Open
        // RFQs, To receive. Confirmed orders comes from PurchaseStatsWidget,
        // which owns it, and only for someone that widget admits.
        $confirmedOrders = $this->borrowedStats(PurchaseStatsWidget::class, [2]);

        // Today's state, whatever the period: goods ordered and not all in.
        $toReceive = PurchaseOrder::query()->awaitingGoods()->count();

        return [
            Stat::make(__('invoices::filament/pages/overview.headline.spend'), $displaySpend === null ? '—' : compact_money($displaySpend, $currency))
                ->url(PurchaseOrderResource::canViewAny() ? PurchaseOrderResource::getUrl('index') : null)
                ->icon('heroicon-o-shopping-cart')
                // Its own key: "orders" says "sales" since sales started
                // counting invoices (DB-8), which read "No sales" here.
                // The trend as a pill with its arrow (DB-9, 2026-11-24).
                ->description($this->trendDescription(
                    trans_choice('invoices::filament/pages/overview.headline.purchase-orders', $orders, ['count' => $orders]),
                    $change,
                    $trendIcon,
                    $trendColor,
                    // Name the compared dates, as the module dashboards do (U70):
                    // "vs previous period" did not say which period.
                    implode(' · ', array_filter([
                        __('support::support.trend.vs', ['range' => $this->baselineLabel()]),
                        DashboardCurrency::estimateLabel($filters),
                        DashboardCurrency::missingRateWarning(array_values(array_unique($missingCurrencies))),
                    ])),
                ))
                ->chart($this->dailySpend(clone $confirmed))
                ->color('primary')
                ->extraAttributes(['class' => 'overview-headline-stat']),

            ...$confirmedOrders,

            Stat::make(__('invoices::filament/pages/overview.headline.open-rfqs'), number_format($openRequests))
                ->url(QuotationResource::canViewAny() ? QuotationResource::getUrl('index') : null)
                ->icon('heroicon-o-clipboard-document-list')
                ->color('info')
                ->extraAttributes(['class' => 'overview-headline-stat']),

            Stat::make(__('invoices::filament/pages/overview.headline.to-receive'), number_format($toReceive))
                ->url(PurchaseOrderResource::canViewAny() ? PurchaseOrderResource::getUrl('index') : null)
                ->icon('heroicon-o-truck')
                ->description(__('invoices::filament/pages/overview.headline.to-receive-hint'))
                ->color($toReceive > 0 ? 'warning' : 'success')
                ->extraAttributes(['class' => 'overview-headline-stat']),
        ];
    }

    /**
     * Confirmed spend per day over the filtered period, for the card's
     * sparkline (user, 2026-11-11). Same rows and column as the total, in one
     * grouped query. Fewer than two days of orders draws no line.
     *
     * @return array<int, float>|null
     */
    /**
     * The Purchases panel on the Overview's All tab (mockup approved
     * 2026-11-13): spend with its daily line and trend, open requests, and
     * where the money went by supplier (top three plus the rest). The mockup
     * said "by category"; supplier is used because every purchase order has
     * one, while a category depends on how products were set up.
     *
     * Null (U133) when the period and the one before have no confirmed
     * spend and nothing is waiting: a company that buys nothing through
     * purchase orders saw "GHS 0.00" and "0", which read as broken.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>|null
     */
    public function panel(array $filters): ?array
    {
        $this->pageFilters = $filters;

        $currency = $this->dashboardCurrency();

        $confirmed = $this->confirmedPurchaseOrders();
        $spend = $this->companySpend(clone $confirmed);

        [$previousStart, $previousEnd] = $this->previousPeriodRange();
        $previousSpend = $this->companySpend($this->confirmedPurchaseOrders($previousStart, $previousEnd));

        $filters = $this->dashboardFilters();
        $displaySpend = DashboardCurrency::displayAmount($spend, $filters);
        $displayPreviousSpend = DashboardCurrency::displayAmount($previousSpend, $filters);

        [$text, $icon] = $displaySpend === null || $displayPreviousSpend === null
            ? ['—', 'heroicon-m-minus']
            : $this->statTrend($displaySpend, $displayPreviousSpend, lowerIsBetter: true, money: true);

        $openRequests = $this->purchaseOrders()
            ->whereIn('state', [OrderState::DRAFT->value, OrderState::SENT->value, OrderState::TO_APPROVE->value])
            ->count();

        if ((float) $spend == 0.0 && (float) $previousSpend == 0.0 && $openRequests === 0) {
            return null;
        }

        $spendOrders = DashboardCurrency::whereRateIsUsable(clone $confirmed, 'purchases_orders');

        $bySupplier = (clone $spendOrders)->toBase()
            ->join('partners_partners', 'partners_partners.id', '=', $confirmed->qualifyColumn('partner_id'))
            ->selectRaw('partners_partners.name as name, SUM('.$confirmed->qualifyColumn('total_cc_amount').') as total')
            ->groupBy('partners_partners.name')
            ->orderByDesc('total')
            ->get();

        $breakdown = [];

        foreach ($bySupplier->take(3) as $row) {
            $breakdown[] = ['label' => (string) $row->name, 'amount' => (float) $row->total];
        }

        $rest = (float) $bySupplier->slice(3)->sum('total');

        if ($rest > 0) {
            $breakdown[] = ['label' => __('invoices::filament/pages/overview.board.other'), 'amount' => $rest];
        }

        foreach ($breakdown as &$item) {
            $item['percent'] = $spend > 0 ? (int) round($item['amount'] / $spend * 100) : 0;
            $item['value'] = DashboardCurrency::displayMoney($item['amount'], $filters);
        }

        unset($item);

        return [
            'label'   => __('invoices::filament/pages/overview.sections.purchases'),
            'url'     => PurchaseOrderResource::canViewAny() ? PurchaseOrderResource::getUrl('index') : null,
            'metrics' => [
                [
                    'label' => __('invoices::filament/pages/overview.headline.spend'),
                    'value' => DashboardCurrency::displayMoney($spend, $filters),
                    'trend' => ['text' => $text, 'direction' => str_contains($icon, 'down') ? 'down' : (str_contains($icon, 'up') ? 'up' : 'flat')],
                    'viz'   => ['type' => 'line', 'values' => $this->dailySpend(clone $confirmed) ?? []],
                ],
                [
                    'label' => __('invoices::filament/pages/overview.headline.open-rfqs'),
                    'value' => number_format($openRequests),
                    'trend' => null,
                    'viz'   => null,
                ],
            ],
            // The group tab's six-month area chart (DB-10 charts row), from
            // the same confirmed-spend rule as the figure above.
            'chart' => fn (): ?array => DashboardTrend::chart(
                __('invoices::filament/pages/overview.board.charts.purchases'),
                fn (Carbon $start, Carbon $end): float => $this->companySpend($this->confirmedPurchaseOrders($start, $end)),
                fn (float $total): string              => __('invoices::filament/pages/overview.board.charts.total', ['amount' => DashboardCurrency::displayMoney($total, $filters)]),
            ),
            'breakdown' => [
                'label' => __('invoices::filament/pages/overview.board.by-supplier'),
                'items' => $breakdown,
            ],
        ];
    }

    protected function dailySpend(Builder $confirmed): ?array
    {
        $confirmed = DashboardCurrency::whereRateIsUsable($confirmed, 'purchases_orders');

        $day = 'DATE('.$confirmed->qualifyColumn('ordered_at').')';

        $series = $confirmed->toBase()
            ->selectRaw($day.' as day, SUM('.$confirmed->qualifyColumn('total_cc_amount').') as total')
            ->groupByRaw($day)
            ->orderByRaw($day)
            ->pluck('total')
            ->map(fn ($total): float => round((float) $total, 2))
            ->all();

        if (($this->dashboardFilters()['show_usd'] ?? false) && ($rate = DashboardCurrency::latestUsdRate()) === null) {
            return null;
        }

        if (($this->dashboardFilters()['show_usd'] ?? false) && $rate !== 1.0) {
            $series = array_map(fn (float $amount): float => $amount * $rate, $series);
        }

        return count($series) > 1 ? $series : null;
    }

    protected function companySpend(Builder $orders): float
    {
        return (float) DashboardCurrency::whereRateIsUsable($orders, 'purchases_orders')->sum('total_cc_amount');
    }
}
