{{--
    Hide scrollbars everywhere in the panel (user, 2026-11-15: bars on some
    pages and on the far right looked untidy). Scrolling still works by wheel,
    touch, trackpad and keyboard; only the bar is not drawn. Lives in the
    head so it needs no CSS rebuild.
--}}
<style>
    html, body, * {
        scrollbar-width: none;
        -ms-overflow-style: none;
    }

    html::-webkit-scrollbar,
    body::-webkit-scrollbar,
    *::-webkit-scrollbar {
        display: none;
        width: 0;
        height: 0;
    }

    /* Except the sidebars (TRACE365 via the owner, 2026-12-16: "bring back
       the scroll on the sidebar"): a long menu gave no sign that it scrolls.
       A thin, quiet bar there only; every other bar stays hidden. */
    .fi-sidebar-nav,
    .module-sidebar-nav {
        scrollbar-width: thin;
        scrollbar-color: rgb(156 163 175 / 0.6) transparent;
    }

    .fi-sidebar-nav::-webkit-scrollbar,
    .module-sidebar-nav::-webkit-scrollbar {
        display: block;
        width: 6px;
        height: 6px;
    }

    .fi-sidebar-nav::-webkit-scrollbar-thumb,
    .module-sidebar-nav::-webkit-scrollbar-thumb {
        background-color: rgb(156 163 175 / 0.6);
        border-radius: 9999px;
    }

    .fi-sidebar-nav::-webkit-scrollbar-track,
    .module-sidebar-nav::-webkit-scrollbar-track {
        background: transparent;
    }
</style>
