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
    @endphp

    <div class="sop sop-library">
        <aside class="sop-library__side" aria-label="{{ __($lang.'.spaces') }}">
            @if ($newUrl)
                <a href="{{ $newUrl }}" class="sop-btn sop-btn--primary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    {{ __($lang.'.new') }}
                </a>
            @endif

            <nav class="sop-card sop-tree">
                <div class="sop-eyebrow" style="padding: 0.25rem 0.625rem 0.5rem;">{{ __($lang.'.spaces') }}</div>

                <button type="button" class="sop-tree__item" wire:click="chooseSpace(null)" aria-current="{{ $space ? 'false' : 'true' }}">
                    <x-filament::icon icon="heroicon-o-squares-2x2" />
                    <span class="sop-tree__name">{{ __($lang.'.all') }}</span>
                    <span class="sop-tree__count">{{ $counts['all'] }}</span>
                </button>

                @foreach ($spaces as $item)
                    <button type="button" class="sop-tree__item" wire:click="chooseSpace({{ (int) $item->id }})" aria-current="{{ $space?->id === $item->id && ! $folder ? 'true' : 'false' }}">
                        <x-filament::icon :icon="\Systems365\Procedure\Filament\Clusters\Procedures\Pages\Library::spaceIcon($item->icon)" />
                        <span class="sop-tree__name">{{ $item->name }}</span>
                        <span class="sop-tree__count">{{ $counts['spaces'][$item->id] ?? 0 }}</span>
                    </button>

                    @if ($space?->id === $item->id)
                        @php($tree = $this->folderTree((int) $item->id))

                        @if ($tree !== [])
                            <div class="sop-tree__children">
                                @foreach ($tree as $node)
                                    <button
                                        type="button"
                                        class="sop-tree__item"
                                        wire:click="chooseFolder({{ $node['id'] }})"
                                        aria-current="{{ $folder?->id === $node['id'] ? 'true' : 'false' }}"
                                        style="padding-inline-start: {{ 0.625 + min($node['depth'], 6) * 0.75 }}rem;"
                                    >
                                        <span class="sop-tree__name">{{ $node['name'] }}</span>
                                        <span class="sop-tree__count">{{ $node['count'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    @endif
                @endforeach

                @if ($spaces->isEmpty())
                    <p class="sop-muted" style="margin: 0; padding: 0.375rem 0.625rem; font-size: 0.8125rem;">{{ __($lang.'.no-spaces') }}</p>
                @endif

                @if ($spacesUrl)
                    <div class="sop-tree__foot"><a href="{{ $spacesUrl }}">{{ __($lang.'.manage-spaces') }}</a></div>
                @endif
            </nav>

            @php($reviewItems = $this->reviewItems())
            @if ($reviewItems !== [])
                <div class="sop-card sop-panel" data-review>
                    <h2>{{ __('procedures::checks-and-notes.review.title') }}</h2>
                    <ul style="display: flex; flex-direction: column; gap: 0.5rem;">
                        @foreach ($reviewItems as $item)
                            <li>
                                <a class="sop-link" href="{{ $item['url'] }}">{{ $item['title'] }}</a>
                                <div class="sop-muted" style="font-size: 0.75rem;">{{ $item['reason'] }}</div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php($yourTraining = $this->yourTraining())
            @if ($yourTraining !== [])
                <div class="sop-card sop-panel" data-your-training>
                    <h2>{{ __('procedures::training.library.your-training') }}</h2>
                    <ul style="display: flex; flex-direction: column; gap: 0.625rem;">
                        @foreach ($yourTraining as $item)
                            <li>
                                <div style="font-weight: 600;">{{ $item['name'] }}</div>
                                <div class="sop-muted" style="font-size: 0.75rem;">
                                    {{ __('procedures::training.library.progress', ['done' => $item['done'], 'total' => $item['total']]) }}
                                </div>
                                <div role="progressbar" aria-valuemin="0" aria-valuemax="{{ $item['total'] }}" aria-valuenow="{{ $item['done'] }}" style="height: 0.375rem; border-radius: 9999px; background: rgb(229 231 235); overflow: hidden; margin-block: 0.25rem;">
                                    <div style="height: 100%; width: {{ $item['total'] > 0 ? (int) round($item['done'] * 100 / $item['total']) : 0 }}%; background: rgb(22 163 74);"></div>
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

            @php($teamTraining = $this->teamTraining())
            @php($tracksUrl = $this->tracksUrl())
            @if ($tracksUrl)
                <div class="sop-card sop-panel" data-team-training>
                    <h2>{{ __('procedures::training.library.team-training') }}</h2>
                    @if ($teamTraining !== [])
                        <ul style="display: flex; flex-direction: column; gap: 0.5rem;">
                            @foreach ($teamTraining as $item)
                                <li>
                                    <a class="sop-link" href="{{ $item['url'] }}">{{ $item['name'] }}</a>
                                    <div class="sop-muted" style="font-size: 0.75rem;">{{ trans_choice('procedures::training.library.people', $item['people'], ['count' => $item['people']]) }}</div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="sop-tree__foot"><a href="{{ $tracksUrl }}">{{ __('procedures::training.library.manage') }}</a></div>
                </div>
            @endif
        </aside>

        <section class="sop-library__main" aria-labelledby="sop-library-heading">
            <div style="display: flex; flex-direction: column; gap: 0.375rem;">
                <div class="sop-crumbs">
                    <span>{{ __('procedures::procedures.navigation.title') }}</span>
                    @if ($space)
                        <span aria-hidden="true">›</span><span>{{ $space->name }}</span>
                    @endif
                    @if ($folder)
                        <span aria-hidden="true">›</span><span>{{ $folder->name }}</span>
                    @endif
                </div>
                <h1 id="sop-library-heading" class="sop-title">{{ $heading }}</h1>
                @unless ($space)
                    <p class="sop-lead">{{ __($lang.'.lead') }}</p>
                @endunless
            </div>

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

            @if ($listing['tags'] !== [])
                <div class="sop-chips" role="group" aria-label="{{ __($lang.'.tags') }}">
                    <button type="button" class="sop-chip-btn" wire:click="$set('tag', null)" aria-pressed="{{ $this->tag === null ? 'true' : 'false' }}">{{ __($lang.'.all-tags') }}</button>
                    @foreach ($listing['tags'] as $chip)
                        <button type="button" class="sop-chip-btn" wire:click="toggleTag(@js($chip))" aria-pressed="{{ $this->tag === $chip ? 'true' : 'false' }}">{{ $chip }}</button>
                    @endforeach
                </div>
            @endif

            <div class="sop-card sop-list" wire:loading.class="sop-loading" wire:target="q, tag, chooseSpace, chooseFolder, toggleTag">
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
            </div>

            @if ($listing['more'])
                <p class="sop-note">{{ __($lang.'.more', ['count' => \Systems365\Procedure\Filament\Clusters\Procedures\Pages\Library::SHOWN]) }}</p>
            @endif
        </section>
    </div>
</x-filament-panels::page>
