<?php

namespace Systems365\Support\Filament\Widgets;

use Filament\Resources\Resource;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Systems365\Support\Filament\Concerns\HasChartTheme;

abstract class DashboardChartWidget extends ChartWidget
{
    // No 5-second refresh (Filament default): every open dashboard re-ran all
    // its queries 12 times a minute (Sentry DEKAERP-11). Filters reload it.
    protected ?string $pollingInterval = null;

    use HasChartTheme;

    protected static bool $isLazy = false;

    protected ?string $maxHeight = '240px';

    public function getDescription(): string|Htmlable|null
    {
        return $this->withEmptyChartAction(parent::getDescription());
    }

    /**
     * The next step a chart with no data offers (U13): a key under
     * support::filament/dashboard.empty-actions, the one list the dashboard
     * tables use (HasDashboardEmptyState), and the resource it creates.
     * Null: the chart shows only "No data for this period".
     *
     * @return array{action: string, resource: class-string<resource>}|null
     */
    protected function emptyChartAction(): ?array
    {
        return null;
    }

    /**
     * U13 (2026-12-01): an empty chart said "No data for this period" and
     * nothing else; the tables already offered the next step (2026-11-22).
     * The chart text is drawn on the canvas, so the link goes in the
     * description under the heading, only for someone the resource lets
     * create. Widgets with their own description pass it through here.
     */
    protected function withEmptyChartAction(string|Htmlable|null $description): string|Htmlable|null
    {
        $next = $this->emptyChartAction();

        if ($next === null || ! $this->chartHasNoData()) {
            return $description;
        }

        // Ask for the route before the URL (Sentry DEKAERP-2R, 2026-12-13): a
        // resource may have no create page (Applicants create from a modal) or
        // register it conditionally, and getUrl('create') then throws, taking
        // the whole Overview tab down with a 500. canCreate() alone is not
        // enough: it answers the permission, not whether the page exists.
        if (! Route::has($next['resource']::getRouteBaseName().'.create') || ! $next['resource']::canCreate()) {
            return $description;
        }

        $link = Blade::render('<x-filament::link :href="$url" size="sm">{{ $label }}</x-filament::link>', [
            'url'   => $next['resource']::getUrl('create'),
            'label' => __('support::filament/dashboard.empty-actions.'.$next['action']),
        ]);

        $text = $description instanceof Htmlable ? $description->toHtml() : e((string) $description);

        return new HtmlString(filled($text) ? $text.' · '.$link : $link);
    }

    protected function chartHasNoData(): bool
    {
        foreach ($this->getCachedData()['datasets'] ?? [] as $dataset) {
            foreach ($dataset['data'] ?? [] as $value) {
                if ((float) (is_array($value) ? ($value['y'] ?? 0) : $value) != 0.0) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * "No data for this period" in place of an empty axis or doughnut
     * (dashboard-charts.js, dashboardChartEmptyState).
     *
     * @return array{text: string, color: string}
     */
    protected function chartEmptyState(): array
    {
        return [
            'text'  => __('support::filament/dashboard.no-chart-data'),
            'color' => $this->brandColor('gray', 500),
        ];
    }

    /**
     * Themed options for a vertical bar chart: staggered rise-in, axis baselines, no grid, themed tooltip.
     *
     * @return array<string, mixed>
     */
    protected function barChartOptions(int $maxTicks = 12, int $stagger = 70): array
    {
        return [
            'maintainAspectRatio' => false,
            'interaction'         => $this->chartInteraction('index'),
            'plugins'             => [
                'entrance' => ['type' => 'rising-bars', 'duration' => 700, 'stagger' => $stagger],

                'legend'     => ['display' => false],
                'tooltip'    => $this->chartTooltip(),
                'emptyState' => $this->chartEmptyState(),
            ],
            'scales'              => $this->cartesianScales($maxTicks),
        ];
    }

    /**
     * Themed options for a line chart: progressive left-to-right draw, axis baselines, themed tooltip.
     *
     * @return array<string, mixed>
     */
    protected function lineChartOptions(int $maxTicks = 12, int $stagger = 22): array
    {
        return [
            'maintainAspectRatio' => false,
            'interaction'         => $this->chartInteraction('index'),
            'plugins'             => [
                'entrance' => ['type' => 'progressive-line', 'duration' => 700, 'stagger' => $stagger],

                'legend'     => ['display' => false],
                'tooltip'    => $this->chartTooltip(),
                'emptyState' => $this->chartEmptyState(),
            ],
            'scales'              => $this->cartesianScales($maxTicks),
        ];
    }

    /**
     * Themed options for a doughnut chart: sweep-in, outer-radius hover grow, themed legend, percentage tooltip, optional center total.
     *
     * @return array<string, mixed>
     */
    protected function doughnutChartOptions(?string $centerText = null, ?string $centerLabel = null): array
    {
        $options = [
            'maintainAspectRatio' => false,
            'cutout'              => '62%',
            // A doughnut has no axes, but the shared chart defaults add x and y,
            // which drew a stray 0-1 scale beside every donut (2026-11-20).
            'scales'              => ['x' => ['display' => false], 'y' => ['display' => false]],
            'layout'              => ['padding' => 26],
            'interaction'         => $this->chartInteraction('nearest', true),
            'plugins'             => [
                'entrance'  => ['type' => 'sweep', 'duration' => 900],

                'hoverGrow' => ['grow' => 20, 'speed' => 0.16],

                'legend'    => [
                    'position' => 'right',
                    'labels'   => [
                        'color'         => $this->brandColor('gray', 500),
                        'boxWidth'      => 12,
                        'boxHeight'     => 12,
                        'usePointStyle' => true,
                        'pointStyle'    => 'rectRounded',
                        'padding'       => 14,
                    ],
                ],

                'tooltip'   => array_merge($this->chartTooltip(), ['percentage' => true]),

                'emptyState' => $this->chartEmptyState(),
            ],
        ];

        if ($centerText !== null) {
            $options['plugins']['centerText'] = [
                'text'       => $centerText,
                'label'      => $centerLabel ?? '',
                'labelColor' => $this->brandColor('gray', 500),
            ];
        }

        return $options;
    }

    /**
     * A money ring whose dataset carries ringDetails() (DB-9): the centre
     * total comes from the data, and the legend sits below the ring because
     * its "amount · %" rows squeezed the ring when beside it.
     *
     * @return array<string, mixed>
     */
    protected function ringChartOptions(): array
    {
        $options = $this->doughnutChartOptions();

        $options['plugins']['legend']['position'] = 'bottom';
        $options['plugins']['legend']['labels']['padding'] = 10;
        $options['plugins']['centerText'] = ['labelColor' => $this->brandColor('gray', 500)];
        $options['layout']['padding'] = 12;

        return $options;
    }
}
