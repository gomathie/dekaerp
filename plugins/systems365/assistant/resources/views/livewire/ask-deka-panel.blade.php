{{-- Ask DEKA (plan docs/planned/02-help-assistant-plan.md, H3). Everything the
     model wrote is rendered through AnswerRenderer (escaped, no links); the
     links under an answer are the ones our own tools built. Styles are inline
     or Filament's own, because this plugin's classes are not in the compiled
     theme. --}}
@php
    use Systems365\Assistant\Filament\Pages\AskDeka;
    use Systems365\Assistant\Models\Message;
    use Systems365\Assistant\Support\AnswerRenderer;
    use Systems365\Support\Filament\Pages\Help;
@endphp

<div>
    <x-filament::modal
        id="ask-deka"
        slide-over
        width="md"
        :heading="__('assistant::assistant.panel.heading')"
        :description="__('assistant::assistant.panel.description')"
    >
        <x-slot name="trigger">
            <x-filament::icon-button
                icon="heroicon-o-sparkles"
                color="gray"
                :label="__('assistant::assistant.panel.button')"
                :tooltip="__('assistant::assistant.panel.button')"
            />
        </x-slot>

        <div style="display: flex; flex-direction: column; gap: 1rem;">
            @if ($paused)
                <p role="status" style="font-size: .875rem; color: rgb(var(--warning-600));">
                    {{ __('assistant::assistant.refusals.paused') }}
                </p>
            @endif

            @if ($messages->isEmpty())
                <div style="display: flex; flex-direction: column; gap: .5rem;">
                    <div style="align-self: flex-start; max-width: 90%; border-radius: .75rem; padding: .625rem .75rem; background: rgb(var(--gray-100)); color: rgb(var(--gray-900)); font-size: .875rem;">
                        <p style="font-weight: 600;">{{ __('assistant::assistant.panel.greeting') }}</p>
                        <p>{{ __('assistant::assistant.panel.try') }}</p>
                    </div>

                    @foreach ($suggestions as $index => $suggestion)
                        <x-filament::button
                            color="gray"
                            size="sm"
                            outlined
                            wire:click="suggest({{ $index }}, document.title)"
                            wire:loading.attr="disabled"
                            style="justify-content: flex-start; text-align: start;"
                        >
                            {{ $suggestion }}
                        </x-filament::button>
                    @endforeach
                </div>
            @endif

            <div aria-live="polite" style="display: flex; flex-direction: column; gap: .75rem;">
                @foreach ($messages as $message)
                    @if ($message->role === Message::ROLE_USER)
                        <div style="align-self: flex-end; max-width: 85%; border-radius: .75rem; padding: .5rem .75rem; background: rgb(var(--primary-50)); color: rgb(var(--gray-900)); font-size: .875rem; white-space: pre-wrap;">{{ $message->content }}</div>
                    @else
                        @php
                            $guideOnly = $message->provider === Message::PROVIDER_GUIDE;
                        @endphp

                        <div class="fi-prose" style="font-size: .875rem; line-height: 1.5;">
                            @if (filled($message->error_code))
                                <p role="alert" style="color: rgb(var(--danger-600));">
                                    @if ($message->error_code === 'budget')
                                        {{ __('assistant::assistant.refusals.budget') }}
                                    @elseif (filled($message->content))
                                        {{ __('assistant::assistant.panel.failed-with-answer') }}
                                    @else
                                        {{ __(filled($message->sources) ? 'assistant::assistant.panel.failed-with-guide' : 'assistant::assistant.panel.failed') }}
                                    @endif
                                </p>
                            @elseif ($guideOnly)
                                <p>{{ __(match (true) {
                                    filled($message->content) => 'assistant::assistant.guide-only.answered',
                                    collect($message->sources)->contains('kind', 'guide') => 'assistant::assistant.guide-only.found',
                                    filled($message->sources) => 'assistant::assistant.guide-only.procedures',
                                    default => 'assistant::assistant.guide-only.none',
                                }) }}</p>
                            @endif

                            @php
                                $blocks = (array) ($message->blocks ?? []);
                                $figures = collect($blocks)->firstWhere('type', 'figures')['items'] ?? [];
                                $otherBlocks = array_values(array_filter($blocks, fn ($block): bool => ($block['type'] ?? null) !== 'figures'));
                            @endphp

                            {{-- Figure cards: counted by our own tools (ToolContext::addFigure), never written by the model. --}}
                            @if (filled($figures))
                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(7.5rem, 1fr)); gap: .5rem; margin-bottom: .5rem;">
                                    @foreach ($figures as $figure)
                                        <div style="border: 1px solid color-mix(in srgb, currentColor 15%, transparent); border-radius: .5rem; padding: .5rem .625rem;">
                                            <div style="font-size: .75rem; color: rgb(var(--gray-500));">{{ $figure['label'] ?? '' }}</div>
                                            <div style="font-size: 1.125rem; font-weight: 600; font-variant-numeric: tabular-nums;">{{ $figure['value'] ?? '' }}</div>
                                            @if (filled($figure['url'] ?? null))
                                                <x-filament::link :href="$figure['url']" size="xs">{{ __('assistant::assistant.figures.open') }}</x-filament::link>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if (! $guideOnly || filled($message->content))
                                {{ AnswerRenderer::toHtml($message->content) }}
                            @endif

                            @if ($otherBlocks !== [])
                                @include('assistant::livewire.partials.answer-blocks', ['blocks' => $otherBlocks])
                            @endif

                            @php
                                [$procedureSources, $otherSources] = collect($message->sources)->partition(fn ($source): bool => ($source['kind'] ?? '') === 'procedure');
                            @endphp

                            @foreach ([
                                [$procedureSources, 'assistant::assistant.panel.procedures', 'heroicon-m-clipboard-document-list'],
                                [$otherSources, $guideOnly ? 'assistant::assistant.panel.matching' : 'assistant::assistant.panel.sources', null],
                            ] as [$group, $groupLabel, $groupIcon])
                                @if ($group->isNotEmpty())
                                    <div style="margin-top: .5rem; display: flex; flex-direction: column; gap: .25rem;">
                                        <span style="font-size: .75rem; color: rgb(var(--gray-500));">{{ __($groupLabel) }}</span>

                                        @foreach ($group as $source)
                                            <x-filament::link :href="$source['url']" size="sm" icon="{{ $groupIcon ?? (($source['kind'] ?? '') === 'guide' ? 'heroicon-m-book-open' : 'heroicon-m-arrow-top-right-on-square') }}">
                                                {{ $source['title'] }}
                                            </x-filament::link>
                                        @endforeach
                                    </div>
                                @endif
                            @endforeach

                            <div style="margin-top: .5rem; display: flex; align-items: center; gap: .25rem;">
                                @if ($message->helpful === null)
                                    <x-filament::icon-button
                                        icon="heroicon-o-hand-thumb-up"
                                        color="gray"
                                        size="sm"
                                        :label="__('assistant::assistant.panel.helpful')"
                                        :tooltip="__('assistant::assistant.panel.helpful')"
                                        wire:click="rate({{ $message->getKey() }}, true)"
                                    />
                                    <x-filament::icon-button
                                        icon="heroicon-o-hand-thumb-down"
                                        color="gray"
                                        size="sm"
                                        :label="__('assistant::assistant.panel.not-helpful')"
                                        :tooltip="__('assistant::assistant.panel.not-helpful')"
                                        wire:click="rate({{ $message->getKey() }}, false)"
                                    />
                                @else
                                    <span style="font-size: .75rem; color: rgb(var(--gray-500));">{{ __('assistant::assistant.panel.thanks') }}</span>
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach

                <div wire:loading.flex wire:target="ask, suggest" role="status" style="align-items: center; gap: .5rem; font-size: .875rem; color: rgb(var(--gray-500));">
                    <x-filament::loading-indicator style="width: 1rem; height: 1rem;" />
                    {{ __('assistant::assistant.panel.thinking') }}
                </div>
            </div>

            @if ($notice)
                <p role="alert" style="font-size: .875rem; color: rgb(var(--warning-600));">{{ $notice }}</p>
            @endif
        </div>

        <x-slot name="footer">
            <form wire:submit="ask(document.title)" style="display: flex; flex-direction: column; gap: .5rem;">
                <label for="ask-deka-question" style="position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0);">
                    {{ __('assistant::assistant.panel.placeholder') }}
                </label>

                <x-filament::input.wrapper>
                    <textarea
                        id="ask-deka-question"
                        wire:model="question"
                        rows="2"
                        maxlength="{{ (int) config('assistant.max_question_length', 1000) }}"
                        placeholder="{{ __('assistant::assistant.panel.placeholder') }}"
                        class="fi-input"
                        style="resize: vertical; width: 100%;"
                        x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $el.form.requestSubmit(); }"
                        @disabled($paused)
                    ></textarea>
                </x-filament::input.wrapper>

                <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem;">
                    <div style="display: flex; gap: .75rem;">
                        <x-filament::link tag="button" type="button" size="sm" color="gray" wire:click="newConversation">
                            {{ __('assistant::assistant.panel.new') }}
                        </x-filament::link>

                        <x-filament::link
                            tag="button"
                            type="button"
                            size="sm"
                            color="gray"
                            wire:click="clearHistory"
                            wire:confirm="{{ __('assistant::assistant.panel.clear-confirm') }}"
                        >
                            {{ __('assistant::assistant.panel.clear') }}
                        </x-filament::link>

                        <x-filament::link :href="AskDeka::getUrl()" size="sm" color="gray">
                            {{ __('assistant::assistant.panel.history') }}
                        </x-filament::link>

                        @if (class_exists(Help::class))
                            <x-filament::link :href="Help::getUrl()" size="sm" color="gray">
                                {{ __('assistant::assistant.panel.open-help') }}
                            </x-filament::link>
                        @endif
                    </div>

                    <x-filament::button type="submit" size="sm" icon="heroicon-m-paper-airplane" wire:loading.attr="disabled" :disabled="$paused">
                        {{ __('assistant::assistant.panel.send') }}
                    </x-filament::button>
                </div>

                <p style="font-size: .75rem; color: rgb(var(--gray-500));">{{ __('assistant::assistant.panel.disclaimer') }}</p>
                <p style="font-size: .75rem; color: rgb(var(--gray-500));">{{ __('assistant::assistant.panel.learning-notice') }}</p>
            </form>
        </x-slot>
    </x-filament::modal>
</div>
