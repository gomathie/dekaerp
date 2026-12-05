@php
    $summary = $getState() ?? ['charges' => [], 'products' => [], 'goods' => 0, 'landed' => 0];
    $lang = 'purchases::filament/contributions/bill.landed-cost.summary';
@endphp

<div class="space-y-4 text-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-start">
            <thead>
                <tr class="text-gray-500 dark:text-gray-400">
                    <th class="py-1 pe-3 text-start font-medium">{{ __($lang.'.charge') }}</th>
                    <th class="py-1 pe-3 text-start font-medium">{{ __($lang.'.split') }}</th>
                    <th class="py-1 text-end font-medium">{{ __($lang.'.amount') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($summary['charges'] as $charge)
                    <tr class="border-t border-gray-100 dark:border-white/10">
                        <td class="py-1 pe-3">{{ $charge['source'] }}</td>
                        <td class="py-1 pe-3">{{ $charge['split'] }}</td>
                        <td class="py-1 text-end tabular-nums">{{ number_format($charge['amount'], 2) }}</td>
                    </tr>
                @endforeach
                <tr class="border-t border-gray-200 font-semibold dark:border-white/20">
                    <td class="py-1 pe-3" colspan="2">{{ __($lang.'.total') }}</td>
                    <td class="py-1 text-end tabular-nums">{{ number_format($summary['landed'], 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-start">
            <thead>
                <tr class="text-gray-500 dark:text-gray-400">
                    <th class="py-1 pe-3 text-start font-medium">{{ __($lang.'.product') }}</th>
                    <th class="py-1 pe-3 text-end font-medium">{{ __($lang.'.quantity') }}</th>
                    <th class="py-1 pe-3 text-end font-medium">{{ __($lang.'.goods-unit') }}</th>
                    <th class="py-1 pe-3 text-end font-medium">{{ __($lang.'.landed-unit') }}</th>
                    <th class="py-1 text-end font-medium">{{ __($lang.'.total-unit') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($summary['products'] as $row)
                    <tr class="border-t border-gray-100 dark:border-white/10">
                        <td class="py-1 pe-3">{{ $row['product'] }}</td>
                        <td class="py-1 pe-3 text-end tabular-nums">{{ number_format($row['quantity'], 2) }}</td>
                        <td class="py-1 pe-3 text-end tabular-nums">{{ $row['goods_unit'] === null ? '—' : number_format($row['goods_unit'], 2) }}</td>
                        <td class="py-1 pe-3 text-end tabular-nums">{{ $row['landed_unit'] === null ? '—' : number_format($row['landed_unit'], 2) }}</td>
                        <td class="py-1 text-end font-semibold tabular-nums">{{ $row['total_unit'] === null ? '—' : number_format($row['total_unit'], 2) }}</td>
                    </tr>
                @endforeach
                <tr class="border-t border-gray-200 font-semibold dark:border-white/20">
                    <td class="py-1 pe-3" colspan="2">{{ __($lang.'.shipment-total') }}</td>
                    <td class="py-1 pe-3 text-end tabular-nums">{{ number_format($summary['goods'], 2) }}</td>
                    <td class="py-1 pe-3 text-end tabular-nums">{{ number_format($summary['landed'], 2) }}</td>
                    <td class="py-1 text-end tabular-nums">{{ number_format($summary['goods'] + $summary['landed'], 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
