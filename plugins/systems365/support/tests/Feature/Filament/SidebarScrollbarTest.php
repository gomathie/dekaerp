<?php

/**
 * TRACE365 via the owner, 2026-12-16: "bring back the scroll on the
 * sidebar". Every scrollbar in the panel stays hidden (user, 2026-11-15)
 * except the sidebars', which show a thin bar so a long menu shows that it
 * scrolls.
 */
it('shows a thin scrollbar on the sidebars and keeps every other scrollbar hidden', function () {
    $css = view('filament.components.hidden-scrollbars')->render();

    expect($css)
        ->toContain('scrollbar-width: none;')
        ->toContain('*::-webkit-scrollbar')
        ->toMatch('/\.fi-sidebar-nav,\s*\.module-sidebar-nav\s*\{\s*scrollbar-width: thin;/')
        ->toMatch('/\.fi-sidebar-nav::-webkit-scrollbar,\s*\.module-sidebar-nav::-webkit-scrollbar\s*\{\s*display: block;/');

    $topbar = file_get_contents(base_path('resources/views/vendor/filament-panels/livewire/topbar.blade.php'));

    expect($topbar)->not->toMatch('/\.fi-sidebar-nav\s*\{\s*scrollbar-width: none;/');
});
