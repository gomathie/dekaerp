<x-filament-panels::page>
    @include('procedures::filament.pages.partials.styles')

    @php
        $lang = 'procedures::procedures.library';
        $counts = $this->counts();
        $spaces = $this->spaces();
        $space = $this->currentSpace();
        $folder = $this->currentFolder();
        $listing = $this->listing();
        $newUrl = $this->newProcedureUrl();
        $spacesUrl = $this->spacesUrl();
        $heading = $folder?->name ?? $space?->name ?? __($lang.'.all');
        $path = $this->folderPath();
        $subfolders = $this->subfolders();
        $reviewItems = $this->reviewItems();
        $yourTraining = $this->yourTraining();
        $teamTraining = $this->teamTraining();
        $tracksUrl = $this->tracksUrl();
        $archivedItems = $this->archivedItems();
        $letters = $this->letters();
        $lettersUrl = $this->letterKind($space) !== null ? $this->lettersUrl() : null;
    @endphp

    {{-- One sidebar only (user, 2026-12-24): the module menu stays on the
         left and the spaces run across the top, so any space is one click
         away. The old second sidebar (spaces tree plus panels) is gone. --}}
    <div class="sop sop-library">
        <header class="sop-library__head">
            <div class="sop-library__titles">
                <div class="sop-crumbs">
                    <button type="button" class="sop-crumb-btn" wire:click="chooseSpace(null)">{{ __('procedures::procedures.navigation.title') }}</button>
                    @if ($space)
                        <span aria-hidden="true">›</span>
                        <button type="button" class="sop-crumb-btn" wire:click="chooseSpace({{ (int) $space->id }})">{{ $space->name }}</button>
                    @endif
                    @foreach ($path as $step)
                        <span aria-hidden="true">›</span>
                        <button type="button" class="sop-crumb-btn" wire:click="chooseFolder({{ $step['id'] }})">{{ $step['name'] }}</button>
                    @endforeach
                </div>
                <h1 id="sop-library-heading" class="sop-title">{{ $heading }}</h1>
                @unless ($space)
                    <p class="sop-lead">{{ __($lang.'.lead') }}</p>
                @endunless
            </div>
            <div class="sop-library__tools">
                @if ($spacesUrl)
                    <a href="{{ $spacesUrl }}" class="sop-btn">
                        <x-filament::icon icon="heroicon-o-cog-6-tooth" />
                        {{ __($lang.'.manage-spaces') }}
                    </a>
                @endif
                @if ($newUrl)
                    <a href="{{ $newUrl }}" class="sop-btn sop-btn--primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        {{ __($lang.'.new') }}
                    </a>
                @endif
            </div>
        </header>

        <nav class="sop-spacebar" aria-label="{{ __($lang.'.spaces') }}" data-space-bar>
            <button type="button" class="sop-space" wire:click="chooseSpace(null)" aria-current="{{ $space ? 'false' : 'true' }}">
                <span class="sop-space__icon"><x-filament::icon icon="heroicon-o-squares-2x2" /></span>
                <span class="sop-space__name">{{ __($lang.'.all') }}</span>
                <span class="sop-space__count">{{ $counts['all'] }}</span>
            </button>
            @foreach ($spaces as $item)
                <button type="button" class="sop-space" wire:click="chooseSpace({{ (int) $item->id }})" aria-current="{{ $space?->id === $item->id ? 'true' : 'false' }}" wire:key="sop-space-{{ $item->id }}">
                    <span class="sop-space__icon"><x-filament::icon :icon="\Systems365\Procedure\Filament\Clusters\Procedures\Pages\Library::spaceIcon($item->icon)" /></span>
                    <span class="sop-space__name">{{ $item->name }}</span>
                    <span class="sop-space__count">{{ $counts['spaces'][$item->id] ?? 0 }}</span>
                </button>
            @endforeach
            @if ($spaces->isEmpty())
                <p class="sop-muted sop-spacebar__empty">{{ __($lang.'.no-spaces') }}</p>
            @endif
        </nav>

        @if ($subfolders !== [])
            <div class="sop-chips sop-folders" role="group" aria-label="{{ __($lang.'.folders') }}" data-folder-chips>
                @foreach ($subfolders as $chip)
                    <button type="button" class="sop-chip-btn sop-folder-chip" wire:click="chooseFolder({{ $chip['id'] }})" wire:key="sop-folder-{{ $chip['id'] }}">
                        <x-filament::icon icon="heroicon-o-folder" />
                        <span>{{ $chip['name'] }}</span>
                        <span class="sop-space__count">{{ $chip['count'] }}</span>
                    </button>
                @endforeach
            </div>
        @endif

        <div
            class="sop-card sop-search"
            x-data="{ ask() {
                $dispatch('open-modal', { id: 'ask-deka' });
                const query = $wire.q;
                setTimeout(() => {
                    const field = document.getElementById('ask-deka-question');
                    if (field && query) { field.value = query; field.dispatchEvent(new Event('input', { bubbles: true })); field.focus(); }
                }, 150);
            } }"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
            <label for="sop-search" style="position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0);">{{ __($lang.'.search') }}</label>
            <input
                id="sop-search"
                type="search"
                maxlength="100"
                autocomplete="off"
                wire:model.live.debounce.400ms="q"
                placeholder="{{ __($lang.'.search-placeholder') }}"
            >
            @if ($this->mayAskDeka())
                <button type="button" class="sop-btn" style="min-height: 2rem; padding: 0.25rem 0.625rem; font-size: 0.75rem;" x-on:click="ask()">
                    <x-filament::icon icon="heroicon-o-sparkles" />
                    {{ __($lang.'.ask-deka') }}
                </button>
            @endif
        </div>

        @if ($reviewItems !== [] || $yourTraining !== [] || $tracksUrl || $archivedItems !== [])
            {{-- Work waiting for this person, as cards above the list. They
                 used to sit under the spaces in the second sidebar. --}}
            <div class="sop-panels">
                @if ($reviewItems !== [])
                    <div class="sop-card sop-panel sop-panel--attention" data-review>
                        <h2>{{ __('procedures::checks-and-notes.review.title') }}</h2>
                        <ul>
                            @foreach ($reviewItems as $item)
                                <li>
                                    <a class="sop-link" href="{{ $item['url'] }}">{{ $item['title'] }}</a>
                                    <div class="sop-muted" style="font-size: 0.75rem;">{{ $item['reason'] }}</div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($yourTraining !== [])
                    <div class="sop-card sop-panel" data-your-training>
                        <h2>{{ __('procedures::training.library.your-training') }}</h2>
                        <ul>
                            @foreach ($yourTraining as $item)
                                <li>
                                    <div style="font-weight: 600;">{{ $item['name'] }}</div>
                                    <div class="sop-muted" style="font-size: 0.75rem;">
                                        {{ __('procedures::training.library.progress', ['done' => $item['done'], 'total' => $item['total']]) }}
                                    </div>
                                    <div role="progressbar" aria-valuemin="0" aria-valuemax="{{ $item['total'] }}" aria-valuenow="{{ $item['done'] }}" class="sop-progress">
                                        <div style="width: {{ $item['total'] > 0 ? (int) round($item['done'] * 100 / $item['total']) : 0 }}%;"></div>
                                    </div>
                                    @if ($item['next_url'])
                                        <a class="sop-link" style="font-size: 0.8125rem;" href="{{ $item['next_url'] }}">{{ __('procedures::training.library.next', ['title' => $item['next_title']]) }}</a>
                                    @elseif ($item['total'] > 0)
                                        <div class="sop-muted" style="font-size: 0.8125rem;">{{ __('procedures::training.library.finished') }}</div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($tracksUrl)
                    <div class="sop-card sop-panel" data-team-training>
                        <h2>{{ __('procedures::training.library.team-training') }}</h2>
                        @if ($teamTraining !== [])
                            <ul>
                                @foreach ($teamTraining as $item)
                                    <li>
                                        <a class="sop-link" href="{{ $item['url'] }}">{{ $item['name'] }}</a>
                                        <div class="sop-muted" style="font-size: 0.75rem;">{{ trans_choice('procedures::training.library.people', $item['people'], ['count' => $item['people']]) }}</div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <a class="sop-link" style="font-size: 0.8125rem;" href="{{ $tracksUrl }}">{{ __('procedures::training.library.manage') }}</a>
                    </div>
                @endif

                @if ($archivedItems !== [])
                    <div class="sop-card sop-panel" data-archived>
                        <h2>{{ __($lang.'.archived') }}</h2>
                        <ul>
                            @foreach ($archivedItems as $item)
                                <li><a class="sop-link" href="{{ $item['url'] }}">{{ $item['title'] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif

        @if ($listing['tags'] !== [])
            <div class="sop-chips" role="group" aria-label="{{ __($lang.'.tags') }}">
                <button type="button" class="sop-chip-btn" wire:click="$set('tag', null)" aria-pressed="{{ $this->tag === null ? 'true' : 'false' }}">{{ __($lang.'.all-tags') }}</button>
                @foreach ($listing['tags'] as $chip)
                    <button type="button" class="sop-chip-btn" wire:click="toggleTag(@js($chip))" aria-pressed="{{ $this->tag === $chip ? 'true' : 'false' }}">{{ $chip }}</button>
                @endforeach
            </div>
        @endif

        @if ($letters !== [] || $lettersUrl)
            {{-- The company's letters (or agreements and legal) on the
                 matching default space (owner, 2026-12-26). Every value is
                 printed escaped. --}}
            <section class="sop-card sop-list" aria-labelledby="sop-letters-heading" data-space-letters>
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.75rem 1rem 0.25rem;">
                    <h2 id="sop-letters-heading" style="font-weight: 600; font-size: 0.875rem;">{{ __($lang.'.letters.heading') }}</h2>
                    @if ($lettersUrl)
                        <a class="sop-link" style="font-size: 0.8125rem;" href="{{ $lettersUrl }}">{{ __($lang.'.letters.open-all') }}</a>
                    @endif
                </div>
                @forelse ($letters as $letter)
                    <a href="{{ $letter['url'] }}" class="sop-row" wire:key="sop-letter-{{ $letter['id'] }}">
                        <span class="sop-thumb"><x-filament::icon icon="heroicon-o-envelope" /></span>
                        <span class="sop-row__body">
                            <span class="sop-row__title">{{ $letter['title'] }}</span>
                            <span class="sop-row__meta">{{ $letter['meta'] }}</span>
                        </span>
                    </a>
                @empty
                    <p class="sop-muted" style="padding: 0.5rem 1rem 1rem; font-size: 0.8125rem;">{{ __($lang.'.letters.empty') }}</p>
                @endforelse
            </section>
        @endif

        @if ($listing['rows'] !== [] || $letters === [])
        <section class="sop-card sop-list" aria-labelledby="sop-library-heading" wire:loading.class="sop-loading" wire:target="q, tag, chooseSpace, chooseFolder, toggleTag">
            @forelse ($listing['rows'] as $row)
                <a href="{{ $row['url'] }}" class="sop-row" wire:key="sop-row-{{ $row['id'] }}">
                    <span class="sop-thumb">
                        @if ($row['photo'])
                            <img src="{{ $row['photo'] }}" alt="" loading="lazy">
                        @else
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/></svg>
                        @endif
                    </span>
                    <span class="sop-row__body">
                        <span class="sop-row__title">{{ $row['title'] }}</span>
                        <span class="sop-row__meta">{{ $row['meta'] }}</span>
                    </span>
                    @if ($row['tags'] !== [])
                        <span class="sop-row__tags">
                            @foreach ($row['tags'] as $rowTag)
                                <span class="sop-chip">{{ $rowTag }}</span>
                            @endforeach
                        </span>
                    @endif
                    <span class="sop-badge sop-badge--{{ $row['status'] }}">{{ __($lang.'.status.'.$row['status']) }}</span>
                </a>
            @empty
                <div class="sop-empty">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 19.5V5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2.5zM8 7h6"/></svg>
                    @if (trim($this->q) !== '' || $this->tag !== null)
                        <h2>{{ __($lang.'.empty-search.title') }}</h2>
                        <p>{{ __($lang.'.empty-search.body') }}</p>
                    @else
                        <h2>{{ __($lang.'.empty.title') }}</h2>
                        <p>{{ $newUrl ? __($lang.'.empty.body-editor') : __($lang.'.empty.body') }}</p>
                        @if ($newUrl)
                            <a href="{{ $newUrl }}" class="sop-btn sop-btn--primary">{{ __($lang.'.new') }}</a>
                        @endif
                    @endif
                </div>
            @endforelse
        </section>
        @endif

        @if ($listing['more'])
            <p class="sop-note">{{ __($lang.'.more', ['count' => \Systems365\Procedure\Filament\Clusters\Procedures\Pages\Library::SHOWN]) }}</p>
        @endif
    </div>
</x-filament-panels::page>
