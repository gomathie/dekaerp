@php($lang = 'inventories::filament/clusters/settings/pages/manage-stock-valuation')
@php($status = $this->status())

<x-filament-panels::page>
    <x-filament::section :heading="$status['company'] ?? __($lang.'.no-company')">
        <dl class="grid gap-4 sm:grid-cols-3">
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __($lang.'.method') }}</dt>
                <dd class="mt-1 font-semibold text-gray-950 dark:text-white">
                    {{ $status['perpetual'] ? __($lang.'.perpetual') : __($lang.'.periodic') }}
                </dd>
                @if ($status['since'])
                    <dd class="text-sm text-gray-500 dark:text-gray-400">{{ __($lang.'.since', ['date' => $status['since']]) }}</dd>
                @endif
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __($lang.'.movements') }}</dt>
                <dd class="mt-1 font-semibold tabular-nums text-gray-950 dark:text-white">{{ number_format($status['layers']) }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __($lang.'.value') }}</dt>
                <dd class="mt-1 font-semibold tabular-nums text-gray-950 dark:text-white">{{ number_format($status['value'], 2) }}</dd>
            </div>
        </dl>

        <p class="mt-4 max-w-prose text-sm text-gray-500 dark:text-gray-400">
            {{ $status['perpetual'] ? __($lang.'.explain-perpetual') : __($lang.'.explain-periodic') }}
        </p>
    </x-filament::section>
</x-filament-panels::page>
