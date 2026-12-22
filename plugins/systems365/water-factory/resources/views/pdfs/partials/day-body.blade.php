@php($f = $report['figures'])
<div class="overflow-x-auto">
<table class="w-full text-sm" style="width:100%;border-collapse:collapse">
    <tbody>
        @foreach ([
            'opening' => $f['opening'], 'produced' => $f['produced'], 'loaded-gate' => $f['loaded_gate'],
            'loaded-trucks' => $f['loaded_trucks'], 'expected' => $f['expected'],
        ] as $key => $value)
            <tr><td style="padding:4px 8px">{{ __($l.'.figures.'.$key) }}</td><td style="padding:4px 8px;text-align:right">{{ number_format((float) $value) }}</td></tr>
        @endforeach
        <tr><td style="padding:4px 8px">{{ __($l.'.figures.counted') }}</td><td style="padding:4px 8px;text-align:right">{{ $report['floor_count'] === null ? '—' : number_format($report['floor_count']) }}</td></tr>
        <tr><td style="padding:4px 8px;font-weight:600">{{ __($l.'.figures.variance') }}</td><td style="padding:4px 8px;text-align:right;font-weight:600">{{ $report['variance'] === null ? '—' : number_format($report['variance']) }}</td></tr>
        <tr><td style="padding:4px 8px">{{ __($l.'.figures.shifts') }}</td><td style="padding:4px 8px;text-align:right">{{ $report['shifts'] }}</td></tr>
        <tr><td style="padding:4px 8px">{{ __($l.'.figures.sales') }}</td><td style="padding:4px 8px;text-align:right">{{ $report['sales_count'] }} · {{ number_format($report['sales_bags']) }}</td></tr>
        <tr><td style="padding:4px 8px">{{ __($l.'.figures.sales-paid') }}</td><td style="padding:4px 8px;text-align:right">{{ $report['currency'] }} {{ number_format($report['sales_paid'], 2) }}</td></tr>
        <tr><td style="padding:4px 8px">{{ __($l.'.figures.sales-credit') }}</td><td style="padding:4px 8px;text-align:right">{{ $report['currency'] }} {{ number_format($report['sales_credit'], 2) }}</td></tr>
        <tr><td style="padding:4px 8px">{{ __($l.'.figures.loads') }}</td><td style="padding:4px 8px;text-align:right">{{ $report['loads_count'] }} · {{ number_format($report['loads_bags']) }}</td></tr>
        <tr><td style="padding:4px 8px">{{ __($l.'.figures.waiting') }}</td><td style="padding:4px 8px;text-align:right">{{ $report['loads_waiting'] }}</td></tr>
        <tr><td style="padding:4px 8px">{{ __($l.'.figures.money-recorded') }}</td><td style="padding:4px 8px;text-align:right">{{ $report['currency'] }} {{ number_format($report['money_recorded'], 2) }}</td></tr>
        <tr><td style="padding:4px 8px">{{ __($l.'.figures.money-held') }}</td><td style="padding:4px 8px;text-align:right">{{ $report['currency'] }} {{ number_format($report['money_held'], 2) }}</td></tr>
    </tbody>
</table>
</div>
<h3 style="margin-top:12px;font-weight:600">{{ __($l.'.differences') }}</h3>
@forelse ($report['differences'] as $difference)
    <p style="margin:2px 0">{{ $difference->kind->getLabel() }}: {{ $difference->quantity !== null ? number_format((float) $difference->quantity) : $report['currency'].' '.number_format((float) $difference->amount, 2) }} · {{ $difference->state->getLabel() }}</p>
@empty
    <p style="margin:2px 0">{{ __($l.'.none') }}</p>
@endforelse
