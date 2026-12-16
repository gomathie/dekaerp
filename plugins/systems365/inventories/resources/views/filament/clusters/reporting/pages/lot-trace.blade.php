<x-filament-panels::page>
    {{ $this->form }}

    @php
        $trace = $this->trace();
    @endphp

    @if ($trace)
        <div class="mt-6 space-y-6">
            <section>
                <h2 class="text-base font-semibold">{{ __('inventories::filament/clusters/reporting/lot-trace.backward') }}</h2>
                <table class="mt-2 w-full text-sm">
                    <thead>
                        <tr class="text-left">
                            <th>{{ __('inventories::filament/clusters/reporting/lot-trace.columns.product') }}</th>
                            <th>{{ __('inventories::filament/clusters/reporting/lot-trace.columns.lot') }}</th>
                            <th>{{ __('inventories::filament/clusters/reporting/lot-trace.columns.quantity') }}</th>
                            <th>{{ __('inventories::filament/clusters/reporting/lot-trace.columns.receipt') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($trace['backward'] as $row)
                            <tr>
                                <td>{{ e($row['product'] ?? '—') }}</td>
                                <td>{{ e($row['lot'] ?? '—') }}</td>
                                <td>{{ e((string) ($row['quantity'] ?? '')) }}</td>
                                <td>{{ e($row['receipt'] ?? '—') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">{{ __('inventories::filament/clusters/reporting/lot-trace.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>

            <section>
                <h2 class="text-base font-semibold">{{ __('inventories::filament/clusters/reporting/lot-trace.forward') }}</h2>
                <table class="mt-2 w-full text-sm">
                    <thead>
                        <tr class="text-left">
                            <th>{{ __('inventories::filament/clusters/reporting/lot-trace.columns.customer') }}</th>
                            <th>{{ __('inventories::filament/clusters/reporting/lot-trace.columns.quantity') }}</th>
                            <th>{{ __('inventories::filament/clusters/reporting/lot-trace.columns.reference') }}</th>
                            <th>{{ __('inventories::filament/clusters/reporting/lot-trace.columns.to') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($trace['forward'] as $row)
                            <tr>
                                <td>{{ e($row['customer'] ?? '—') }}</td>
                                <td>{{ e((string) ($row['quantity'] ?? '')) }}</td>
                                <td>{{ e($row['reference'] ?? $row['operation'] ?? '—') }}</td>
                                <td>{{ e($row['to'] ?? '—') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">{{ __('inventories::filament/clusters/reporting/lot-trace.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    @endif
</x-filament-panels::page>
