<x-filament-panels::page>
    {{ $this->table }}

    @php($summary = $this->stockSummary())

    @if ($summary !== [])
        <x-filament::section
            :heading="__('sales::filament/clusters/reporting.by-product.stock.heading')"
            :description="__('sales::filament/clusters/reporting.by-product.stock.description')"
        >
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-start text-gray-500 dark:text-gray-400">
                            <th class="py-2 pe-4 text-start font-medium">{{ __('sales::filament/clusters/reporting.by-product.stock.product') }}</th>
                            <th class="py-2 pe-4 text-end font-medium">{{ __('sales::filament/clusters/reporting.by-product.stock.sold') }}</th>
                            <th class="py-2 pe-4 text-end font-medium">{{ __('sales::filament/clusters/reporting.by-product.stock.on-hand') }}</th>
                            <th class="py-2 pe-4 text-end font-medium">{{ __('sales::filament/clusters/reporting.by-product.stock.suggested') }}</th>
                            <th class="py-2 text-end font-medium">{{ __('sales::filament/clusters/reporting.by-product.stock.forecast') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($summary as $row)
                            <tr>
                                <td class="py-2 pe-4">{{ $row['product'] }}</td>
                                <td class="py-2 pe-4 text-end tabular-nums">{{ number_format($row['sold'], 2) }}</td>
                                <td class="py-2 pe-4 text-end tabular-nums">{{ $row['on_hand'] === null ? '—' : number_format($row['on_hand'], 2) }}</td>
                                <td class="py-2 pe-4 text-end tabular-nums">{{ number_format($row['suggested']) }}</td>
                                <td class="py-2 text-end tabular-nums">{{ $row['forecast'] === null ? '—' : number_format($row['forecast'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
