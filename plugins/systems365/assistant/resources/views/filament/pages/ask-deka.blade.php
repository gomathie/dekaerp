<x-filament-panels::page>
    @php($conversations = $this->conversations())

    <p style="font-size: .875rem; color: rgb(var(--gray-500));">
        {{ __('assistant::assistant.conversations.kept', ['days' => (int) config('assistant.retention_days', 90)]) }}
    </p>

    @if ($conversations->isEmpty())
        <x-filament::section>
            <p style="font-size: .875rem;">{{ __('assistant::assistant.conversations.empty') }}</p>
        </x-filament::section>
    @else
        <x-filament::section>
            <ul style="display: flex; flex-direction: column; gap: .5rem;">
                @foreach ($conversations as $conversation)
                    <li style="display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: .5rem;">
                        <x-filament::link
                            tag="button"
                            type="button"
                            x-on:click="$dispatch('ask-deka-open', { conversation: {{ (int) $conversation->getKey() }} })"
                        >
                            {{ $conversation->title }}
                        </x-filament::link>

                        <span style="font-size: .75rem; color: rgb(var(--gray-500));">
                            {{ $conversation->last_message_at?->diffForHumans() }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    @endif
</x-filament-panels::page>
