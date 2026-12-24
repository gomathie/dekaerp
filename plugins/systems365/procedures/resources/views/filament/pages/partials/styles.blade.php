{{-- Procedures screens (plan 12 Task 5, approved mockup). Scoped styles:
     this plugin's views are not scanned into the compiled theme, so utility
     classes would not exist. Colours follow the mockup (amber accent on warm
     greys) and Filament's grey scale for dark mode. --}}
<style>
    .sop { --sop-accent: #b45309; --sop-accent-strong: #92400e; --sop-accent-soft: #fef3c7; --sop-ink: var(--gray-950); --sop-muted: var(--gray-600); --sop-line: var(--gray-200); --sop-card: #fff; --sop-soft: var(--gray-50); color: var(--sop-ink); }
    .dark .sop { --sop-accent: #f59e0b; --sop-accent-strong: #fbbf24; --sop-accent-soft: rgb(245 158 11 / 0.14); --sop-ink: #fff; --sop-muted: var(--gray-400); --sop-line: rgb(255 255 255 / 0.1); --sop-card: var(--gray-900); --sop-soft: rgb(255 255 255 / 0.04); }

    .sop a { text-decoration: none; }
    .sop-card { background: var(--sop-card); border: 1px solid var(--sop-line); border-radius: 0.875rem; }
    .sop-eyebrow { font-size: 0.6875rem; letter-spacing: 0.08em; text-transform: uppercase; color: var(--sop-muted); font-weight: 600; }
    .sop-muted { color: var(--sop-muted); }
    .sop-chip { display: inline-flex; align-items: center; font-size: 0.75rem; line-height: 1rem; background: var(--sop-soft); color: var(--sop-ink); border: 1px solid var(--sop-line); border-radius: 999px; padding: 0.25rem 0.625rem; white-space: nowrap; }
    .sop-badge { display: inline-flex; align-items: center; font-size: 0.75rem; line-height: 1rem; border-radius: 999px; padding: 0.25rem 0.625rem; white-space: nowrap; font-weight: 500; }
    .sop-badge--checked { color: #166534; background: #dcfce7; }
    .sop-badge--due-soon { color: #92400e; background: #fef3c7; }
    .sop-badge--overdue { color: #9a3412; background: #ffedd5; font-weight: 600; }
    .sop-badge--draft, .sop-badge--archived { color: var(--gray-700); background: var(--gray-100); }
    .dark .sop-badge--checked { color: #86efac; background: rgb(34 197 94 / 0.15); }
    .dark .sop-badge--due-soon, .dark .sop-badge--overdue { color: #fcd34d; background: rgb(245 158 11 / 0.15); }
    .dark .sop-badge--draft, .dark .sop-badge--archived { color: var(--gray-300); background: rgb(255 255 255 / 0.08); }

    .sop-btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; min-height: 2.5rem; padding: 0.5rem 0.875rem; border-radius: 0.625rem; font-size: 0.875rem; font-weight: 500; border: 1px solid var(--sop-line); background: var(--sop-card); color: var(--sop-ink); cursor: pointer; }
    .sop-btn:hover { background: var(--sop-soft); }
    .sop-btn:focus-visible, .sop-row:focus-visible, .sop-chip-btn:focus-visible { outline: 2px solid var(--sop-accent); outline-offset: 2px; }
    .sop-btn--primary { background: var(--sop-accent); border-color: var(--sop-accent); color: #fff; font-weight: 600; }
    .sop-btn--primary:hover { background: var(--sop-accent-strong); border-color: var(--sop-accent-strong); }
    .dark .sop-btn--primary { color: var(--gray-950); }
    .sop-btn[disabled] { opacity: 0.45; cursor: not-allowed; }
    .sop-btn svg { width: 1rem; height: 1rem; flex: none; }

    /* Library */
    /* One sidebar only (user, 2026-12-24): the spaces run across the top as
       a bar that swipes sideways on a phone; folders below it as chips. */
    .sop-library { display: flex; flex-direction: column; gap: 1.125rem; min-width: 0; }
    .sop-library__head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; }
    .sop-library__titles { display: flex; flex-direction: column; gap: 0.375rem; min-width: 0; flex: 1 1 20rem; }
    .sop-library__tools { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .sop-crumb-btn { background: none; border: 0; padding: 0; color: inherit; font: inherit; cursor: pointer; }
    .sop-crumb-btn:hover { color: var(--sop-accent); }
    .sop-crumb-btn:focus-visible, .sop-space:focus-visible { outline: 2px solid var(--sop-accent); outline-offset: 2px; }
    .sop-spacebar { display: flex; gap: 0.5rem; overflow-x: auto; padding: 0.25rem 0.125rem 0.5rem; scroll-snap-type: x proximity; scrollbar-width: thin; border-bottom: 1px solid var(--sop-line); }
    .sop-space { flex: none; scroll-snap-align: start; display: inline-flex; align-items: center; gap: 0.5rem; min-height: 2.75rem; padding: 0.375rem 0.875rem 0.375rem 0.5rem; border-radius: 0.75rem; border: 1px solid var(--sop-line); background: var(--sop-card); color: var(--sop-ink); font-size: 0.875rem; font-weight: 500; cursor: pointer; transition: border-color .15s, background .15s, box-shadow .15s; }
    .sop-space:hover { border-color: var(--sop-accent); }
    .sop-space[aria-current="true"] { background: var(--sop-accent-soft); border-color: var(--sop-accent); color: var(--sop-accent-strong); font-weight: 600; box-shadow: 0 1px 0 var(--sop-accent); }
    .sop-space__icon { display: inline-grid; place-items: center; width: 1.75rem; height: 1.75rem; border-radius: 0.5rem; background: var(--sop-soft); color: var(--sop-accent); }
    .sop-space[aria-current="true"] .sop-space__icon { background: var(--sop-card); }
    .sop-space__icon svg { width: 1rem; height: 1rem; }
    .sop-space__name { white-space: nowrap; }
    .sop-space__count { font-size: 0.75rem; color: var(--sop-muted); font-variant-numeric: tabular-nums; background: var(--sop-soft); border-radius: 999px; padding: 0.0625rem 0.4375rem; }
    .sop-spacebar__empty { margin: 0; align-self: center; font-size: 0.8125rem; }
    .sop-folder-chip { display: inline-flex; align-items: center; gap: 0.375rem; }
    .sop-folder-chip svg { width: 0.9375rem; height: 0.9375rem; color: var(--sop-accent); }
    .sop-progress { height: 0.375rem; border-radius: 9999px; background: var(--sop-line); overflow: hidden; margin-block: 0.25rem; }
    .sop-progress > div { height: 100%; background: rgb(22 163 74); }
    .sop-panel--attention { border-color: var(--sop-accent); }
    .sop-link { color: var(--sop-accent); font-weight: 600; }
    .sop-link:hover { color: var(--sop-accent-strong); }
    .sop-crumbs { font-size: 0.8125rem; color: var(--sop-muted); display: flex; flex-wrap: wrap; gap: 0.375rem; }
    .sop-title { margin: 0; font-size: 1.875rem; line-height: 1.2; font-weight: 700; letter-spacing: -0.01em; overflow-wrap: anywhere; }
    .sop-lead { margin: 0; color: var(--sop-muted); font-size: 0.9375rem; max-width: 40rem; }
    .sop-search { display: flex; align-items: center; gap: 0.625rem; padding: 0.625rem 0.75rem 0.625rem 1rem; }
    .sop-search:focus-within { border-color: var(--sop-accent); box-shadow: 0 0 0 3px var(--sop-accent-soft); }
    .sop-search input { border: 0; outline: 0; font: inherit; font-size: 0.9375rem; flex: 1; min-width: 0; background: transparent; color: var(--sop-ink); padding: 0.25rem 0; box-shadow: none; }
    .sop-search input:focus { box-shadow: none; }
    .sop-search svg { width: 1.125rem; height: 1.125rem; color: var(--sop-muted); flex: none; }
    .sop-chips { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .sop-chip-btn { min-height: 2.25rem; padding: 0.375rem 0.875rem; border-radius: 999px; font-size: 0.8125rem; cursor: pointer; border: 1px solid var(--sop-line); background: var(--sop-card); color: var(--sop-ink); }
    .sop-chip-btn[aria-pressed="true"] { background: var(--sop-accent); border-color: var(--sop-accent); color: #fff; font-weight: 600; }
    .dark .sop-chip-btn[aria-pressed="true"] { color: var(--gray-950); }
    .sop-list { overflow: hidden; display: flex; flex-direction: column; }
    .sop-row { display: flex; flex-wrap: wrap; align-items: center; gap: 1rem; padding: 1rem 1.25rem; border-bottom: 1px solid var(--sop-line); color: var(--sop-ink); }
    .sop-row:last-child { border-bottom: 0; }
    .sop-row:hover { background: var(--sop-soft); }
    .sop-thumb { width: 4rem; height: 3rem; border-radius: 0.5rem; background: var(--sop-soft); border: 1px solid var(--sop-line); display: flex; align-items: center; justify-content: center; flex: none; overflow: hidden; color: var(--gray-400); }
    .sop-thumb img { width: 100%; height: 100%; object-fit: cover; }
    .sop-thumb svg { width: 1.5rem; height: 1.5rem; }
    .sop-table-wrap { overflow-x: auto; margin: 0.5rem 0; border: 1px solid rgb(0 0 0 / 0.08); border-radius: 0.5rem; }
    .sop-table { width: 100%; border-collapse: collapse; font-size: 0.875rem; font-variant-numeric: tabular-nums; }
    .sop-table th, .sop-table td { padding: 0.5rem 0.75rem; text-align: left; vertical-align: top; border-bottom: 1px solid rgb(0 0 0 / 0.06); }
    .sop-table th { font-weight: 600; background: rgb(0 0 0 / 0.03); white-space: nowrap; }
    .sop-table tbody tr:last-child td { border-bottom: 0; }
    .dark .sop-table-wrap { border-color: rgb(255 255 255 / 0.1); }
    .dark .sop-table th { background: rgb(255 255 255 / 0.05); }
    .dark .sop-table th, .dark .sop-table td { border-bottom-color: rgb(255 255 255 / 0.08); }
    .sop-row__body { flex: 1 1 16rem; min-width: 0; display: flex; flex-direction: column; gap: 0.25rem; }
    .sop-row__title { font-weight: 600; font-size: 0.9375rem; overflow-wrap: anywhere; }
    .sop-row__meta { font-size: 0.8125rem; color: var(--sop-muted); }
    .sop-row__tags { display: flex; gap: 0.375rem; flex-wrap: wrap; }
    .sop-empty { padding: 2.5rem 1.5rem; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 0.625rem; }
    .sop-empty svg { width: 2.5rem; height: 2.5rem; color: var(--gray-400); }
    .sop-empty h2 { margin: 0; font-size: 1rem; font-weight: 600; }
    .sop-empty p { margin: 0; font-size: 0.875rem; color: var(--sop-muted); max-width: 28rem; }
    .sop-loading { opacity: 0.6; transition: opacity 0.15s; }
    .sop-note { font-size: 0.8125rem; color: var(--sop-muted); text-align: center; margin: 0; }

    /* Read page */
    .sop-read { display: flex; flex-direction: column; gap: 1.5rem; }
    .sop-read__bar { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; }
    .sop-read__bar .sop-crumbs { flex: 1 1 14rem; }
    .sop-read__actions { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .sop-read__cols { display: flex; flex-wrap: wrap; gap: 2rem; align-items: flex-start; }
    .sop-read__main { flex: 999 1 30rem; min-width: 0; display: flex; flex-direction: column; gap: 1.5rem; }
    .sop-read__aside { flex: 1 1 17rem; max-width: 21rem; display: flex; flex-direction: column; gap: 1.125rem; }
    .sop-banner { display: flex; gap: 0.75rem; align-items: flex-start; border-radius: 0.75rem; padding: 0.875rem 1rem; font-size: 0.875rem; line-height: 1.5; }
    .sop-banner svg { width: 1.25rem; height: 1.25rem; flex: none; margin-top: 0.0625rem; }
    .sop-banner--draft { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; }
    .sop-banner--safety { background: #fff7ed; border: 1px solid #fed7aa; color: #7c2d12; }
    .dark .sop-banner--draft { background: rgb(59 130 246 / 0.12); border-color: rgb(59 130 246 / 0.35); color: #bfdbfe; }
    .dark .sop-banner--safety { background: rgb(249 115 22 / 0.12); border-color: rgb(249 115 22 / 0.35); color: #fed7aa; }
    .sop-banner__text { white-space: pre-line; overflow-wrap: anywhere; }
    .sop-h1 { margin: 0; font-size: 2.125rem; line-height: 1.15; font-weight: 700; letter-spacing: -0.015em; max-width: 48rem; overflow-wrap: anywhere; }
    .sop-summary { margin: 0; font-size: 1rem; line-height: 1.55; color: var(--sop-muted); max-width: 42rem; white-space: pre-line; overflow-wrap: anywhere; }
    .sop-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); gap: 0.75rem; }
    .sop-fact { padding: 0.875rem 1rem; }
    .sop-fact__label { font-size: 0.75rem; color: var(--sop-muted); }
    .sop-fact__value { font-weight: 600; margin-top: 0.25rem; }
    .sop-panels { display: grid; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); gap: 1rem; }
    .sop-panel { padding: 1.125rem 1.25rem; display: flex; flex-direction: column; gap: 0.625rem; min-width: 0; }
    .sop-panel h2 { margin: 0; font-size: 0.875rem; font-weight: 600; }
    .sop-panel__text { font-size: 0.875rem; line-height: 1.6; white-space: pre-line; overflow-wrap: anywhere; }
    .sop-panel ul { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 0.375rem; font-size: 0.875rem; }
    .sop-step { padding: 1.375rem; display: flex; flex-direction: column; gap: 1rem; scroll-margin-top: 5rem; }
    .sop-step__head { display: flex; align-items: center; gap: 0.875rem; }
    .sop-step__num { width: 2.25rem; height: 2.25rem; border-radius: 999px; background: var(--gray-900); color: #fbbf24; display: flex; align-items: center; justify-content: center; font-weight: 700; flex: none; }
    .dark .sop-step__num { background: #fbbf24; color: var(--gray-950); }
    .sop-step__title { margin: 0; font-size: 1.125rem; font-weight: 600; flex: 1; overflow-wrap: anywhere; }
    .sop-photos { display: grid; grid-template-columns: repeat(auto-fill, minmax(12.5rem, 1fr)); gap: 0.75rem; }
    .sop-photo { margin: 0; display: flex; flex-direction: column; gap: 0.375rem; }
    .sop-photo a { display: block; border-radius: 0.75rem; overflow: hidden; background: var(--sop-soft); border: 1px solid var(--sop-line); aspect-ratio: 4 / 3; }
    .sop-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .sop-photo figcaption { font-size: 0.8125rem; color: var(--sop-muted); overflow-wrap: anywhere; }
    .sop-lines { margin: 0; padding-inline-start: 1.25rem; display: flex; flex-direction: column; gap: 0.375rem; font-size: 0.9375rem; line-height: 1.55; list-style: disc; overflow-wrap: anywhere; }
    .sop-command { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; background: #1f2328; border-radius: 0.75rem; padding: 0.75rem 0.875rem; }
    .sop-command code { font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 0.875rem; color: #fde68a; flex: 1 1 16rem; min-width: 0; overflow-x: auto; white-space: pre; background: transparent; padding: 0; }
    .sop-command button { min-height: 2.25rem; padding: 0.375rem 0.75rem; border-radius: 0.5rem; border: 1px solid #57534e; background: #2b3036; color: #f5f5f4; font-size: 0.8125rem; cursor: pointer; }
    .sop-command button:focus-visible { outline: 2px solid #fbbf24; outline-offset: 2px; }
    .sop-toc a { color: var(--sop-ink); font-size: 0.875rem; overflow-wrap: anywhere; }
    .sop-toc a:hover { color: var(--sop-accent); }
    .sop-history { display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.8125rem; line-height: 1.5; }
    .sop-history__row { display: flex; gap: 0.5rem; align-items: baseline; justify-content: space-between; flex-wrap: wrap; }
    .sop-history__note { color: var(--sop-muted); overflow-wrap: anywhere; }

    /* Step by step (mockup screen 3) */
    .sop-sbs { max-width: 40rem; margin: 0 auto; width: 100%; display: flex; flex-direction: column; gap: 1rem; }
    .sop-sbs__top { display: flex; align-items: center; gap: 0.625rem; }
    .sop-sbs__context { flex: 1; min-width: 0; font-size: 0.8125rem; line-height: 1.3; color: var(--sop-muted); overflow-wrap: anywhere; }
    .sop-sbs__context b { color: var(--sop-ink); }
    .sop-dots { display: flex; gap: 0.25rem; }
    .sop-dots span { flex: 1; height: 0.3125rem; border-radius: 999px; background: var(--sop-line); }
    .sop-dots span[data-done="true"] { background: var(--sop-accent); }
    .sop-sbs__head { display: flex; align-items: center; gap: 0.75rem; }
    .sop-sbs__title { margin: 0; font-size: 1.3125rem; line-height: 1.25; font-weight: 700; overflow-wrap: anywhere; }
    .sop-sbs .sop-photos { grid-template-columns: 1fr; }
    .sop-sbs .sop-lines { font-size: 1rem; gap: 0.5rem; }
    .sop-sbs__nav { position: sticky; bottom: 0; display: flex; gap: 0.625rem; padding: 0.875rem 0 1rem; background: linear-gradient(to top, var(--gray-50) 75%, transparent); }
    .dark .sop-sbs__nav { background: linear-gradient(to top, var(--gray-950) 75%, transparent); }
    .sop-sbs__nav .sop-btn { min-height: 3.125rem; font-size: 0.9375rem; }
    .sop-sbs__nav .sop-btn:first-child { flex: 1; }
    .sop-sbs__nav .sop-btn:last-child { flex: 2; }

    @media (max-width: 639px) {
        .sop-h1 { font-size: 1.625rem; }
        .sop-title { font-size: 1.5rem; }
        .sop-read__aside { max-width: none; }

        /* Library on a phone: the space bar swipes sideways (U164: every
           space stacked above the search box was too far to scroll). */
        .sop-row__body { flex-basis: 10rem; }
        .sop-library__tools { width: 100%; }
        .sop-library__tools .sop-btn { flex: 1; }
        .sop-space { min-height: 2.5rem; }
    }

    @media (prefers-reduced-motion: reduce) {
        .sop * { transition: none !important; scroll-behavior: auto !important; }
    }

    /* Print (D-SOP-11): the read page itself, without the panel around it. */
    @media print {
        /* DEKA's own module menu (.module-sidebar, topbar override) and the
           room the layout keeps for it were missing: a printout carried the
           whole menu down the left (HiTrace, 2026-12-23). */
        .fi-sidebar, .fi-topbar, .fi-topbar-ctn, .module-sidebar, .fi-header, .fi-page-sub-navigation-tabs, .fi-page-sub-navigation-select, .fi-sidebar-close-overlay, .sop-no-print, .sop-read__aside, .sop-sbs__nav, .sop-banner--draft, [data-state-banner] { display: none !important; }
        html, body, .fi-layout, .fi-body { background: #fff !important; }
        html body .fi-layout, html.module-sidebar-ready body .fi-layout, html.module-sidebar-ready.module-sidebar-collapsed body .fi-layout { padding: 0 !important; padding-inline-start: 0 !important; }
        .fi-main, .fi-page, .fi-main-ctn { padding: 0 !important; margin: 0 !important; max-width: none !important; }
        .sop-card { box-shadow: none !important; }
        @page { margin: 14mm; }
        .sop, .dark .sop { --sop-card: #fff; --sop-ink: #000; --sop-muted: #333; --sop-line: #ccc; color: #000; }
        .sop-read__main { flex-basis: 100%; }
        /* A step may run onto the next page: kept whole, one step with a tall
           photo pushed to page 2 and left most of page 1 empty (HiTrace,
           2026-12-24). Only its heading stays with what follows. */
        .sop-step { break-inside: auto; page-break-inside: auto; border: 0 !important; border-top: 1px solid #ccc !important; border-radius: 0 !important; padding: 4mm 0 0 !important; margin-top: 4mm; }
        .sop-step__head { break-after: avoid; page-break-after: avoid; }
        .sop-step__num { background: #000 !important; color: #fff !important; }
        /* The facts are one quiet line on paper, not three large boxes. */
        .sop-facts { display: flex !important; flex-wrap: wrap; gap: 0 6mm; margin-bottom: 2mm; }
        .sop-fact { border: 0 !important; padding: 0 !important; display: flex; gap: 1.5mm; align-items: baseline; }
        .sop-fact__label { font-size: 9pt; color: #555; }
        .sop-fact__label::after { content: ":"; }
        .sop-fact__value { font-size: 10pt; font-weight: 600; }
        .sop-title { font-size: 18pt !important; }
        .sop-photos { display: flex; flex-wrap: wrap; gap: 3mm; }
        .sop-photo { width: auto; max-width: 48%; break-inside: avoid; page-break-inside: avoid; }
        .sop-photo a { aspect-ratio: auto !important; background: none !important; border: 0 !important; border-radius: 0 !important; }
        /* On paper a photo is shown whole: the screen's cover-crop cut the
           edges off screenshots of commands. No grey frame around it. */
        .sop-photo img, .sop-photos img { object-fit: contain !important; width: auto !important; max-width: 100% !important; height: auto !important; max-height: 85mm; border: 1px solid #ddd; }
        .sop-command { background: #fff; border: 1px solid #999; }
        .sop-command code { color: #000; white-space: pre-wrap; }
        .sop-command button { display: none; }
    }
</style>
