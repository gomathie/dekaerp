{{--
    DB-10 refinement (2026-12-13): a group tab opens on its board, as in the
    approved mockup. Its modules' own charts and lists are one click away and
    are rendered only after that click (Overview::$showAll).
--}}
@if ($show)
    <style>
        .ov-more { display: flex; justify-content: center; }
        .ov-more button { display: inline-flex; align-items: center; gap: 0.5rem; min-height: 2.5rem; padding: 0 1.125rem; border: 1px solid rgb(24 24 27 / 0.1); border-radius: 9999px; background: #fff; font-size: 0.8125rem; font-weight: 600; color: rgb(63 63 70); cursor: pointer; }
        .dark .ov-more button { border-color: rgb(255 255 255 / 0.1); background: rgb(24 24 27); color: rgb(212 212 216); }
        @media (hover: hover) { .ov-more button:hover { border-color: var(--primary-500); color: var(--primary-600); } }
        .ov-more button:focus-visible { outline: 2px solid var(--primary-500); outline-offset: 2px; }
        .ov-more svg { width: 1rem; height: 1rem; transition: transform 150ms; }
        .ov-more button[aria-expanded="true"] svg { transform: rotate(180deg); }
        @media (prefers-reduced-motion: reduce) { .ov-more svg { transition: none; } }
    </style>

    <div class="ov-more">
        <button type="button" wire:click="toggleAll" wire:loading.attr="disabled" wire:target="toggleAll" aria-expanded="{{ $showAll ? 'true' : 'false' }}">
            {{ $showAll ? __('invoices::filament/pages/overview.more.hide') : __('invoices::filament/pages/overview.more.show', ['count' => $more]) }}
            <svg aria-hidden="true" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
        </button>
    </div>
@endif
