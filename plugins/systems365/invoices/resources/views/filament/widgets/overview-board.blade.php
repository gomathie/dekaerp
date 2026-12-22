{{--
    The Overview's All tab as one board (approved mockup, 2026-11-13).
    Scoped styles on Filament's colour variables (plugin views are not all in
    the compiled Tailwind theme). Small visuals are server-drawn SVG/HTML, no
    extra JavaScript. Every value is escaped text. Refreshes every 5 minutes.
--}}
@php
    $main = array_filter([$showCashFlow ? 'cash' : null, $panels['expenses'] ?? null, $panels['purchases'] ?? null]);
    $side = array_filter([$attention !== [] || isset($panels['invoices']) ? 'attention' : null, $panels['invoices'] ?? null]);
    $salesMetrics = $panels['sales']['metrics'] ?? [];
    $invoiceHeadline = $panels['invoices']['headline'] ?? null;
    $headlineMetrics = array_slice($salesMetrics, 0, 3);
    if ($invoiceHeadline !== null) {
        $headlineMetrics[] = $invoiceHeadline;
    }

    $sparkline = function (array $values): ?string {
        $values = array_values(array_map('floatval', $values));

        if (count($values) < 2) {
            return null;
        }

        $max = max($values) ?: 1.0;
        $min = min(0.0, min($values));
        $span = ($max - $min) ?: 1.0;
        $step = 120 / (count($values) - 1);

        return collect($values)
            ->map(fn (float $value, int $index): string => round($index * $step, 2).','.round(32 - (($value - $min) / $span) * 28, 2))
            ->implode(' ');
    };
    $salesChartValues = array_map('floatval', $salesChart['values'] ?? []);
    $salesChartMaximum = max($salesChartValues ?: [0.0]);
    $salesChartBars = array_map(
        fn (float $value): float => $salesChartMaximum > 0 ? ($value / $salesChartMaximum) * 100 : 0,
        $salesChartValues,
    );
@endphp

<x-filament-widgets::widget wire:poll.300s>
    <style>
        .ovb { --ovb-line: rgb(24 24 27 / 0.09); --ovb-soft: rgb(24 24 27 / 0.04); --ovb-muted: rgb(113 113 122); --ovb-surface: #fff; }
        .dark .ovb { --ovb-line: rgb(255 255 255 / 0.08); --ovb-soft: rgb(255 255 255 / 0.05); --ovb-muted: rgb(161 161 170); --ovb-surface: rgb(24 24 27); }
        .ovb__meta { display: flex; justify-content: flex-end; margin: -0.25rem 0 0.625rem; font-size: 0.75rem; color: var(--ovb-muted); }
        .ovb__grid { display: grid; gap: 0.875rem; grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); align-items: start; }
        .ovb__grid--single { grid-template-columns: minmax(0, 1fr); }
        .ovb-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.75rem; margin-bottom: 0.875rem; }
        .ovb-kpi { min-width: 0; padding: 1rem 1.125rem; border: 1px solid var(--ovb-line); border-radius: 1rem; background: var(--ovb-surface); }
        .ovb-kpi__module { margin: 0 0 0.5rem; color: var(--primary-600); font-size: 0.6875rem; font-weight: 650; letter-spacing: 0.045em; text-transform: uppercase; }
        .dark .ovb-kpi__module { color: var(--primary-300, var(--primary-400)); }
        .ovb-kpi__head { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; }
        .ovb-kpi__link { color: inherit; text-decoration: none; }
        .ovb-kpi__link:hover, .ovb-kpi__link:focus-visible { color: var(--primary-600); }
        .ovb-kpi__head .ovb-panel__link { font-size: 0.6875rem; }
        .ovb-kpi .ovb-val { margin-top: 0.5rem; font-size: clamp(1.125rem, 2vw, 1.625rem); }
        .ovb-kpi .ovb-detail { margin-bottom: 0; }
        .ovb-kpi .ovb-viz { margin-top: 0.375rem; }
        .ovb-kpi .ovb-trend { margin-left: 0; margin-top: 0.375rem; vertical-align: baseline; }
        .ovb-kpi .ovb-gauge { margin-top: 0.875rem; }
        .ovb-kpi .ovb-bars { height: 1.375rem; margin-top: 0.5rem; }
        .ovb-chart-panel { margin-bottom: 0.875rem; padding: 1.125rem 1.25rem; border: 1px solid var(--ovb-line); border-radius: 1rem; background: var(--ovb-surface); }
        .ovb-chart-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; margin-bottom: 0.875rem; }
        .ovb-chart-title { margin: 0; font-size: 0.9375rem; font-weight: 650; letter-spacing: -0.01em; }
        .ovb-chart-summary { margin: 0.25rem 0 0; color: var(--ovb-muted); font-size: 0.75rem; }
        .ovb-chart-total { color: var(--primary-600); font-size: 0.8125rem; font-weight: 650; white-space: nowrap; }
        .dark .ovb-chart-total { color: var(--primary-300, var(--primary-400)); }
        .ovb-chart { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 0.625rem; align-items: end; min-height: 7.75rem; padding-top: 0.25rem; }
        .ovb-chart__month { display: grid; grid-template-rows: 1fr auto; gap: 0.5rem; min-width: 0; height: 7.5rem; text-align: center; }
        .ovb-chart__track { display: flex; align-items: end; justify-content: center; min-height: 0; border-bottom: 1px solid var(--ovb-line); }
        .ovb-chart__bar { width: min(2.25rem, 72%); min-height: 0.25rem; border-radius: 0.375rem 0.375rem 0.125rem 0.125rem; background: linear-gradient(180deg, var(--primary-400), var(--primary-600)); box-shadow: 0 3px 12px color-mix(in oklab, var(--primary-500) 22%, transparent); }
        .ovb-chart__label { overflow: hidden; color: var(--ovb-muted); font-size: 0.6875rem; text-overflow: ellipsis; white-space: nowrap; }
        .ovb-chart__empty { display: grid; place-items: center; min-height: 7.5rem; border: 1px dashed var(--ovb-line); border-radius: 0.75rem; color: var(--ovb-muted); font-size: 0.8125rem; text-align: center; }
        @media (max-width: 760px) { .ovb-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.625rem; } .ovb-kpi { padding: 0.875rem; } }
        @media (max-width: 1080px) { .ovb__grid { grid-template-columns: minmax(0, 1fr); } }
        /* One track only: the embedded chart widget brings Filament's own
           grid-column classes, which split the column into two implicit
           tracks and squeezed Sales to a third of its width (production
           check 2026-11-14 against the approved mockup). */
        .ovb__col { display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.875rem; min-width: 0; }
        .ovb__col > * { grid-column: 1 / -1 !important; min-width: 0; }
        .ovb-panel { min-width: 0; padding: 1.125rem 1.25rem; border: 1px solid var(--ovb-line); border-radius: 1rem; background: var(--ovb-surface); }
        .ovb-panel__head { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 0.875rem; }
        .ovb-panel__title { margin: 0; font-size: 0.9375rem; font-weight: 650; letter-spacing: -0.01em; }
        .ovb-panel__link { font-size: 0.8125rem; font-weight: 550; color: var(--ovb-muted); text-decoration: none; white-space: nowrap; }
        .ovb-panel__link:hover, .ovb-panel__link:focus-visible { color: var(--primary-600); }
        .ovb-lbl { font-size: 0.65625rem; font-weight: 650; letter-spacing: 0.07em; text-transform: uppercase; color: var(--ovb-muted); }
        /* Amounts wrap, never cut: "GHS 18,63..." hid what was owed (production check, 2026-12-07). */
        .ovb-val { margin-top: 0.25rem; font-size: 1.5rem; line-height: 1.25; font-weight: 650; letter-spacing: -0.02em; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
        .ovb-trend { display: inline-flex; align-items: center; margin-left: 0.375rem; padding: 0.0625rem 0.4375rem; border-radius: 9999px; font-size: 0.71875rem; font-weight: 650; vertical-align: 0.25rem; }
        .ovb-trend--up { color: var(--success-700); background: color-mix(in oklab, var(--success-500) 14%, transparent); }
        .ovb-trend--down { color: var(--danger-700); background: color-mix(in oklab, var(--danger-500) 14%, transparent); }
        .ovb-trend--flat { color: var(--ovb-muted); background: var(--ovb-soft); }
        .dark .ovb-trend--up { color: var(--success-400); } .dark .ovb-trend--down { color: var(--danger-400); }
        .ovb-metrics { display: grid; grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); }
        .ovb-metric { min-width: 0; padding: 0.125rem 1rem; border-left: 1px solid var(--ovb-line); }
        .ovb-detail { margin-top: 0.375rem; font-size: 0.75rem; line-height: 1.4; color: var(--ovb-muted); }
        .ovb-metric:first-child { padding-left: 0; border-left: 0; }
        @media (max-width: 560px) { .ovb-metrics { grid-template-columns: 1fr; gap: 0.875rem; } .ovb-metric { padding: 0; border-left: 0; } }
        .ovb-viz { margin-top: 0.625rem; height: 2.125rem; }
        .ovb-viz svg { display: block; width: 100%; height: 100%; overflow: visible; }
        .ovb-bars { display: flex; align-items: flex-end; gap: 2px; height: 1.625rem; margin-top: 0.75rem; }
        .ovb-bars span { flex: 1; min-height: 2px; border-radius: 2px; background: var(--success-500); }
        .ovb-gauge { position: relative; height: 0.375rem; margin-top: 1.125rem; border-radius: 9999px; background: linear-gradient(90deg, var(--danger-500), var(--warning-500) 45%, var(--success-500)); }
        .ovb-gauge b { position: absolute; top: -0.375rem; width: 2px; height: 1.125rem; border-radius: 2px; background: currentColor; }
        .ovb-split { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.5rem; }
        .ovb-split { container-type: inline-size; }
        .ovb-split .ovb-val { font-size: clamp(1rem, 4.6cqi, 1.3125rem); }
        .ovb-split-detail { margin: 0.5rem 0 0; font-size: 0.75rem; line-height: 1.4; color: var(--ovb-muted); }
        .ovb-pct { margin-top: 0.125rem; font-size: 0.75rem; color: var(--ovb-muted); font-variant-numeric: tabular-nums; }
        .ovb-stack { display: flex; gap: 4px; height: 0.5rem; margin: 0.75rem 0 1rem; }
        .ovb-stack span { border-radius: 9999px; min-width: 4px; }
        .ovb-tabs { display: inline-flex; gap: 2px; padding: 2px; border: 1px solid var(--ovb-line); border-radius: 0.5625rem; background: var(--ovb-soft); }
        .ovb-tabs button { padding: 0.3125rem 0.625rem; border: 0; border-radius: 0.4375rem; background: none; font-size: 0.78125rem; font-weight: 550; color: var(--ovb-muted); cursor: pointer; }
        .ovb-tabs button[aria-pressed="true"] { background: var(--ovb-surface); color: inherit; box-shadow: 0 1px 2px rgb(0 0 0 / 0.08); }
        .ovb-tabs button:focus-visible { outline: 2px solid var(--primary-500); outline-offset: 1px; }
        .ovb-tabs .ovb-n { margin-left: 0.3125rem; padding: 0 0.375rem; border-radius: 9999px; font-size: 0.6875rem; background: var(--ovb-soft); }
        .ovb-table { width: 100%; margin-top: 0.625rem; border-collapse: collapse; font-size: 0.8125rem; font-variant-numeric: tabular-nums; }
        .ovb-table th { padding: 0.5rem 0.25rem; border-bottom: 1px solid var(--ovb-line); text-align: left; font-size: 0.65625rem; font-weight: 650; letter-spacing: 0.07em; text-transform: uppercase; color: var(--ovb-muted); }
        .ovb-table td { padding: 0.625rem 0.25rem; border-bottom: 1px solid var(--ovb-line); }
        .ovb-table tr:last-child td { border-bottom: 0; }
        .ovb-table .r { text-align: right; white-space: nowrap; }
        .ovb-table a { color: inherit; font-weight: 550; text-decoration: none; }
        .ovb-table a:hover, .ovb-table a:focus-visible { color: var(--primary-600); }
        .ovb-late { color: var(--danger-600); font-weight: 600; } .dark .ovb-late { color: var(--danger-400); }
        .ovb-empty { padding: 0.75rem 0; font-size: 0.8125rem; color: var(--ovb-muted); }
        .ovb-att { display: grid; gap: 0.25rem; }
        .ovb-att a, .ovb-att span.ovb-att__row { display: flex; align-items: center; gap: 0.75rem; padding: 0.5625rem 0.5rem; border-radius: 0.625rem; color: inherit; text-decoration: none; }
        @media (hover: hover) { .ovb-att a:hover { background: var(--ovb-soft); } }
        .ovb-att a:focus-visible { outline: 2px solid var(--primary-500); }
        .ovb-cnt { display: grid; place-items: center; min-width: 1.875rem; height: 1.875rem; border-radius: 0.5625rem; font-size: 0.8125rem; font-weight: 700; font-variant-numeric: tabular-nums; color: var(--ovb-tone-700); background: color-mix(in oklab, var(--ovb-tone-500) 14%, transparent); }
        .dark .ovb-cnt { color: var(--ovb-tone-400); }
        .ovb-att__label { flex: 1; min-width: 0; font-size: 0.875rem; font-weight: 550; }
        .ovb-break { display: grid; gap: 0.5rem; margin-top: 0.875rem; }
        .ovb-break div { display: grid; grid-template-columns: 0.625rem minmax(0, 1fr) auto 2.75rem; gap: 0.5rem; align-items: center; font-size: 0.8125rem; font-variant-numeric: tabular-nums; }
        .ovb-break i { width: 0.5rem; height: 0.5rem; border-radius: 9999px; }
        .ovb-break span:first-of-type { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ovb-break span:last-child { text-align: right; color: var(--ovb-muted); }
    </style>

    @if ($layout === 'group')
        @include('invoices::filament.widgets.overview-board-group')
    @else
    <div class="ovb">
        {{-- The viewer's clock, like the banner above it (2026-11-23): the
             server's time sat beside the banner's local clock, three hours
             apart for anyone outside UTC. The key changes with each refresh,
             so Alpine formats the new time instead of keeping the old one. --}}
        <p
            class="ovb__meta"
            wire:key="ovb-updated-{{ $updatedAt->getTimestamp() }}"
            x-data
            x-text="@js(__('invoices::filament/pages/overview.board.updated', ['time' => '__TIME__'])).replace('__TIME__', new Intl.DateTimeFormat(@js(\Systems365\Support\Filament\DashboardPeriod::browserLocale()), { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(new Date(@js($updatedAt->toIso8601String()))))"
        >{{ __('invoices::filament/pages/overview.board.updated', ['time' => $updatedAt->format('H:i')]) }}</p>

        @if ($headlineMetrics !== [])
            <div class="ovb-kpis" aria-label="{{ __('invoices::filament/pages/overview.headline.heading') }}">
                @foreach ($headlineMetrics as $metric)
                    @php($viz = $metric['viz'] ?? null)
                    <section class="ovb-kpi">
                        @if (isset($metric['viz']))<p class="ovb-kpi__module">{{ $panels['sales']['label'] }}</p>@endif
                        <div class="ovb-kpi__head"><span class="ovb-lbl">{{ $metric['label'] }}</span>@if (isset($metric['viz']) && ($url = $panels['sales']['url'] ?? null))<a class="ovb-panel__link ovb-kpi__link" href="{{ $url }}" wire:navigate>{{ __('invoices::filament/pages/overview.modules.open') }} ›</a>@elseif (isset($metric['url']) && ($url = $metric['url']))<a class="ovb-panel__link ovb-kpi__link" href="{{ $url }}" wire:navigate>{{ __('invoices::filament/pages/overview.modules.open') }} ›</a>@endif</div>
                        <div class="ovb-val">{{ $metric['value'] }}@if ($metric['trend'] ?? null)<span class="ovb-trend ovb-trend--{{ $metric['trend']['direction'] }}">{{ ['up' => 'â†—', 'down' => 'â†˜', 'flat' => 'â†’'][$metric['trend']['direction']] }} {{ $metric['trend']['text'] }}</span>@endif</div>
                        @if (filled($metric['detail'] ?? null))<p class="ovb-detail">{{ $metric['detail'] }}</p>@endif
                        @if (($viz['type'] ?? null) === 'line' && ($points = $sparkline($viz['values'])))
                            <div class="ovb-viz" aria-hidden="true"><svg viewBox="0 0 120 34" preserveAspectRatio="none"><polyline points="0,34 {{ $points }} 120,34" fill="color-mix(in oklab, var(--success-500) 14%, transparent)" stroke="none" /><polyline points="{{ $points }}" fill="none" stroke="var(--success-500)" stroke-width="2" vector-effect="non-scaling-stroke" /></svg></div>
                        @elseif (($viz['type'] ?? null) === 'bars' && count($viz['values']) > 1)
                            @php($top = max($viz['values']) ?: 1)<div class="ovb-bars" aria-hidden="true">@foreach (array_slice($viz['values'], -20) as $count)<span style="height: {{ max(8, round($count / $top * 100)) }}%"></span>@endforeach</div>
                        @elseif (($viz['type'] ?? null) === 'gauge')
                            <div class="ovb-gauge" aria-hidden="true"><b style="left: {{ max(0, min(100, (int) $viz['percent'])) }}%"></b></div>
                        @endif
                    </section>
                @endforeach
            </div>
        @endif

        @if ($salesChart !== null && isset($panels['sales']))
            <section class="ovb-chart-panel" aria-label="{{ $salesChart['title'] }}">
                <div class="ovb-chart-head">
                    <div><h3 class="ovb-chart-title">{{ $salesChart['title'] }}</h3><p class="ovb-chart-summary">{{ $salesChart['summary'] }}</p></div>
                    <span class="ovb-chart-total">{{ end($salesChart['display']) }}</span>
                </div>
                @if ($salesChartValues !== [] && $salesChartMaximum > 0)
                    <div class="ovb-chart" role="img" aria-label="{{ $salesChart['title'] }}: {{ implode(', ', array_map(fn (string $label, string $value): string => $label.' '.$value, $salesChart['labels'], $salesChart['display'])) }}">
                        @foreach ($salesChart['labels'] as $index => $label)
                            <div class="ovb-chart__month"><div class="ovb-chart__track"><span class="ovb-chart__bar" style="height: {{ max(5, $salesChartBars[$index] ?? 0) }}%" title="{{ $salesChart['display'][$index] ?? '' }}"></span></div><span class="ovb-chart__label">{{ $label }}</span></div>
                        @endforeach
                    </div>
                @else
                    <p class="ovb-chart__empty">{{ __('invoices::filament/pages/overview.board.nothing') }}</p>
                @endif
            </section>
        @endif

        <div @class(['ovb__grid', 'ovb__grid--single' => $main === [] || $side === []])>
            @if ($main !== [])
                <div class="ovb__col">
                    @foreach (['cash', 'expenses', 'purchases'] as $slot)
                        @if ($slot === 'cash' && $showCashFlow)
                            @livewire(\Systems365\Invoice\Filament\Widgets\OverviewCashFlowChart::class, ['pageFilters' => $filters], key('ovb-cash'))
                        @elseif (isset($panels[$slot]))
                            @php($panel = $panels[$slot])
                            <section class="ovb-panel" aria-label="{{ $panel['label'] }}">
                                <div class="ovb-panel__head">
                                    <h3 class="ovb-panel__title">{{ $panel['label'] }}</h3>
                                    @if ($panel['url'])
                                        <a class="ovb-panel__link" href="{{ $panel['url'] }}" wire:navigate>{{ __('invoices::filament/pages/overview.modules.open') }} ›</a>
                                    @endif
                                </div>

                                <div class="ovb-metrics">
                                    @foreach ($panel['metrics'] as $metric)
                                        <div class="ovb-metric">
                                            <div class="ovb-lbl">{{ $metric['label'] }}</div>
                                            <div class="ovb-val">
                                                {{ $metric['value'] }}
                                                @if ($metric['trend'] ?? null)
                                                    <span class="ovb-trend ovb-trend--{{ $metric['trend']['direction'] }}">{{ ['up' => '↗', 'down' => '↘', 'flat' => '→'][$metric['trend']['direction']] }} {{ $metric['trend']['text'] }}</span>
                                                @endif
                                            </div>
                                            @if (filled($metric['detail'] ?? null))
                                                <p class="ovb-detail">{{ $metric['detail'] }}</p>
                                            @endif

                                            @php($viz = $metric['viz'] ?? null)
                                            @if (($viz['type'] ?? null) === 'line' && ($points = $sparkline($viz['values'])))
                                                <div class="ovb-viz" aria-hidden="true">
                                                    <svg viewBox="0 0 120 34" preserveAspectRatio="none">
                                                        <polyline points="0,34 {{ $points }} 120,34" fill="color-mix(in oklab, var(--success-500) 14%, transparent)" stroke="none" />
                                                        <polyline points="{{ $points }}" fill="none" stroke="var(--success-500)" stroke-width="2" vector-effect="non-scaling-stroke" />
                                                    </svg>
                                                </div>
                                            @elseif (($viz['type'] ?? null) === 'bars' && count($viz['values']) > 1)
                                                @php($top = max($viz['values']) ?: 1)
                                                <div class="ovb-bars" aria-hidden="true">
                                                    @foreach (array_slice($viz['values'], -20) as $count)
                                                        <span style="height: {{ max(8, round($count / $top * 100)) }}%"></span>
                                                    @endforeach
                                                </div>
                                            @elseif (($viz['type'] ?? null) === 'gauge')
                                                <div class="ovb-gauge" aria-hidden="true"><b style="left: {{ max(0, min(100, (int) $viz['percent'])) }}%"></b></div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>

                                @if (($panel['breakdown']['items'] ?? []) !== [])
                                    @php($palette = ['var(--primary-500)', 'var(--success-500)', 'var(--info-500)', 'rgb(161 161 170)'])
                                    <div class="ovb-lbl" style="margin-top: 1.125rem">{{ $panel['breakdown']['label'] }}</div>
                                    <div class="ovb-stack" aria-hidden="true">
                                        @foreach ($panel['breakdown']['items'] as $i => $item)
                                            <span style="flex: {{ max(1, $item['percent']) }}; background: {{ $palette[$i] ?? $palette[3] }}"></span>
                                        @endforeach
                                    </div>
                                    <div class="ovb-break" style="margin-top: 0">
                                        @foreach ($panel['breakdown']['items'] as $i => $item)
                                            <div><i style="background: {{ $palette[$i] ?? $palette[3] }}"></i><span>{{ $item['label'] }}</span><span>{{ $item['value'] }}</span><span>{{ $item['percent'] }}%</span></div>
                                        @endforeach
                                    </div>
                                @endif
                            </section>
                        @endif
                    @endforeach
                </div>
            @endif

            @if ($side !== [])
                <div class="ovb__col">
                    <section class="ovb-panel" aria-label="{{ __('invoices::filament/pages/overview.attention.heading') }}">
                        <div class="ovb-panel__head"><h3 class="ovb-panel__title">{{ __('invoices::filament/pages/overview.attention.heading') }}</h3></div>
                        @if ($attention === [])
                            <p class="ovb-empty">{{ __('invoices::filament/pages/overview.attention.empty') }}</p>
                        @else
                            <div class="ovb-att">
                                @foreach ($attention as $item)
                                    @php($tone = in_array($item['tone'], ['danger', 'warning', 'info', 'success'], true) ? $item['tone'] : 'gray')
                                    @php($vars = "--ovb-tone-400: var(--{$tone}-400); --ovb-tone-500: var(--{$tone}-500); --ovb-tone-700: var(--{$tone}-700);")
                                    @if ($item['url'])
                                        <a href="{{ $item['url'] }}" wire:navigate style="{{ $vars }}"><span class="ovb-cnt">{{ $item['count'] }}</span><span class="ovb-att__label">{{ $item['label'] }}</span><span aria-hidden="true">›</span></a>
                                    @else
                                        <span class="ovb-att__row" style="{{ $vars }}"><span class="ovb-cnt">{{ $item['count'] }}</span><span class="ovb-att__label">{{ $item['label'] }}</span></span>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </section>

                    @if ($invoices = $panels['invoices'] ?? null)
                        @include('invoices::filament.widgets.overview-board-invoices')
                    @endif
                </div>
            @endif
        </div>
    </div>
    @endif
</x-filament-widgets::widget>
