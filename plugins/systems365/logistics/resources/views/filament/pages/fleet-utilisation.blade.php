<x-filament-panels::page>
    @if ($this->reportShown)
        @php
            [$periodFrom, $periodUntil] = $this->period();
        @endphp

        <x-filament::section
            :heading="__('logistics::reports.fleet-utilisation.fleet-total')"
            :description="__('logistics::reports.fleet-utilisation.period', ['from' => $periodFrom->toFormattedDateString(), 'until' => $periodUntil->toFormattedDateString()])"
            compact
        >
            {{-- Inline grid: no plugin CSS build scans this view. --}}
            <dl style="display: grid; grid-template-columns: repeat(auto-fill, minmax(9rem, 1fr)); gap: 1rem;">
                @foreach ($this->fleetSummary() as $figure)
                    <div class="min-w-0">
                        <dt class="text-xs text-gray-500 dark:text-gray-400">{{ $figure['label'] }}</dt>
                        <dd class="text-lg font-semibold text-gray-950 dark:text-white">{{ $figure['value'] }}</dd>
                        <dd class="text-xs text-gray-500 dark:text-gray-400">{{ $figure['source'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-filament::section>
    @endif

    {{ $this->table }}
</x-filament-panels::page>
