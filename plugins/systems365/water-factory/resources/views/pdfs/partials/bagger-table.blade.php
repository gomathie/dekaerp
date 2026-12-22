<div class="overflow-x-auto">
<table class="w-full text-sm" style="width:100%;border-collapse:collapse">
    <thead>
        <tr>
            <th style="padding:4px 8px;text-align:left">{{ __($l.'.baggers.name') }}</th>
            <th style="padding:4px 8px;text-align:left">{{ __($l.'.baggers.basis') }}</th>
            <th style="padding:4px 8px;text-align:right">{{ __($l.'.baggers.shifts') }}</th>
            <th style="padding:4px 8px;text-align:right">{{ __($l.'.baggers.finished') }}</th>
            <th style="padding:4px 8px;text-align:right">{{ __($l.'.baggers.rate') }}</th>
            <th style="padding:4px 8px;text-align:right">{{ __($l.'.baggers.pay') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            <tr>
                <td style="padding:4px 8px">{{ $row['bagger'] }}</td>
                <td style="padding:4px 8px">{{ $row['basis']->getLabel() }}</td>
                <td style="padding:4px 8px;text-align:right">{{ $row['shifts'] }}</td>
                <td style="padding:4px 8px;text-align:right">{{ number_format($row['finished']) }}</td>
                <td style="padding:4px 8px;text-align:right">{{ $row['rate'] === null ? '—' : number_format($row['rate'], 4) }}</td>
                <td style="padding:4px 8px;text-align:right">{{ $row['pay'] === null ? '—' : $currency.' '.number_format($row['pay'], 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="6" style="padding:4px 8px">{{ __($l.'.none') }}</td></tr>
        @endforelse
    </tbody>
    @if (count($rows))
        <tfoot>
            <tr>
                <td colspan="3" style="padding:4px 8px;font-weight:600">{{ __($l.'.baggers.total') }}</td>
                <td style="padding:4px 8px;text-align:right;font-weight:600">{{ number_format(array_sum(array_column($rows, 'finished'))) }}</td>
                <td></td>
                <td style="padding:4px 8px;text-align:right;font-weight:600">{{ $currency }} {{ number_format(array_sum(array_map(fn ($row) => $row['pay'] ?? 0, $rows)), 2) }}</td>
            </tr>
        </tfoot>
    @endif
</table>
</div>
