<?php

namespace Systems365\Support\Filament\Concerns;

use Filament\Support\Facades\FilamentColor;

trait HasChartTheme
{
    /**
     * A money ring's centre total and legend rows, for its first dataset
     * (DB-9, 2026-11-24, from TRACE365's reference screens): each legend row
     * reads "Name · GH₵12.4k · 45%". They travel in the data, not the
     * options, because Filament sends only new data when the page filters
     * change: a total set in the options stayed at the first period's
     * figure (dashboard-charts.js reads both from the dataset first).
     *
     * @param  list<float>  $amounts
     * @return array{centerText: array{text: string, label: string}, legendValues: list<string>}
     */
    protected function ringDetails(array $amounts, ?string $currency, string $centerLabel): array
    {
        $total = (float) array_sum($amounts);

        return [
            'centerText'   => ['text' => compact_money($total, $currency), 'label' => $centerLabel],
            'legendValues' => array_map(
                fn (float $amount): string => compact_money($amount, $currency).' · '.($total > 0 ? (int) round($amount / $total * 100) : 0).'%',
                array_map('floatval', $amounts),
            ),
        ];
    }

    protected function brandColor(string $name, int $shade = 500, ?float $alpha = null): string
    {
        $value = FilamentColor::getColor($name)[$shade]
            ?? FilamentColor::getColor('gray')[$shade]
            ?? 'oklch(0.55 0 0)';

        if ($alpha !== null && str_ends_with($value, ')')) {
            return substr($value, 0, -1).' / '.$alpha.')';
        }

        return $value;
    }

    /**
     * @return list<string>
     */
    protected function chartRamp(): array
    {
        $colors = [];

        foreach (['info', 'success', 'warning', 'danger', 'primary', 'gray'] as $name) {
            $value = $this->brandColor($name);

            if (! in_array($value, $colors, true)) {
                $colors[] = $value;
            }
        }

        return $colors;
    }

    /**
     * A themed line dataset with a smooth area fill (brand colours act as fallbacks for the gradient plugin).
     *
     * @param  list<float>  $data
     * @return array<string, mixed>
     */
    protected function gradientLineDataset(array $data, ?string $label = null): array
    {
        return [
            'label'                 => $label ?? '',
            'data'                  => $data,
            'borderColor'           => $this->brandColor('primary'),
            'backgroundColor'       => $this->brandColor('primary', 500, 0.16),
            'fill'                  => true,
            'tension'               => 0.4,
            'borderWidth'           => 2,
            'pointRadius'           => static::sparsePointRadius($data),
            'pointHoverRadius'      => 6,
            'pointBackgroundColor'  => $this->brandColor('primary'),
            'pointHoverBorderColor' => $this->brandColor('gray', 50),
            'pointHoverBorderWidth' => 2,
        ];
    }

    /**
     * U121: with one or two values in the whole series, a line without point
     * markers hid them (a company's single $10 sale in December read as a
     * flat line at 0 under a $10 Revenue figure). Mark those points; a
     * busier series keeps the clean line.
     *
     * @param  array<int, mixed>  $data
     * @return int|list<int>
     */
    protected static function sparsePointRadius(array $data): int|array
    {
        $values = array_values($data);
        $filled = array_filter($values, fn ($value): bool => is_numeric($value) && (float) $value != 0.0);

        if ($filled === [] || count($filled) > 2) {
            return 0;
        }

        return array_map(fn ($value): int => is_numeric($value) && (float) $value != 0.0 ? 4 : 0, $values);
    }

    /**
     * Vertical traffic-light gradient for a revenue line: high values read success, low values read danger.
     *
     * @return array<string, mixed>
     */
    protected function revenueLineGradient(): array
    {
        return [
            'borderDirection' => 'vertical',
            'border'          => [
                ['stop' => 0, 'color' => $this->brandColor('success')],
                ['stop' => 0.5, 'color' => $this->brandColor('warning')],
                ['stop' => 1, 'color' => $this->brandColor('danger')],
            ],
            'fill'            => [
                ['stop' => 0, 'color' => $this->brandColor('success', 500, 0.22)],
                ['stop' => 1, 'color' => $this->brandColor('success', 500, 0.0)],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function chartTooltip(): array
    {
        return [
            'backgroundColor' => $this->brandColor('gray', 900, 0.92),
            'titleColor'      => $this->brandColor('gray', 50),
            'bodyColor'       => $this->brandColor('gray', 200),
            'borderColor'     => $this->brandColor('gray', 700, 0.4),
            'borderWidth'     => 1,
            'padding'         => 12,
            'cornerRadius'    => 8,
            'boxPadding'      => 6,
            'displayColors'   => false,
            'usePointStyle'   => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function chartInteraction(string $mode = 'index', bool $intersect = false): array
    {
        return [
            'mode'      => $mode,
            'intersect' => $intersect,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function cartesianScales(int $maxTicks = 12, bool $yGrid = false): array
    {
        $ink = $this->brandColor('gray', 500);

        $axis = $this->brandColor('gray', 500, 0.35);

        $grid = $this->brandColor('gray', 500, 0.2);

        // Modernised 2026-11-11 (user): flat month labels instead of slanted
        // ones, a few faint dashed value lines instead of a solid y axis, and
        // at most five value ticks, so an empty chart no longer shows a
        // ladder of 0.1 steps.
        return [
            'x' => [
                'border' => ['display' => true, 'color' => $axis],
                'grid'   => ['display' => false],
                'ticks'  => ['color' => $ink, 'maxTicksLimit' => $maxTicks, 'maxRotation' => 0, 'autoSkip' => true, 'padding' => 6],
            ],
            'y' => [
                'beginAtZero' => true,
                'border'      => ['display' => false, 'dash' => [4, 4]],
                'grid'        => ['color' => $yGrid ? $grid : $this->brandColor('gray', 500, 0.12), 'drawTicks' => false],
                'ticks'       => ['color' => $ink, 'maxTicksLimit' => 5, 'padding' => 8],
            ],
        ];
    }
}
