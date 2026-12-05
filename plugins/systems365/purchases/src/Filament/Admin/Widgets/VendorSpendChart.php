<?php

namespace Systems365\Purchase\Filament\Admin\Widgets;

use Illuminate\Contracts\Support\Htmlable;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource;
use Systems365\Purchase\Filament\Admin\Widgets\Concerns\GuardsPurchaseDashboardWidget;
use Systems365\Purchase\Filament\Admin\Widgets\Concerns\HasPurchaseDashboardFilters;
use Systems365\Support\Filament\DashboardCurrency;
use Systems365\Support\Filament\Widgets\DashboardChartWidget;

class VendorSpendChart extends DashboardChartWidget
{
    // DB-4 layout on the Overview's six-column grid (2026-11-23).
    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 2];

    use GuardsPurchaseDashboardWidget, HasPurchaseDashboardFilters;

    protected const TOP_SLICES = 3;

    protected static ?int $sort = 3;

    // Room for the legend rows below the ring (DB-9).
    protected ?string $maxHeight = '300px';

    protected ?array $resolvedData = null;

    public function getHeading(): string|Htmlable|null
    {
        return __('purchases::filament/admin/widgets/purchase-dashboard.vendor-spend.heading');
    }

    protected function getData(): array
    {
        return $this->resolvedData ??= $this->resolveData();
    }

    protected function resolveData(): array
    {
        // Spend only: a quote or a cancelled order is not money spent (DB-2).
        $query = $this->confirmedPurchaseOrders();

        DashboardCurrency::joinCompany($query, 'purchases_orders');

        $amount = DashboardCurrency::storedCompanyAmountSql('purchases_orders', 'total_cc_amount');

        $rows = $query
            ->leftJoin('partners_partners', 'partners_partners.id', '=', 'purchases_orders.partner_id')
            ->groupBy('partners_partners.id', 'partners_partners.name')
            ->addSelect('partners_partners.name as name')
            ->selectRaw("SUM({$amount}) as total_purchased")
            ->havingRaw("SUM({$amount}) > 0")
            ->orderByDesc('total_purchased')
            ->get();

        $labels = [];
        $data = [];

        foreach ($rows->take(self::TOP_SLICES) as $row) {
            $labels[] = $row->name ?: __('purchases::filament/admin/widgets/purchase-dashboard.unknown');
            $data[] = round((float) $row->total_purchased, 2);
        }

        $other = round((float) $rows->skip(self::TOP_SLICES)->sum('total_purchased'), 2);

        if ($other > 0) {
            $labels[] = __('purchases::filament/admin/widgets/purchase-dashboard.other');
            $data[] = $other;
        }

        $filters = $this->dashboardFilters();
        $rate = ($filters['show_usd'] ?? false) ? DashboardCurrency::latestUsdRate() : 1.0;
        $data = $rate === null ? [] : array_map(fn (float $amount): float => $amount * $rate, $data);

        $ramp = $this->chartRamp();

        return [
            'datasets' => [
                [
                    'label'           => __('purchases::filament/admin/widgets/purchase-dashboard.vendor-spend.total-purchased'),
                    'data'            => $data,
                    'backgroundColor' => array_map(fn (int $index): string => $ramp[$index % count($ramp)], array_keys($data)),
                    'borderWidth'     => 0,
                    // Centre total and "amount · %" legend rows (DB-9).
                    ...$this->ringDetails($data, $this->dashboardCurrency(), __('purchases::filament/admin/widgets/purchase-dashboard.vendor-spend.total-purchased')),
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return $this->ringChartOptions();
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    /**
     * U13: with no data, offer the next step (DashboardChartWidget).
     */
    protected function emptyChartAction(): ?array
    {
        return ['action' => 'rfq', 'resource' => QuotationResource::class];
    }
}
