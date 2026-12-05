<?php

namespace Systems365\Invoice\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Systems365\Invoice\Filament\Widgets\Concerns\GuardsInvoiceDashboardWidget;
use Systems365\Invoice\Filament\Widgets\Concerns\HasInvoiceDashboardFilters;
use Systems365\Support\Filament\Concerns\HasChartTheme;

class CustomerRevenueChart extends ChartWidget
{
    // DB-4 layout on the Overview's six-column grid (2026-11-23).
    protected int|string|array $columnSpan = ['default' => 'full', 'md' => 1, 'xl' => 2];

    // No 5-second refresh (Filament default): every open dashboard re-ran all
    // its queries 12 times a minute (Sentry DEKAERP-11). Filters reload it.
    protected ?string $pollingInterval = null;

    use GuardsInvoiceDashboardWidget, HasChartTheme, HasInvoiceDashboardFilters;

    protected const TOP_SLICES = 3;

    protected static ?int $sort = 5;

    protected static bool $isLazy = true;

    // Room for the legend rows below the ring (DB-9).
    protected ?string $maxHeight = '300px';

    /**
     * @var array{labels: list<string>, data: list<float>}|null
     */
    protected ?array $resolvedData = null;

    public function getHeading(): string|Htmlable|null
    {
        return __('invoices::filament/widgets/invoice-dashboard.customer-revenue.heading');
    }

    /**
     * @return array{labels: list<string>, data: list<float>}
     */
    protected function resolveChartData(): array
    {
        if ($this->resolvedData !== null) {
            return $this->resolvedData;
        }

        // Net of credit notes, like the "Total invoiced" tile (DB-2,
        // 2026-11-23): summing invoices alone made the ring's total larger
        // than the tile beside it whenever a credit note was issued.
        $rows = $this->customerInvoicesNet()
            ->leftJoin('partners_partners', 'partners_partners.id', '=', 'accounts_account_moves.partner_id')
            ->groupBy('partners_partners.id', 'partners_partners.name')
            ->addSelect('partners_partners.name as name')
            ->selectRaw('SUM(accounts_account_moves.amount_total_signed) as total_billed')
            ->havingRaw('SUM(accounts_account_moves.amount_total_signed) > 0')
            ->orderByDesc('total_billed')
            ->get();

        $labels = [];
        $data = [];

        foreach ($rows->take(self::TOP_SLICES) as $row) {
            $labels[] = $row->name ?: __('invoices::filament/widgets/invoice-dashboard.unknown');
            $data[] = round((float) $row->total_billed, 2);
        }

        $other = round((float) $rows->skip(self::TOP_SLICES)->sum('total_billed'), 2);

        if ($other > 0) {
            $labels[] = __('invoices::filament/widgets/invoice-dashboard.other');
            $data[] = $other;
        }

        return $this->resolvedData = ['labels' => $labels, 'data' => $data];
    }

    protected function getData(): array
    {
        ['labels' => $labels, 'data' => $data] = $this->resolveChartData();

        return [
            'datasets' => [
                [
                    'label'           => '',
                    'data'            => $data,
                    'backgroundColor' => array_slice($this->chartRamp(), 0, max(count($data), 1)),
                    'borderWidth'     => 0,
                    'hoverOffset'     => 0,
                    // Centre total and "amount · %" legend rows (DB-9).
                    ...$this->ringDetails($data, $this->dashboardCurrency(), __('invoices::filament/widgets/invoice-dashboard.customer-revenue.center-label')),
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'cutout'              => '62%',
            'layout'              => ['padding' => 12],
            'interaction'         => $this->chartInteraction('nearest', true),
            'plugins'             => [
                'entrance'   => ['type' => 'sweep', 'duration' => 900],

                'hoverGrow'  => ['grow' => 20, 'speed' => 0.16],

                // Below the ring: its "amount · %" rows squeezed it (DB-9).
                'legend'     => [
                    'position' => 'bottom',
                    'labels'   => [
                        'color'         => $this->brandColor('gray', 500),
                        'boxWidth'      => 12,
                        'boxHeight'     => 12,
                        'usePointStyle' => true,
                        'pointStyle'    => 'rectRounded',
                        'padding'       => 10,
                    ],
                ],
                'tooltip'    => array_merge($this->chartTooltip(), ['percentage' => true]),
                // Text and label come with the data (ringDetails()).
                'centerText' => [
                    'labelColor' => $this->brandColor('gray', 500),
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
