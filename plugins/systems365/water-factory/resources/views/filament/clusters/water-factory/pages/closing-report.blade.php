@php($l = 'water-factory::filament/clusters/water-factory/pages/closing-report')
<x-filament-panels::page>
    @php($report = $this->dayReport())
    <section class="space-y-4">
        <div class="flex flex-wrap items-end gap-3">
            <label class="text-sm">
                <span class="block text-gray-500">{{ __($l.'.day') }}</span>
                <input id="closing-date" type="date" wire:model.live="date" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
            </label>
            <span class="rounded-full px-3 py-1 text-xs font-medium {{ $report['closed'] ? 'bg-success-100 text-success-700' : 'bg-warning-100 text-warning-700' }}">
                {{ $report['closed'] ? __($l.'.closed') : __($l.'.open') }}
            </span>
        </div>

        @include('water-factory::pdfs.partials.day-body', ['report' => $report, 'l' => $l])
    </section>

    <section class="mt-8 space-y-4">
        <h2 class="text-lg font-semibold">{{ __($l.'.baggers.title') }}</h2>
        <div class="flex flex-wrap items-end gap-3">
            <label class="text-sm">
                <span class="block text-gray-500">{{ __($l.'.baggers.from') }}</span>
                <input id="bagger-from" type="date" wire:model.live="from" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
            </label>
            <label class="text-sm">
                <span class="block text-gray-500">{{ __($l.'.baggers.to') }}</span>
                <input id="bagger-to" type="date" wire:model.live="to" class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
            </label>
        </div>

        @include('water-factory::pdfs.partials.bagger-table', ['rows' => $this->baggerReport(), 'currency' => $report['currency'], 'l' => $l])
    </section>
</x-filament-panels::page>
