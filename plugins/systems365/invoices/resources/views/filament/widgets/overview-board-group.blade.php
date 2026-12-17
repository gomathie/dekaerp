{{--
    A group tab of the Overview (DB-10 refinement, 2026-12-13), drawn after
    the approved mockup: Needs attention as chips, one card per headline
    figure with its module's dot and a small visual, then money in and out
    beside Invoices & bills. Production first shipped the All board followed
    by every module widget, which was not the approved page.
    Variables come from OverviewBoard::getViewData() and overview-board.
    Every value is escaped text; the module colours are a fixed list.
--}}
<style>
    .ovg { display: grid; gap: 1rem; }
    .ovg-chips { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; }
    .ovg-chips__h { margin-right: 0.25rem; font-size: 0.6875rem; font-weight: 650; letter-spacing: 0.08em; text-transform: uppercase; color: var(--ovb-muted); }
    .ovg-chip { display: inline-flex; align-items: center; gap: 0.5rem; min-height: 2.25rem; padding: 0 0.875rem; border-radius: 9999px; border: 1px solid color-mix(in oklab, var(--ovg-tone) 32%, transparent); background: color-mix(in oklab, var(--ovg-tone) 9%, var(--ovb-surface)); color: inherit; font-size: 0.8125rem; font-weight: 550; text-decoration: none; }
    .ovg-chip b { font-weight: 750; font-variant-numeric: tabular-nums; color: var(--ovg-tone-strong); }
    @media (hover: hover) { a.ovg-chip:hover { border-color: var(--ovg-tone); } }
    a.ovg-chip:focus-visible { outline: 2px solid var(--primary-500); outline-offset: 2px; }
    .ovg-kpis { display: grid; gap: 0.875rem; grid-template-columns: repeat(auto-fill, minmax(14.5rem, 1fr)); }
    .ovg-kpi { display: flex; flex-direction: column; gap: 0.875rem; min-width: 0; padding: 1.125rem 1.25rem; border: 1px solid var(--ovb-line); border-radius: 1rem; background: var(--ovb-surface); }
    .ovg-kpi__head { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; }
    .ovg-kpi__label { min-width: 0; font-size: 0.8125rem; font-weight: 550; color: var(--ovb-muted); }
    .ovg-mod { display: inline-flex; align-items: center; gap: 0.3125rem; font-size: 0.6875rem; color: var(--ovb-muted); text-decoration: none; white-space: nowrap; }
    .ovg-mod i { width: 0.375rem; height: 0.375rem; border-radius: 9999px; background: var(--ovg-dot); }
    a.ovg-mod:hover, a.ovg-mod:focus-visible { color: var(--primary-600); }
    .ovg-kpi__body { display: flex; align-items: flex-end; justify-content: space-between; gap: 0.75rem; }
    .ovg-kpi__main { display: flex; flex: 1; flex-direction: column; gap: 0.5rem; min-width: 0; }
    /* Amounts wrap, never cut (production check, 2026-12-07). */
    .ovg-kpi__value { font-size: 1.625rem; line-height: 1.2; font-weight: 750; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    .ovg-kpi__value[data-tone="danger"] { color: var(--danger-600); } .ovg-kpi__value[data-tone="warning"] { color: var(--warning-600); } .ovg-kpi__value[data-tone="success"] { color: var(--success-600); }
    .dark .ovg-kpi__value[data-tone="danger"] { color: var(--danger-400); } .dark .ovg-kpi__value[data-tone="warning"] { color: var(--warning-400); } .dark .ovg-kpi__value[data-tone="success"] { color: var(--success-400); }
    .ovg-kpi__note { font-size: 0.75rem; line-height: 1.4; color: var(--ovb-muted); }
    .ovg-kpi .ovb-trend { align-self: flex-start; margin-left: 0; vertical-align: 0; }
    .ovg-kpi .ovb-gauge { margin-top: 0.375rem; }
    .ovg-spark { flex-shrink: 0; width: 5.25rem; height: 2.25rem; }
    .ovg-spark svg { display: block; width: 100%; height: 100%; overflow: visible; }
    .ovg-progress { height: 0.375rem; border-radius: 9999px; overflow: hidden; background: var(--ovb-soft); }
    .ovg-progress span { display: block; height: 100%; border-radius: 9999px; background: var(--ovg-bar); }
    .ovg-charts { display: grid; gap: 0.875rem; grid-template-columns: repeat(auto-fit, minmax(22rem, 1fr)); }
    @media (max-width: 640px) { .ovg-charts { grid-template-columns: minmax(0, 1fr); } }
    .ovg-chart { display: flex; flex-direction: column; gap: 0.875rem; min-width: 0; padding: 1.25rem 1.375rem; border: 1px solid var(--ovb-line); border-radius: 1rem; background: var(--ovb-surface); }
    .ovg-chart__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; }
    .ovg-chart__title { display: block; font-size: 0.9375rem; font-weight: 700; letter-spacing: -0.01em; }
    .ovg-chart__sub { display: block; margin-top: 0.125rem; font-size: 0.8125rem; color: var(--ovb-muted); font-variant-numeric: tabular-nums; }
    .ovg-chart svg { display: block; width: 100%; height: 9rem; }
    .ovg-chart__grid { stroke: var(--ovb-line); stroke-width: 1; }

    .ovg-chart__hit { fill: transparent; }
    @media (hover: hover) { .ovg-chart__hit:hover { fill: color-mix(in oklab, var(--ovg-dot) 8%, transparent); } }
    /* Each month's value under its name: the chart's value scale (2026-12-14). */
    .ovg-chart__axis { display: grid; grid-template-columns: repeat(var(--ovg-months), minmax(0, 1fr)); gap: 0.25rem; font-size: 0.6875rem; color: var(--ovb-muted); text-align: center; }
    .ovg-chart__axis span { display: flex; flex-direction: column; gap: 0.0625rem; min-width: 0; }
    .ovg-chart__axis b { font-weight: 650; color: inherit; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    .ovg-chart__axis span:last-child b { color: var(--ovg-dot); }
    .ovg-row { display: grid; gap: 0.875rem; grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); align-items: start; }
    .ovg-row--single { grid-template-columns: minmax(0, 1fr); }
    .ovg-row > * { grid-column: auto / span 1 !important; min-width: 0; }
    .ovg-row--single > * { grid-column: 1 / -1 !important; }
    @media (max-width: 1080px) { .ovg-row { grid-template-columns: minmax(0, 1fr); } .ovg-row > * { grid-column: 1 / -1 !important; } }
    /* Phones (mobile plan P8, 2026-12-17): two figure cards per row, so the
       charts are not four screens down. Below 360px they stay one per row:
       a money amount in a 130px card would break into pieces. The sparkline
       goes under the amount; amounts still wrap, never cut. */
    @media (min-width: 360px) and (max-width: 639px) {
        .ovg-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.625rem; }
        .ovg-kpi { gap: 0.625rem; padding: 0.875rem; }
        .ovg-kpi__head { flex-wrap: wrap; row-gap: 0.25rem; }
        .ovg-kpi__body { flex-direction: column; align-items: stretch; gap: 0.5rem; }
        .ovg-kpi__value { font-size: 1.25rem; }
        .ovg-spark { width: 100%; height: 1.75rem; }
    }
</style>

@php
    $invoices = $panels['invoices'] ?? null;
    // Six months as an area: one column per month across 400 units, each
    // point at its column's centre so the month names and values below line
    // up with it; values between 10 and 140 of 150, and the fill closed on
    // the zero line, so a month below zero (net money out) reads below it
    // rather than as a small month. Each column is also the month's hover band.
    $areaChart = function (array $values): array {
        $count = max(1, count($values));
        $low = min(0.0, min($values));
        $high = max(0.0, max($values));
        $span = ($high - $low) ?: 1.0;
        $y = fn (float $value): float => round(140 - (($value - $low) / $span) * 130, 1);
        $width = 400 / $count;
        $points = [];
        $columns = [];

        foreach (array_values($values) as $index => $value) {
            $points[] = round(($index + 0.5) * $width, 1).','.$y((float) $value);
            $columns[] = ['x' => round($index * $width, 1), 'width' => round($width, 1)];
        }

        $zero = $y(0.0);
        $first = round(0.5 * $width, 1);
        $last = round(($count - 0.5) * $width, 1);

        return [
            'line'    => implode(' ', $points),
            'area'    => 'M'.$first.','.$zero.' L'.implode(' L', $points).' L'.$last.','.$zero.' Z',
            'columns' => $columns,
        ];
    };
    $tones = ['danger' => ['#dc2626', '#b91c1c'], 'warning' => ['#d97706', '#b45309'], 'info' => ['#0284c7', '#0369a1'], 'success' => ['#16a34a', '#15803d']];
@endphp

<div class="ovb ovg">
    <p
        class="ovb__meta"
        wire:key="ovg-updated-{{ $updatedAt->getTimestamp() }}"
        x-data
        x-text="@js(__('invoices::filament/pages/overview.board.updated', ['time' => '__TIME__'])).replace('__TIME__', new Intl.DateTimeFormat(@js(\Systems365\Support\Filament\DashboardPeriod::browserLocale()), { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(new Date(@js($updatedAt->toIso8601String()))))"
        style="margin-bottom: -0.5rem"
    >{{ __('invoices::filament/pages/overview.board.updated', ['time' => $updatedAt->format('H:i')]) }}</p>

    <section class="ovg-chips" aria-label="{{ __('invoices::filament/pages/overview.attention.heading') }}">
        <span class="ovg-chips__h">{{ __('invoices::filament/pages/overview.attention.heading') }}</span>
        @forelse ($attention as $item)
            @php([$tone, $strong] = $tones[$item['tone']] ?? ['#71717a', '#52525b'])
            @if ($item['url'])
                <a class="ovg-chip" href="{{ $item['url'] }}" wire:navigate style="--ovg-tone: {{ $tone }}; --ovg-tone-strong: {{ $strong }}"><b>{{ $item['count'] }}</b>{{ $item['label'] }}</a>
            @else
                <span class="ovg-chip" style="--ovg-tone: {{ $tone }}; --ovg-tone-strong: {{ $strong }}"><b>{{ $item['count'] }}</b>{{ $item['label'] }}</span>
            @endif
        @empty
            <span class="ovg-chip" style="--ovg-tone: #16a34a; --ovg-tone-strong: #15803d">{{ __('invoices::filament/pages/overview.attention.empty') }}</span>
        @endforelse
    </section>

    @if ($kpis !== [])
        <section class="ovg-kpis" aria-label="{{ __('invoices::filament/pages/overview.board.figures') }}">
            @foreach ($kpis as $kpi)
                @php($viz = $kpi['viz'])
                @php($points = in_array($viz['type'] ?? null, ['line', 'bars'], true) ? $sparkline($viz['values'] ?? []) : null)
                <article class="ovg-kpi">
                    <div class="ovg-kpi__head">
                        <span class="ovg-kpi__label">{{ $kpi['label'] }}</span>
                        @if ($kpi['url'])
                            <a class="ovg-mod" href="{{ $kpi['url'] }}" wire:navigate style="--ovg-dot: {{ $kpi['colour'] }}"><i aria-hidden="true"></i>{{ $kpi['module'] }}</a>
                        @else
                            <span class="ovg-mod" style="--ovg-dot: {{ $kpi['colour'] }}"><i aria-hidden="true"></i>{{ $kpi['module'] }}</span>
                        @endif
                    </div>
                    <div class="ovg-kpi__body">
                        <div class="ovg-kpi__main">
                            <span class="ovg-kpi__value" @if ($kpi['tone']) data-tone="{{ $kpi['tone'] }}" @endif>{{ $kpi['value'] }}</span>
                            @if (($viz['type'] ?? null) === 'gauge')
                                <div class="ovb-gauge" aria-hidden="true"><b style="left: {{ max(0, min(100, (int) $viz['percent'])) }}%"></b></div>
                            @elseif (($viz['type'] ?? null) === 'progress')
                                @php($bar = in_array($viz['tone'], ['success', 'warning', 'danger', 'info', 'primary'], true) ? $viz['tone'] : 'primary')
                                <div class="ovg-progress" role="img" aria-label="{{ $viz['caption'] }}"><span style="width: {{ max(0, min(100, $viz['percent'])) }}%; --ovg-bar: var(--{{ $bar }}-500)"></span></div>
                            @endif
                            @if ($kpi['trend'])
                                <span class="ovb-trend ovb-trend--{{ $kpi['trend']['direction'] }}">{{ ['up' => '↗', 'down' => '↘', 'flat' => '→'][$kpi['trend']['direction']] ?? '' }} {{ $kpi['trend']['text'] }}</span>
                            @endif
                            @if ($kpi['note'])
                                <span class="ovg-kpi__note">{{ $kpi['note'] }}</span>
                            @endif
                        </div>
                        @if ($points)
                            <div class="ovg-spark" aria-hidden="true">
                                <svg viewBox="0 0 120 34" preserveAspectRatio="none">
                                    <polyline points="0,34 {{ $points }} 120,34" fill="{{ $kpi['colour'] }}" fill-opacity="0.12" stroke="none" />
                                    <polyline points="{{ $points }}" fill="none" stroke="{{ $kpi['colour'] }}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                                </svg>
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </section>
    @endif

    @if ($charts !== [])
        <section class="ovg-charts" aria-label="{{ __('invoices::filament/pages/overview.board.charts.heading') }}">
            @foreach ($charts as $chart)
                @php($shape = $areaChart($chart['values']))
                <article class="ovg-chart" style="--ovg-dot: {{ $chart['colour'] }}; --ovg-months: {{ count($chart['values']) }}">
                    <div class="ovg-chart__head">
                        <div>
                            <span class="ovg-chart__title">{{ $chart['title'] }}</span>
                            <span class="ovg-chart__sub">{{ $chart['summary'] }}</span>
                        </div>
                        @if ($chart['url'])
                            <a class="ovg-mod" href="{{ $chart['url'] }}" wire:navigate style="--ovg-dot: {{ $chart['colour'] }}"><i aria-hidden="true"></i>{{ $chart['module'] }}</a>
                        @else
                            <span class="ovg-mod" style="--ovg-dot: {{ $chart['colour'] }}"><i aria-hidden="true"></i>{{ $chart['module'] }}</span>
                        @endif
                    </div>
                    <svg role="img" aria-label="{{ $chart['title'] }}: {{ collect($chart['labels'])->zip($chart['values'])->map(fn ($pair): string => $pair[0].' '.number_format($pair[1]))->implode(', ') }}" viewBox="0 0 400 150" preserveAspectRatio="none">
                        <line class="ovg-chart__grid" x1="0" y1="37" x2="400" y2="37" vector-effect="non-scaling-stroke" />
                        <line class="ovg-chart__grid" x1="0" y1="75" x2="400" y2="75" vector-effect="non-scaling-stroke" />
                        <line class="ovg-chart__grid" x1="0" y1="112" x2="400" y2="112" vector-effect="non-scaling-stroke" />
                        <path d="{{ $shape['area'] }}" fill="{{ $chart['colour'] }}" fill-opacity="0.12" />
                        <polyline points="{{ $shape['line'] }}" fill="none" stroke="{{ $chart['colour'] }}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                        @foreach ($shape['columns'] as $index => $column)
                            <rect class="ovg-chart__hit" x="{{ $column['x'] }}" y="0" width="{{ $column['width'] }}" height="150"><title>{{ $chart['labels'][$index] }}: {{ $chart['display'][$index] }}</title></rect>
                        @endforeach
                    </svg>
                    <div class="ovg-chart__axis" aria-hidden="true">
                        @foreach ($chart['labels'] as $index => $label)
                            <span>{{ $label }}<b>{{ $chart['display'][$index] }}</b></span>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </section>
    @endif

    @if ($showCashFlow || $invoices)
        <div @class(['ovg-row', 'ovg-row--single' => ! ($showCashFlow && $invoices)])>
            @if ($showCashFlow)
                @livewire(\Systems365\Invoice\Filament\Widgets\OverviewCashFlowChart::class, ['pageFilters' => $filters], key('ovg-cash'))
            @endif
            @if ($invoices)
                @include('invoices::filament.widgets.overview-board-invoices')
            @endif
        </div>
    @endif
</div>
