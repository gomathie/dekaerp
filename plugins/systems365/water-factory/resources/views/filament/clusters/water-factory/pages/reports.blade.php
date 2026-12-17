<x-filament-panels::page>
    @php($figures = $this->figures())
    <div class="grid gap-4 md:grid-cols-3">
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">{{ __('water-factory::filament/clusters/water-factory/pages/reports.figures.shifts') }}</p>
            <p class="text-2xl font-semibold">{{ $figures['shifts'] }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">{{ __('water-factory::filament/clusters/water-factory/pages/reports.figures.good-bags') }}</p>
            <p class="text-2xl font-semibold">{{ $figures['good_bags'] }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">{{ __('water-factory::filament/clusters/water-factory/pages/reports.figures.yield') }}</p>
            <p class="text-2xl font-semibold">{{ $figures['yield'] === null ? '—' : $figures['yield'] }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">{{ __('water-factory::filament/clusters/water-factory/pages/reports.figures.cost-per-bag') }}</p>
            <p class="text-2xl font-semibold">{{ $figures['cost_per_bag'] === null ? '—' : $figures['cost_per_bag'] }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">{{ __('water-factory::filament/clusters/water-factory/pages/reports.figures.held-lots') }}</p>
            <p class="text-2xl font-semibold">{{ $figures['held_lots'] }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">{{ __('water-factory::filament/clusters/water-factory/pages/reports.figures.shortages') }}</p>
            <p class="text-2xl font-semibold">{{ $figures['shortages'] }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
            <p class="text-sm text-gray-500">{{ __('water-factory::filament/clusters/water-factory/pages/reports.figures.pending') }}</p>
            <p class="text-2xl font-semibold">{{ $figures['pending'] }}</p>
        </div>
    </div>
    <p class="mt-4 text-sm text-gray-500">{{ __('water-factory::filament/clusters/water-factory/pages/reports.materials-only') }}</p>
</x-filament-panels::page>
