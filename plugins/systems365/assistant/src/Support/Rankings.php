<?php

namespace Systems365\Assistant\Support;

use Closure;
use Illuminate\Support\Carbon;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource;
use Systems365\Purchase\Filament\Admin\Pages\Purchases;
use Systems365\Purchase\Filament\Admin\Widgets\TopVendorsWidget;
use Systems365\Sale\Filament\Clusters\Orders\Resources\CustomerResource;
use Systems365\Sale\Filament\Clusters\Products\Resources\ProductResource;
use Systems365\Sale\Filament\Pages\SalesDashboard;
use Systems365\Sale\Filament\Widgets\TopCustomersTable;
use Systems365\Sale\Filament\Widgets\TopProductsTable;

/**
 * What Deka AI may rank in a top 10 answer (owner, 2026-12-14: "top 10 by
 * customer, product or supplier"). The model chooses a ranking from this list
 * and a period from PERIODS; it never chooses what is read.
 *
 * Each ranking is a dashboard table's own query (rankedOver() on the widget),
 * offered only to someone who may open that dashboard and that table in this
 * company: the page (module, page permission, money switch) and the widget
 * (module, dashboard switch, widget permission). Like ChartMeasures, a new
 * ranking needs both an existing rule and the same visibility as its screen.
 * Never compute a ranking here.
 */
class Rankings
{
    public const PERIODS = ['this_month', 'last_month', 'this_quarter', 'this_year', 'last_year', 'last_12_months'];

    /**
     * @return array<string, array{title: string, name: string, count: string, amount: string, meaning: string, resource: class-string, rows: Closure(Carbon, Carbon): list<array{name: ?string, count: float, amount: float}>}>
     */
    public static function available(): array
    {
        return array_filter(
            static::all(),
            fn (array $ranking): bool => ($ranking['visible'])(),
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected static function all(): array
    {
        $rankings = [];

        if (class_exists(TopCustomersTable::class)) {
            $rankings['customers'] = [
                'title'    => __('assistant::assistant.rankings.customers'),
                'name'     => __('assistant::assistant.tables.customer'),
                'count'    => __('assistant::assistant.rankings.sales'),
                'amount'   => __('assistant::assistant.rankings.sales-value'),
                'meaning'  => 'sales value: confirmed sales orders plus invoices made without an order, tax included',
                'resource' => CustomerResource::class,
                'visible'  => fn (): bool => SalesDashboard::canAccess() && TopCustomersTable::canView(),
                'rows'     => fn (Carbon $start, Carbon $end): array => TopCustomersTable::rankedOver($start, $end)
                    ->map(fn ($row): array => ['name' => $row->name, 'count' => (float) $row->orders_count, 'amount' => (float) $row->revenue])
                    ->all(),
            ];
        }

        if (class_exists(TopProductsTable::class)) {
            $rankings['products'] = [
                'title'    => __('assistant::assistant.rankings.products'),
                'name'     => __('assistant::assistant.rankings.product'),
                'count'    => __('assistant::assistant.rankings.quantity'),
                'amount'   => __('assistant::assistant.rankings.sales-value'),
                'meaning'  => 'sales value of each product: confirmed sales order lines plus lines of invoices made without an order, tax included',
                'resource' => ProductResource::class,
                'visible'  => fn (): bool => SalesDashboard::canAccess() && TopProductsTable::canView(),
                'rows'     => fn (Carbon $start, Carbon $end): array => TopProductsTable::rankedOver($start, $end)
                    ->map(fn ($row): array => ['name' => $row->name, 'count' => (float) $row->quantity, 'amount' => (float) $row->revenue])
                    ->all(),
            ];
        }

        if (class_exists(TopVendorsWidget::class)) {
            $rankings['suppliers'] = [
                'title'    => __('assistant::assistant.rankings.suppliers'),
                'name'     => __('assistant::assistant.tables.supplier'),
                'count'    => __('assistant::assistant.rankings.orders'),
                'amount'   => __('assistant::assistant.rankings.spent'),
                'meaning'  => 'spend: confirmed purchase orders',
                'resource' => VendorResource::class,
                'visible'  => fn (): bool => Purchases::canAccess() && TopVendorsWidget::canView(),
                'rows'     => fn (Carbon $start, Carbon $end): array => TopVendorsWidget::rankedOver($start, $end)
                    ->map(fn ($row): array => ['name' => $row->name, 'count' => (float) $row->orders_count, 'amount' => (float) $row->total_spent])
                    ->all(),
            ];
        }

        return $rankings;
    }

    /**
     * The first and last day of a named period, the last one never after
     * today.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function period(string $period, ?Carbon $today = null): array
    {
        $today = ($today ?? now())->copy();

        return match ($period) {
            'this_month'     => [$today->copy()->startOfMonth(), $today],
            'last_month'     => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
            'this_quarter'   => [$today->copy()->startOfQuarter(), $today],
            'last_year'      => [$today->copy()->subYearNoOverflow()->startOfYear(), $today->copy()->subYearNoOverflow()->endOfYear()],
            'last_12_months' => [$today->copy()->subMonthsNoOverflow(11)->startOfMonth(), $today],
            default          => [$today->copy()->startOfYear(), $today],
        };
    }
}
