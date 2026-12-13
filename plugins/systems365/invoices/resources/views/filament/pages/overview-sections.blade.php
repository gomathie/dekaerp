@if ($show)
    {{--
        The Overview tabs as a full-width bar of wide tabs, each naming its
        modules with their colour dot (DB-10, approved mockup; refined
        2026-12-13 after production still showed the old narrow tabs).
        On a phone the bar scrolls sideways; the fade shows only on the side
        that still has hidden tabs (UX finding, 2026-11-12).
    --}}
    <style>
        .ovt { position: relative; }
        .ovt__bar { display: flex; gap: 0.25rem; padding: 0.3125rem; border-radius: 1rem; background: rgb(24 24 27 / 0.055); overflow-x: auto; scrollbar-width: none; }
        .dark .ovt__bar { background: rgb(255 255 255 / 0.05); }
        .ovt__bar::-webkit-scrollbar { display: none; }
        .ovt[data-fade~="end"] .ovt__bar { mask-image: linear-gradient(to right, #000 calc(100% - 2.5rem), transparent); }
        .ovt[data-fade~="start"] .ovt__bar { mask-image: linear-gradient(to left, #000 calc(100% - 2.5rem), transparent); }
        .ovt[data-fade~="start"][data-fade~="end"] .ovt__bar { mask-image: linear-gradient(to right, transparent, #000 2.5rem, #000 calc(100% - 2.5rem), transparent); }
        .ovt__tab { display: flex; flex: 1 0 11rem; flex-direction: column; justify-content: center; gap: 0.3125rem; min-height: 4rem; padding: 0.625rem 1rem; border: 0; border-radius: 0.75rem; background: transparent; color: inherit; text-align: left; cursor: pointer; }
        .ovt__tab--all { flex: 0 0 auto; min-width: 7rem; }
        .ovt__tab[aria-selected="true"] { background: #fff; box-shadow: 0 1px 2px rgb(15 23 42 / 0.06), 0 4px 12px rgb(15 23 42 / 0.06); }
        .dark .ovt__tab[aria-selected="true"] { background: rgb(39 39 42); box-shadow: none; }
        @media (hover: hover) { .ovt__tab[aria-selected="false"]:hover { background: rgb(255 255 255 / 0.55); } .dark .ovt__tab[aria-selected="false"]:hover { background: rgb(255 255 255 / 0.04); } }
        .ovt__tab:focus-visible { outline: 2px solid var(--primary-500); outline-offset: 2px; }
        .ovt__label { font-size: 0.9375rem; font-weight: 700; letter-spacing: -0.01em; white-space: nowrap; }
        .ovt__tab[aria-selected="false"] .ovt__label { color: rgb(82 82 91); }
        .dark .ovt__tab[aria-selected="false"] .ovt__label { color: rgb(161 161 170); }
        .ovt__mods { display: flex; flex-wrap: wrap; gap: 0.25rem 0.625rem; }
        .ovt__mod { display: inline-flex; align-items: center; gap: 0.3125rem; font-size: 0.71875rem; color: rgb(113 113 122); white-space: nowrap; }
        .dark .ovt__mod { color: rgb(161 161 170); }
        .ovt__mod i { width: 0.375rem; height: 0.375rem; border-radius: 9999px; background: var(--ovt-dot); }
    </style>

    <div
        class="ovt"
        x-data="{ fade: '' }"
        x-init="
            const row = $el.querySelector('.ovt__bar');
            const update = () => {
                const max = row.scrollWidth - row.clientWidth;
                fade = [row.scrollLeft > 4 ? 'start' : '', row.scrollLeft < max - 4 ? 'end' : ''].join(' ').trim();
            };
            row.addEventListener('scroll', update, { passive: true });
            new ResizeObserver(update).observe(row);
            row.querySelector('[aria-selected=true]')?.scrollIntoView({ block: 'nearest', inline: 'center' });
            update();
        "
        :data-fade="fade"
    >
        <div class="ovt__bar" role="tablist" aria-label="{{ __('invoices::filament/pages/overview.filters.sections') }}">
            <button
                type="button"
                role="tab"
                class="ovt__tab ovt__tab--all"
                aria-selected="{{ $active === null ? 'true' : 'false' }}"
                wire:click="selectGroup()"
            >
                <span class="ovt__label">{{ __('invoices::filament/pages/overview.filters.all-sections') }}</span>
            </button>

            @foreach ($groups as $key => $group)
                <button
                    type="button"
                    role="tab"
                    class="ovt__tab"
                    aria-selected="{{ $active === $key ? 'true' : 'false' }}"
                    wire:click="selectGroup('{{ $key }}')"
                >
                    <span class="ovt__label">{{ $group['label'] }}</span>
                    <span class="ovt__mods">
                        @foreach ($group['modules'] as $module)
                            <span class="ovt__mod" style="--ovt-dot: {{ $module['colour'] }}"><i aria-hidden="true"></i>{{ $module['label'] }}</span>
                        @endforeach
                    </span>
                </button>
            @endforeach
        </div>
    </div>
@endif
