@php
    use Systems365\Sale\Models\BooksConnection;

    $lang = 'sales::filament/pages/books-sync';
    $connection = $this->connection();
    $organizations = $this->organizations();
    $active = $connection?->isActive();
@endphp

<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ __($lang.'.intro') }}</p>

        @if (! $connection)
            <x-filament::section :heading="__($lang.'.connect.heading')">
                <div class="flex flex-col items-start gap-3">
                    <p class="text-sm">{{ __($lang.'.connect.text') }}</p>

                    @if ($this->isConfigured())
                        <x-filament::button wire:click="connect" wire:loading.attr="disabled" icon="heroicon-m-link">
                            {{ __($lang.'.connect.button') }}
                        </x-filament::button>
                    @else
                        <p class="text-sm text-warning-600 dark:text-warning-400">{{ __($lang.'.errors.not-configured') }}</p>
                    @endif
                </div>
            </x-filament::section>
        @elseif ($organizations !== [])
            <x-filament::section :heading="__($lang.'.organization.heading')">
                <div class="flex flex-col items-start gap-3">
                    <p class="text-sm">{{ __($lang.'.organization.text') }}</p>

                    <div class="flex flex-wrap gap-2">
                        @foreach ($organizations as $organization)
                            <x-filament::button color="gray" wire:click="chooseOrganization(@js((string) $organization['id']))">
                                {{ $organization['name'] }}
                            </x-filament::button>
                        @endforeach
                    </div>

                    <x-filament::link tag="button" color="gray" wire:click="disconnect">{{ __($lang.'.actions.cancel') }}</x-filament::link>
                </div>
            </x-filament::section>
        @else
            @php($counts = $this->counts())
            @php($notSent = $this->notSent())

            <x-filament::section>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-col gap-1">
                        <p class="text-base font-semibold">{{ $connection->organization_name }}</p>

                        @if ($connection->status === BooksConnection::BROKEN)
                            <p class="text-sm font-medium text-danger-600 dark:text-danger-400">{{ __($lang.'.status.broken') }}</p>
                        @elseif ($connection->isPaused())
                            <p class="text-sm font-medium text-warning-600 dark:text-warning-400">
                                {{ __($lang.'.status.paused', ['time' => $connection->paused_until->toDayDateTimeString()]) }}
                            </p>
                        @else
                            <p class="text-sm font-medium text-success-600 dark:text-success-400">
                                {{ __($lang.'.status.connected', ['date' => $connection->starts_on?->toFormattedDateString()]) }}
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($connection->status === BooksConnection::BROKEN)
                            <x-filament::button wire:click="connect" icon="heroicon-m-link">{{ __($lang.'.actions.reconnect') }}</x-filament::button>
                        @endif

                        <x-filament::button
                            color="gray"
                            wire:click="disconnect"
                            wire:confirm="{{ __($lang.'.actions.disconnect-confirm') }}"
                        >
                            {{ __($lang.'.actions.disconnect') }}
                        </x-filament::button>
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-3 gap-3 text-center">
                    @foreach (['sent_today' => 'sent-today', 'waiting' => 'waiting', 'failed' => 'not-sent'] as $key => $label)
                        <div class="rounded-lg bg-gray-50 p-3 dark:bg-white/5">
                            <dd @class(['text-2xl font-semibold tabular-nums', 'text-danger-600 dark:text-danger-400' => $key === 'failed' && $counts[$key] > 0])>{{ $counts[$key] }}</dd>
                            <dt class="text-xs text-gray-600 dark:text-gray-400">{{ __($lang.'.counts.'.$label) }}</dt>
                        </div>
                    @endforeach
                </dl>
            </x-filament::section>

            <x-filament::section :heading="__($lang.'.not-sent.heading')">
                @if ($notSent->isEmpty())
                    <p class="text-sm">{{ __($lang.'.not-sent.none') }}</p>
                @else
                    <div class="mb-3">
                        <x-filament::button size="sm" wire:click="retry" wire:loading.attr="disabled">{{ __($lang.'.actions.retry-all') }}</x-filament::button>
                    </div>

                    <ul class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($notSent as $item)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium">{{ __($lang.'.kinds.'.$item->kind) }} {{ $item->label }}</p>
                                    <p class="break-words text-sm text-gray-600 dark:text-gray-400">{{ $item->reason }}</p>
                                </div>

                                <div class="flex gap-2">
                                    <x-filament::button size="xs" wire:click="retry({{ (int) $item->id }})">{{ __($lang.'.actions.retry') }}</x-filament::button>
                                    <x-filament::button
                                        size="xs"
                                        color="gray"
                                        wire:click="skip({{ (int) $item->id }})"
                                        wire:confirm="{{ __($lang.'.actions.skip-confirm') }}"
                                    >
                                        {{ __($lang.'.actions.skip') }}
                                    </x-filament::button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-filament::section>

            <x-filament::section :heading="__($lang.'.recent.heading')" collapsible collapsed>
                @forelse ($this->recent() as $item)
                    <p class="text-sm">
                        {{ __($lang.'.kinds.'.$item->kind) }} {{ $item->label }}
                        <span class="text-gray-500">· {{ __($lang.'.states.'.($item->remote_state ?: 'sent')) }} · {{ $item->sent_at?->diffForHumans() }}</span>
                    </p>
                @empty
                    <p class="text-sm">{{ __($lang.'.recent.none') }}</p>
                @endforelse
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
