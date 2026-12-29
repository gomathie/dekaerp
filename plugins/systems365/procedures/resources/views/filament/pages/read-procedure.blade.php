<x-filament-panels::page>
    @include('procedures::filament.pages.partials.styles')

    @php
        $lang = 'procedures::procedures.read';
        $record = $this->record();
        $document = $this->document();
        $source = $this->source();
        $version = $this->version();
        $stateLabel = $this->stateLabel();
        $editUrl = $this->editUrl();
        $isEditor = $this->isEditor();
        $total = count($document['steps']);
        $trail = $this->trail();
        $attachments = $this->attachments();
        $versions = $this->versions();
        $nextCheck = $record->nextCheckAt();
    @endphp

    <div
        class="sop sop-read"
        x-data
        x-init="if ({{ $total > 0 ? 'true' : 'false' }} && window.matchMedia('(max-width: 639px)').matches && ! $wire.stepByStep) { $wire.startStepByStep(1) }"
    >
        @if ($stateLabel)
            <div class="sop-banner sop-banner--draft" role="status" data-state-banner>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
                <span class="sop-banner__text">
                    {{ $stateLabel }}
                    @if ($source === 'draft' && $version)
                        <a href="{{ $this->previewUrl(false) }}" class="sop-link">{{ __($lang.'.show-published') }}</a>
                    @endif
                </span>
            </div>
        @endif

        @if ($this->stepByStep && $total > 0)
            @include('procedures::filament.pages.partials.step-by-step', ['document' => $document])
        @else
            <div class="sop-read__bar">
                {{-- Readers came from the Library with a search or folder open;
                     going back in history keeps it. A page opened from a link
                     has no such history, so the plain address is the fallback. --}}
                <a
                    href="{{ $this->libraryUrl() }}"
                    class="sop-btn sop-no-print"
                    data-back-to-library
                    x-on:click="if (document.referrer.startsWith(window.location.origin + '/') && window.history.length > 1) { $event.preventDefault(); window.history.back() }"
                >
                    <x-filament::icon icon="heroicon-o-arrow-left" />
                    {{ __($lang.'.back') }}
                </a>
                <div class="sop-crumbs">
                    <a href="{{ $this->libraryUrl() }}">{{ __('procedures::procedures.navigation.title') }}</a>
                    @foreach ($trail as $crumb)
                        <span aria-hidden="true">›</span><span>{{ $crumb }}</span>
                    @endforeach
                </div>
                <div class="sop-read__actions sop-no-print">
                    <button type="button" class="sop-btn" x-on:click="window.print()">
                        <x-filament::icon icon="heroicon-o-printer" />
                        {{ __($lang.'.print') }}
                    </button>
                    {{-- Share with a colleague (user, 2026-12-24): the published
                         page's own address, so they sign in and are judged
                         again; never the draft link. Links come only from
                         WhatsAppShare. --}}
                    <a
                        href="{{ \Systems365\Support\Support\WhatsAppShare::url(null, __($lang.'.whatsapp-text', ['title' => $this->getHeading(), 'url' => \Systems365\Procedure\Filament\Clusters\Procedures\Pages\ReadProcedure::getUrl(['procedure' => $record->id])])) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="sop-btn"
                        data-share-whatsapp
                    >
                        <x-filament::icon icon="heroicon-o-chat-bubble-left-ellipsis" />
                        {{ __($lang.'.whatsapp') }}
                    </a>
                    @if ($total > 0)
                        <button type="button" class="sop-btn" wire:click="startStepByStep(1)">
                            <x-filament::icon icon="heroicon-o-play" />
                            {{ __($lang.'.step-by-step') }}
                        </button>
                    @endif
                    @if ($isEditor && $source === 'version')
                        <a href="{{ $this->previewUrl(true) }}" class="sop-btn">
                            <x-filament::icon icon="heroicon-o-eye" />
                            {{ __($lang.'.preview-draft') }}
                        </a>
                    @endif
                    @if ($editUrl)
                        <a href="{{ $editUrl }}" class="sop-btn">
                            <x-filament::icon icon="heroicon-o-pencil-square" />
                            {{ __($lang.'.edit') }}
                        </a>
                    @endif
                    {{ $this->publishAction }}
                    {{ $this->removeAction }}
                    {{ $this->restoreArchivedAction }}
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                <h1 class="sop-title">{{ $document['title'] }}</h1>
                @if (filled($document['summary']))
                    <p class="sop-summary">{{ $document['summary'] }}</p>
                @endif
                @if ($document['tags'] !== [])
                    <div class="sop-chips">
                        @foreach ($document['tags'] as $tag)
                            <span class="sop-chip">{{ $tag }}</span>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="sop-read__cols">
                <div class="sop-read__main">
                    <div class="sop-facts">
                        @if ($document['difficulty'])
                            <div class="sop-card sop-fact">
                                <div class="sop-fact__label">{{ __($lang.'.difficulty') }}</div>
                                <div class="sop-fact__value">{{ $document['difficulty']->getLabel() }}</div>
                            </div>
                        @endif
                        @if ($document['minutes'])
                            <div class="sop-card sop-fact">
                                <div class="sop-fact__label">{{ __($lang.'.time') }}</div>
                                <div class="sop-fact__value">{{ __('procedures::procedures.library.minutes', ['count' => (int) $document['minutes']]) }}</div>
                            </div>
                        @endif
                        <div class="sop-card sop-fact">
                            <div class="sop-fact__label">{{ __($lang.'.steps') }}</div>
                            <div class="sop-fact__value">{{ $total }}</div>
                        </div>
                        <div class="sop-card sop-fact">
                            <div class="sop-fact__label">{{ __($lang.'.version') }}</div>
                            <div class="sop-fact__value">
                                @if ($source === 'version')
                                    {{ __($lang.'.version-number', ['number' => $version->number, 'date' => $version->published_at?->translatedFormat('j M Y')]) }}
                                @else
                                    {{ __($lang.'.draft') }}
                                @endif
                            </div>
                        </div>
                    </div>

                    @if (filled($document['safety_note']))
                        <div class="sop-banner sop-banner--safety" role="note" data-safety-note>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
                            <span class="sop-banner__text"><b>{{ __($lang.'.safety') }}</b> {{ $document['safety_note'] }}</span>
                        </div>
                    @endif

                    @if ($document['products'] !== [] || filled($document['tools']))
                        <div class="sop-panels">
                            @if ($document['products'] !== [])
                                <div class="sop-card sop-panel" data-products>
                                    <h2>{{ __($lang.'.products') }}</h2>
                                    <ul>
                                        @foreach ($document['products'] as $product)
                                            <li>{{ $product }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            @if (filled($document['tools']))
                                <div class="sop-card sop-panel" data-tools>
                                    <h2>{{ __($lang.'.tools') }}</h2>
                                    <div class="sop-panel__text">{{ $document['tools'] }}</div>
                                </div>
                            @endif
                        </div>
                    @endif

                    @forelse ($document['steps'] as $step)
                        <section class="sop-card sop-step" id="step-{{ $step['number'] }}" wire:key="sop-step-{{ $step['number'] }}">
                            <div class="sop-step__head">
                                <span class="sop-step__num">{{ $step['number'] }}</span>
                                <h2 class="sop-step__title">{{ $step['title'] }}</h2>
                                <button type="button" class="sop-btn sop-no-print" style="min-height: 2rem; padding: 0.25rem 0.625rem; font-size: 0.75rem;" wire:click="startStepByStep({{ $step['number'] }})">
                                    {{ __($lang.'.open-step') }}
                                </button>
                            </div>
                            @include('procedures::filament.pages.partials.step', ['step' => $step])
                            <div class="sop-no-print" data-add-note>{{ ($this->addNoteAction)(['step' => $step['number']]) }}</div>
                        </section>
                    @empty
                        <div class="sop-card sop-empty">
                            <h2>{{ __($lang.'.no-steps.title') }}</h2>
                            <p>{{ __($isEditor ? $lang.'.no-steps.body-editor' : $lang.'.no-steps.body') }}</p>
                        </div>
                    @endforelse

                    @if ($trainingState = $this->trainingState())
                        <div class="sop-card sop-panel sop-no-print" data-training-read style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;">
                            @if ($trainingState === 'confirm')
                                {{ $this->confirmReadAction }}
                            @else
                                <div class="sop-panel__text" style="display: flex; align-items: center; gap: 0.5rem;">
                                    <x-filament::icon icon="heroicon-o-check-circle" style="width: 1.25rem; height: 1.25rem; color: rgb(22 163 74);" />
                                    {{ __('procedures::training.read.already') }}
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <aside class="sop-read__aside">
                    @if ($total > 0)
                        <nav class="sop-card sop-panel sop-toc" aria-label="{{ __($lang.'.steps') }}">
                            <h2>{{ __($lang.'.steps') }}</h2>
                            <ol style="margin: 0; padding-inline-start: 1.25rem; display: flex; flex-direction: column; gap: 0.375rem;">
                                @foreach ($document['steps'] as $step)
                                    <li><a href="#step-{{ $step['number'] }}">{{ $step['title'] }}</a></li>
                                @endforeach
                            </ol>
                        </nav>
                    @endif

                    <div class="sop-card sop-panel">
                        <h2>{{ __($lang.'.owner') }}</h2>
                        <div class="sop-panel__text">{{ $record->owner?->name ?? __($lang.'.no-owner') }}</div>
                        @if ($record->checked_at)
                            <div class="sop-muted" style="font-size: 0.8125rem;" data-checked-by>
                                {{ $record->checkedBy
                                    ? __('procedures::checks-and-notes.checks.checked-by', ['name' => $record->checkedBy->name, 'date' => $record->checked_at->translatedFormat('j M Y')])
                                    : __('procedures::checks-and-notes.checks.checked-on', ['date' => $record->checked_at->translatedFormat('j M Y')]) }}
                            </div>
                        @endif
                        @if ($nextCheck)
                            <div class="sop-muted" style="font-size: 0.8125rem;">{{ __($lang.'.next-check', ['date' => $nextCheck->translatedFormat('j M Y')]) }}</div>
                        @endif
                        <div class="sop-no-print">{{ $this->markCheckedAction }}</div>
                    </div>

                    @php($openNotes = $this->openNotes())
                    @if ($openNotes->isNotEmpty())
                        {{-- Field notes are user text: every value is printed escaped. --}}
                        <div class="sop-card sop-panel sop-no-print" data-field-notes>
                            <h2>{{ __('procedures::checks-and-notes.notes.title', ['count' => $openNotes->count()]) }}</h2>
                            <div class="sop-history">
                                @foreach ($openNotes as $note)
                                    @php($noteStep = $this->noteStepNumber($note))
                                    @php($notePhoto = $this->notePhotoUrl($note))
                                    <div wire:key="sop-note-{{ $note->id }}">
                                        <div class="sop-history__row">
                                            <b>{{ $note->author?->name ?? __('procedures::checks-and-notes.notes.someone') }}</b>
                                            <span class="sop-muted">{{ $note->created_at?->translatedFormat('j M Y') }}</span>
                                        </div>
                                        <div class="sop-muted">
                                            {{ $noteStep ? __('procedures::checks-and-notes.notes.on-step', ['step' => $noteStep]) : __('procedures::checks-and-notes.notes.on-procedure') }}
                                        </div>
                                        <div class="sop-history__note" style="white-space: pre-line;">{{ $note->body }}</div>
                                        @if ($notePhoto)
                                            <a class="sop-link" href="{{ $notePhoto }}" target="_blank" rel="noopener noreferrer">{{ __('procedures::checks-and-notes.notes.view-photo') }}</a>
                                        @endif
                                        <div style="display: flex; gap: 0.75rem;">
                                            {{ ($this->useNoteAction)(['note' => $note->id]) }}
                                            {{ ($this->dismissNoteAction)(['note' => $note->id]) }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($attachments->isNotEmpty())
                        <div class="sop-card sop-panel">
                            <h2>{{ __($lang.'.files') }}</h2>
                            <ul>
                                @foreach ($attachments as $attachment)
                                    <li><a class="sop-link" href="{{ route('procedures.attachment', ['attachment' => $attachment->id]) }}">{{ $attachment->original_name }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($versions->isNotEmpty())
                        <div class="sop-card sop-panel">
                            <h2>{{ __($lang.'.history') }}</h2>
                            <div class="sop-history">
                                @foreach ($versions as $item)
                                    <div wire:key="sop-version-{{ $item->id }}">
                                        <div class="sop-history__row">
                                            <b>{{ __($lang.'.version-short', ['number' => $item->number]) }}</b>
                                            <span class="sop-muted">{{ $item->published_at?->translatedFormat('j M Y') }}</span>
                                        </div>
                                        <div class="sop-muted">{{ $item->publishedBy?->name }}</div>
                                        @if (filled($item->note))
                                            <div class="sop-history__note">{{ $item->note }}</div>
                                        @endif
                                        @if ($isEditor && $item->number !== $version?->number)
                                            {{ ($this->restoreAction)(['version' => $item->id]) }}
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </aside>
            </div>
        @endif
    </div>
</x-filament-panels::page>
