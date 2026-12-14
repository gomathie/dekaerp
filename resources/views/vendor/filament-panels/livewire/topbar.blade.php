<div class="fi-topbar-ctn">
    @php
        $navigation = filament()->getNavigation();
        $isRtl = __('filament-panels::layout.direction') === 'rtl';
        $isSidebarCollapsibleOnDesktop = filament()->isSidebarCollapsibleOnDesktop();
        $isSidebarFullyCollapsibleOnDesktop = filament()->isSidebarFullyCollapsibleOnDesktop();
        $hasTopNavigation = filament()->hasTopNavigation();
        $hasNavigation = filament()->hasNavigation();
        $hasTenancy = filament()->hasTenancy();
        $isAdminPanel = filament()->getCurrentPanel()->getId() === 'admin';
    @endphp

    <nav class="fi-topbar">
        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::TOPBAR_START) }}

        @if ($hasNavigation)
            <x-filament::icon-button
                color="gray"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedBars3"
                :icon-alias="\Filament\View\PanelsIconAlias::TOPBAR_OPEN_SIDEBAR_BUTTON"
                icon-size="lg"
                :label="__('filament-panels::layout.actions.sidebar.expand.label')"
                x-cloak
                x-data="{}"
                x-on:click="$store.sidebar.open()"
                x-show="! $store.sidebar.isOpen"
                class="fi-topbar-open-sidebar-btn"
            />

            <x-filament::icon-button
                color="gray"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark"
                :icon-alias="\Filament\View\PanelsIconAlias::TOPBAR_CLOSE_SIDEBAR_BUTTON"
                icon-size="lg"
                :label="__('filament-panels::layout.actions.sidebar.collapse.label')"
                x-cloak
                x-data="{}"
                x-on:click="$store.sidebar.close()"
                x-show="$store.sidebar.isOpen"
                class="fi-topbar-close-sidebar-btn"
            />

            @if ($isAdminPanel)
                {{-- Module menu trigger: toggles sidebar collapse on desktop/tablet, opens the drawer on mobile --}}
                <x-filament::icon-button
                    icon="icon-menu"
                    color="gray"
                    x-data="{}"
                    x-on:click="$store.moduleSidebar.primaryToggle()"
                    :label="__('filament-panels::layout.actions.sidebar.expand.label')"
                    class="fi-topbar-module-sidebar-toggle"
                />

                {{-- Phones (2026-11-10, mobile plan P2): one labelled 44px Menu
                     button replaces the two unlabelled 24px icons. It opens the
                     module drawer, which also lists this module's pages. --}}
                <button
                    type="button"
                    x-data="{}"
                    x-on:click="$store.moduleSidebar.primaryToggle()"
                    class="module-mobile-menu-btn"
                    aria-label="{{ __('admin.mobile-menu.menu') }}"
                >
                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedBars3" class="module-mobile-menu-icon" />
                    <span>{{ __('admin.mobile-menu.menu') }}</span>
                </button>
            @endif
        @endif

        <div class="fi-topbar-start" style="margin-right: 0">
            @if ($isSidebarCollapsibleOnDesktop)
                <x-filament::icon-button
                    color="gray"
                    :icon="$isRtl ? \Filament\Support\Icons\Heroicon::OutlinedChevronLeft : \Filament\Support\Icons\Heroicon::OutlinedChevronRight"
                    :icon-alias="
                        $isRtl
                            ? [
                                \Filament\View\PanelsIconAlias::SIDEBAR_EXPAND_BUTTON_RTL,
                                \Filament\View\PanelsIconAlias::SIDEBAR_EXPAND_BUTTON,
                            ]
                            : \Filament\View\PanelsIconAlias::SIDEBAR_EXPAND_BUTTON
                    "
                    icon-size="lg"
                    :label="__('filament-panels::layout.actions.sidebar.expand.label')"
                    x-cloak
                    x-data="{}"
                    x-on:click="$store.sidebar.open()"
                    x-show="! $store.sidebar.isOpen"
                    class="fi-topbar-open-collapse-sidebar-btn"
                />
            @endif

            @if ($isSidebarCollapsibleOnDesktop || $isSidebarFullyCollapsibleOnDesktop)
                <x-filament::icon-button
                    color="gray"
                    :icon="$isRtl ? \Filament\Support\Icons\Heroicon::OutlinedChevronRight : \Filament\Support\Icons\Heroicon::OutlinedChevronLeft"
                    :icon-alias="
                        $isRtl
                            ? [
                                \Filament\View\PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON_RTL,
                                \Filament\View\PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON,
                            ]
                            : \Filament\View\PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON
                    "
                    icon-size="lg"
                    :label="__('filament-panels::layout.actions.sidebar.collapse.label')"
                    x-cloak
                    x-data="{}"
                    x-on:click="$store.sidebar.close()"
                    x-show="$store.sidebar.isOpen"
                    class="fi-topbar-close-collapse-sidebar-btn"
                />
            @endif

            {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::TOPBAR_LOGO_BEFORE) }}

            @if ($homeUrl = filament()->getHomeUrl())
                <a {{ \Filament\Support\generate_href_html($homeUrl) }}>
                    <x-filament-panels::logo />
                </a>
            @else
                <x-filament-panels::logo />
            @endif

            {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::TOPBAR_LOGO_AFTER) }}
        </div>

        @if ($hasTopNavigation || (! $hasNavigation))
            @if ($hasTenancy && filament()->hasTenantMenu())
                <x-filament-panels::tenant-menu />
            @endif

            @if ($hasNavigation)
                <ul class="fi-topbar-nav-groups">
                    @foreach ($navigation as $group)
                        @php
                            $groupLabel = $group->getLabel();
                            $groupExtraTopbarAttributeBag = $group->getExtraTopbarAttributeBag();
                            $isGroupActive = $group->isActive();
                            $groupIcon = $group->getIcon();

                            if ($isAdminPanel && ! $isGroupActive) {
                                continue;
                            }
                        @endphp

                        @if ($groupLabel)
                            @if ($isAdminPanel)
                                {{-- Admin panel: show active group name as a plain bold heading --}}
                                <li class="fi-topbar-item">
                                    <span class="px-3 py-2 text-xl font-bold">
                                        <a {{ \Filament\Support\generate_href_html($group->getItems()->first()->getUrl()) }}>
                                            {{ $groupLabel }}
                                        </a>
                                    </span>
                                </li>

                                @foreach ($group->getItems() as $item)
                                    @php
                                        // A tab that repeats the heading ("Settings" under "Settings")
                                        // is the page the heading already opens. TRACE365 read it as a
                                        // second Settings menu (user, 2026-11-30); the heading is enough.
                                        if ($item->getLabel() === $groupLabel) {
                                            continue;
                                        }

                                        $isItemActive = $item->isActive();
                                        $itemActiveIcon = $item->getActiveIcon();
                                        $itemBadge = $item->getBadge();
                                        $itemBadgeColor = $item->getBadgeColor();
                                        $itemBadgeTooltip = $item->getBadgeTooltip();
                                        $itemIcon = $item->getIcon();
                                        $shouldItemOpenUrlInNewTab = $item->shouldOpenUrlInNewTab();
                                        $itemUrl = $item->getUrl();
                                    @endphp

                                    <x-filament-panels::topbar.item
                                        :active="$isItemActive"
                                        :active-icon="$itemActiveIcon"
                                        :badge="$itemBadge"
                                        :badge-color="$itemBadgeColor"
                                        :badge-tooltip="$itemBadgeTooltip"
                                        :icon="$itemIcon"
                                        :should-open-url-in-new-tab="$shouldItemOpenUrlInNewTab"
                                        :url="$itemUrl"
                                    >
                                        {{ $item->getLabel() }}
                                    </x-filament-panels::topbar.item>
                                @endforeach
                            @else
                                <x-filament::dropdown
                                    placement="bottom-start"
                                    teleport
                                    :attributes="\Filament\Support\prepare_inherited_attributes($groupExtraTopbarAttributeBag)"
                                >
                                    <x-slot name="trigger">
                                        <x-filament-panels::topbar.item
                                            :active="$isGroupActive"
                                            :icon="$groupIcon"
                                        >
                                            {{ $groupLabel }}
                                        </x-filament-panels::topbar.item>
                                    </x-slot>

                                    @php
                                        $lists = [];

                                        foreach ($group->getItems() as $item) {
                                            if ($childItems = $item->getChildItems()) {
                                                $lists[] = [$item, ...$childItems];
                                                $lists[] = [];

                                                continue;
                                            }

                                            if (empty($lists)) {
                                                $lists[] = [$item];

                                                continue;
                                            }

                                            $lists[count($lists) - 1][] = $item;
                                        }

                                        if (! empty($lists) && empty($lists[count($lists) - 1])) {
                                            array_pop($lists);
                                        }
                                    @endphp

                                    @foreach ($lists as $list)
                                        <x-filament::dropdown.list>
                                            @foreach ($list as $item)
                                                @php
                                                    $isItemActive = $item->isActive();
                                                    $itemBadge = $item->getBadge();
                                                    $itemBadgeColor = $item->getBadgeColor();
                                                    $itemBadgeTooltip = $item->getBadgeTooltip();
                                                    $itemUrl = $item->getUrl();
                                                    $itemIcon = $isItemActive
                                                        ? ($item->getActiveIcon() ?? $item->getIcon())
                                                        : $item->getIcon();
                                                    $shouldItemOpenUrlInNewTab = $item->shouldOpenUrlInNewTab();
                                                @endphp

                                                <x-filament::dropdown.list.item
                                                    :badge="$itemBadge"
                                                    :badge-color="$itemBadgeColor"
                                                    :badge-tooltip="$itemBadgeTooltip"
                                                    :color="$isItemActive ? 'primary' : 'gray'"
                                                    :href="$itemUrl"
                                                    :icon="$itemIcon"
                                                    tag="a"
                                                    :target="$shouldItemOpenUrlInNewTab ? '_blank' : null"
                                                >
                                                    {{ $item->getLabel() }}
                                                </x-filament::dropdown.list.item>
                                            @endforeach
                                        </x-filament::dropdown.list>
                                    @endforeach
                                </x-filament::dropdown>
                            @endif
                        @else
                            @foreach ($group->getItems() as $item)
                                @php
                                    $isItemActive = $item->isActive();
                                    $itemActiveIcon = $item->getActiveIcon();
                                    $itemBadge = $item->getBadge();
                                    $itemBadgeColor = $item->getBadgeColor();
                                    $itemBadgeTooltip = $item->getBadgeTooltip();
                                    $itemIcon = $item->getIcon();
                                    $shouldItemOpenUrlInNewTab = $item->shouldOpenUrlInNewTab();
                                    $itemUrl = $item->getUrl();
                                @endphp

                                <x-filament-panels::topbar.item
                                    :active="$isItemActive"
                                    :active-icon="$itemActiveIcon"
                                    :badge="$itemBadge"
                                    :badge-color="$itemBadgeColor"
                                    :badge-tooltip="$itemBadgeTooltip"
                                    :icon="$itemIcon"
                                    :should-open-url-in-new-tab="$shouldItemOpenUrlInNewTab"
                                    :url="$itemUrl"
                                >
                                    {{ $item->getLabel() }}
                                </x-filament-panels::topbar.item>
                            @endforeach
                        @endif
                    @endforeach
                </ul>
            @endif
        @endif

        <div
            @if ($hasTenancy)
                x-persist="topbar.end.panel-{{ filament()->getId() }}.tenant-{{ filament()->getTenant()?->getKey() }}"
            @else
                x-persist="topbar.end.panel-{{ filament()->getId() }}"
            @endif
            class="fi-topbar-end"
        >
            {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::GLOBAL_SEARCH_BEFORE) }}

            @if (filament()->isGlobalSearchEnabled())
                @livewire(Filament\Livewire\GlobalSearch::class)
            @endif

            {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::GLOBAL_SEARCH_AFTER) }}

            @if (filament()->auth()->check())
                @if (filament()->hasDatabaseNotifications())
                    @livewire(Filament\Livewire\DatabaseNotifications::class, [
                        'lazy' => filament()->hasLazyLoadedDatabaseNotifications(),
                    ])
                @endif

                @if (filament()->hasUserMenu())
                    <x-filament-panels::user-menu />
                @endif
            @endif
        </div>

        {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::TOPBAR_END) }}
    </nav>

    {{-- Phones only (user, 2026-11-12: the drawer listing this module's pages
         above every module was cumbersome). The current module's pages sit in
         a one-line strip under the top bar, as on desktop; the drawer lists
         modules only. Under 768px the top bar itself hides these links. --}}
    @if ($isAdminPanel && $hasNavigation)
        @php
            $activeModuleGroup = collect($navigation)->first(fn ($group) => $group->isActive());
            $modulePages = $activeModuleGroup
                ? $activeModuleGroup->getItems()->flatMap(fn ($item) => [$item, ...$item->getChildItems()])->filter(fn ($entry) => filled($entry->getUrl()))
                : collect();
        @endphp

        @if ($modulePages->count() > 1)
            {{-- The active tab is centred on load, and each edge fades only
                 while more tabs sit behind it (user, 2026-11-23). --}}
            <nav class="module-mobile-tabs" aria-label="{{ $activeModuleGroup->getLabel() }}"
                x-data="{
                    moreStart: false,
                    moreEnd: false,
                    measure() {
                        const max = $el.scrollWidth - $el.clientWidth;
                        const at = Math.abs($el.scrollLeft);
                        this.moreStart = at > 4;
                        this.moreEnd = at < max - 4;
                    },
                }"
                x-init="$el.querySelector('[aria-current=page]')?.scrollIntoView({ block: 'nearest', inline: 'center' }); $nextTick(() => measure())"
                x-on:scroll.passive="measure()"
                x-on:resize.window.debounce.150ms="measure()"
                x-bind:class="{ 'has-more-start': moreStart, 'has-more-end': moreEnd }">
                @foreach ($modulePages as $entry)
                    <a href="{{ $entry->getUrl() }}"
                        @class(['module-mobile-tab', 'is-active' => $entry->isActive()])
                        @if ($entry->isActive()) aria-current="page" @endif>
                        {{ $entry->getLabel() }}
                    </a>
                @endforeach
            </nav>
        @endif
    @endif

    <x-filament-actions::modals />

@if ($isAdminPanel && $hasNavigation)
        {{-- No-flash: apply persisted collapsed state before the main content paints --}}
        <script>
            (function () {
                try {
                    var collapsed = localStorage.getItem('moduleSidebarCollapsed') === '1';
                    var el = document.documentElement;
                    el.classList.add('module-sidebar-ready');
                    el.classList.toggle('module-sidebar-collapsed', collapsed);
                } catch (e) {}
            })();
        </script>

        {{-- Modern collapsible module sidebar (replaces the app-launcher dropdown grid) --}}
        <aside
            x-data="{}"
            :class="{
                'is-collapsed': $store.moduleSidebar.collapsed,
                'is-mobile-open': $store.moduleSidebar.mobileOpen,
            }"
            class="module-sidebar"
        >
            <div class="module-sidebar-header">
                <button
                    type="button"
                    class="module-sidebar-close"
                    x-on:click="$store.moduleSidebar.closeMobile()"
                    aria-label="{{ __('filament-panels::layout.actions.sidebar.collapse.label') }}"
                >
                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedXMark" />
                </button>
            </div>

            <nav class="module-sidebar-nav">
                @php
                    $previousSection = null;
                @endphp

                @foreach ($navigation as $group)
                    @php
                        $groupLabel = $group->getLabel();
                        $groupIcon = $group->getIcon();
                        $itemUrl = $group->getItems()->first()?->getUrl();
                        $groupCase = $group->getItems()->first()?->getGroup();
                        $section = $groupCase instanceof \Systems365\Support\Enums\NavigationGroup ? $groupCase->section() : null;
                        // U126: staff see every module; tag the ones this client does not have.
                        $notInPlan = $groupCase instanceof \Systems365\Support\Enums\NavigationGroup
                            && \Systems365\PluginManager\Support\PluginEntitlement::missingForStaff($groupCase->plugin());
                    @endphp

                    @if (! $groupLabel || ! $itemUrl || ! $groupIcon)
                        @continue
                    @endif

                    {{-- Section heading (user, 2026-11-10): modules keep their place; a heading groups them. --}}
                    @if ($section !== null && $section !== $previousSection)
                        <div class="module-sidebar-section" role="presentation">
                            <span class="module-sidebar-section-label">{{ $groupCase->getSectionLabel() }}</span>
                        </div>
                    @endif

                    @php
                        $previousSection = $section;
                    @endphp

                    <div
                        @class([
                            'module-sidebar-item',
                            'fi-active' => $group->isActive(),
                        ])
                    >
                        <a
                            href="{{ $itemUrl }}"
                            title="{{ $notInPlan ? $groupLabel.' ('.__('admin.navigation-not-in-plan').')' : $groupLabel }}"
                            class="module-sidebar-link"
                        >
                            <x-filament::icon :icon="$groupIcon" class="module-sidebar-icon" />

                            <span class="module-sidebar-label">{{ $groupLabel }}</span>

                            @if ($notInPlan)
                                <span class="module-sidebar-tag">{{ __('admin.navigation-not-in-plan') }}</span>
                            @endif
                        </a>
                    </div>
                @endforeach
            </nav>
        </aside>

        {{-- Mobile drawer backdrop --}}
        <div
            x-data="{}"
            x-show="$store.moduleSidebar.mobileOpen"
            x-on:click="$store.moduleSidebar.closeMobile()"
            x-transition.opacity
            x-cloak
            class="module-sidebar-backdrop"
        ></div>

        @assets
            <style>
                @verbatim
                :root {
                    /* 240px, up from 200px: customers found module names
                       too cramped (user, 2026-11-11). */
                    --module-sidebar-width: 240px;
                    --module-sidebar-width-collapsed: 72px;
                    --module-topbar-height: 4rem;
                }

                /* The module's page strip wrapped onto a second line between
                   about 1024px and 1200px, putting "Logistics" under the
                   module title (user, 2026-11-11). Keep it on one line and
                   let it scroll sideways; its entries are plain links, so
                   there is no dropdown to clip. */
                .fi-topbar-nav-groups {
                    flex-wrap: nowrap;
                    min-width: 0;
                    overflow-x: auto;
                    overflow-y: hidden;
                    scrollbar-width: none;
                }

                .fi-topbar-nav-groups::-webkit-scrollbar {
                    display: none;
                }

                .fi-topbar-nav-groups > li {
                    flex-shrink: 0;
                    white-space: nowrap;
                }

                /* Dashboards scroll without a visible scrollbar (user,
                   2026-11-11). A dashboard is a page with widgets that is not
                   a resource page; resource lists keep theirs, because their
                   header widgets would otherwise match too. Scrolling by
                   wheel, touch and keyboard is unchanged. */
                html:has(.fi-wi-widget):not(:has(.fi-page[class*="fi-resource-"])) {
                    scrollbar-width: none;
                }

                html:has(.fi-wi-widget):not(:has(.fi-page[class*="fi-resource-"]))::-webkit-scrollbar {
                    display: none;
                }

                /* The profile avatar was a dark circle on a dark bar in dark
                   mode, so people could not find the profile menu (user,
                   2026-11-11). A ring in the accent colour marks it in both
                   themes; a brighter one on hover and keyboard focus. */
                .fi-topbar .fi-user-menu-trigger .fi-avatar {
                    box-shadow: 0 0 0 2px var(--color-white, #fff), 0 0 0 4px #F59E0B;
                }

                .dark .fi-topbar .fi-user-menu-trigger .fi-avatar {
                    box-shadow: 0 0 0 2px var(--color-gray-900, #111827), 0 0 0 4px #FBBF24;
                }

                .fi-topbar .fi-user-menu-trigger:hover .fi-avatar,
                .fi-topbar .fi-user-menu-trigger:focus-visible .fi-avatar {
                    box-shadow: 0 0 0 2px var(--color-white, #fff), 0 0 0 4px #D97706;
                }

                .dark .fi-topbar .fi-user-menu-trigger:hover .fi-avatar,
                .dark .fi-topbar .fi-user-menu-trigger:focus-visible .fi-avatar {
                    box-shadow: 0 0 0 2px var(--color-gray-900, #111827), 0 0 0 4px #FDE68A;
                }

                /* Topbar stays full-width and sits above the sidebar; only the content column is pushed over (tablet & up) */
                @media (min-width: 768px) {
                    /* Lists always show on wider screens, so their phone-only
                       toggle is not offered there (2026-11-11). */
                    .dashboard-lists-toggle {
                        display: none !important;
                    }

                    html.module-sidebar-ready .fi-layout {
                        padding-inline-start: var(--module-sidebar-width);
                        transition: padding-inline-start 0.25s ease;
                    }

                    html.module-sidebar-ready.module-sidebar-collapsed .fi-layout {
                        padding-inline-start: var(--module-sidebar-width-collapsed);
                    }
                }

                /* Sidebar shell — starts below the fixed topbar, not behind it */
                .module-sidebar {
                    position: fixed;
                    top: var(--module-topbar-height);
                    height: calc(100vh - var(--module-topbar-height));
                    inset-inline-start: 0;
                    z-index: 20;
                    display: flex;
                    flex-direction: column;
                    width: var(--module-sidebar-width);
                    background-color: var(--gray-50, #f9fafb);
                    border-inline-end: 1px solid var(--gray-200, #e5e7eb);
                    transition: width 0.25s ease, transform 0.25s ease;
                    overflow: hidden;
                }

                .dark .module-sidebar {
                    background-color: var(--gray-900, #111827);
                    border-inline-end-color: var(--gray-800, #1f2937);
                }

                .module-sidebar.is-collapsed {
                    width: var(--module-sidebar-width-collapsed);
                }

                /* Header — only holds the mobile drawer close button (hidden on desktop/tablet) */
                .module-sidebar-header {
                    display: none;
                    align-items: center;
                    justify-content: flex-end;
                    min-height: 4rem;
                    padding: 0.5rem 0.75rem;
                    border-block-end: 1px solid var(--gray-200, #e5e7eb);
                }

                .dark .module-sidebar-header {
                    border-block-end-color: var(--gray-800, #1f2937);
                }

                .module-sidebar-close {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    width: 2rem;
                    height: 2rem;
                    border-radius: 0.5rem;
                    color: var(--gray-500, #6b7280);
                    cursor: pointer;
                    transition: background-color 0.15s ease, color 0.15s ease;
                }

                .module-sidebar-close:hover {
                    background-color: var(--gray-100, #f3f4f6);
                    color: var(--gray-700, #374151);
                }

                .dark .module-sidebar-close:hover {
                    background-color: var(--gray-800, #1f2937);
                    color: var(--gray-200, #e5e7eb);
                }

                /* Navigation list */
                .module-sidebar-nav {
                    flex: 1;
                    overflow-x: hidden;
                    overflow-y: auto;
                    display: flex;
                    flex-direction: column;
                    gap: 0.125rem;
                    padding: 0.5rem;
                }

                /* Sidebars still scroll (wheel, touch, keyboard) but show no
                   scrollbar (user, 2026-11-11). */
                .module-sidebar-nav,
                .fi-sidebar-nav {
                    scrollbar-width: none;
                    -ms-overflow-style: none;
                }

                .module-sidebar-nav::-webkit-scrollbar,
                .fi-sidebar-nav::-webkit-scrollbar {
                    display: none;
                }

                .module-sidebar-link {
                    display: flex;
                    align-items: center;
                    gap: 0.75rem;
                    padding: 0.5rem 0.625rem;
                    border-radius: 0.5rem;
                    color: var(--gray-700, #374151);
                    font-size: 0.875rem;
                    font-weight: 500;
                    line-height: 1.25rem;
                    white-space: nowrap;
                    text-decoration: none;
                    transition: background-color 0.15s ease, color 0.15s ease;
                }

                .module-sidebar-link:hover {
                    background-color: var(--gray-100, #f3f4f6);
                    color: var(--gray-900, #111827);
                }

                .dark .module-sidebar-link {
                    color: var(--gray-300, #d1d5db);
                }

                .dark .module-sidebar-link:hover {
                    background-color: var(--gray-800, #1f2937);
                    color: #fff;
                }

                /* Outline module icons (resources/svg, user 2026-11-11):
                   they fill their whole box, unlike the old tiled ones
                   whose artwork showed at ~15px, so 22px reads clearly.
                   Main strokes use currentColor (dark, light in dark mode,
                   brand when active); the accent stays #F59E0B. */
                .module-sidebar-icon {
                    width: 1.375rem;
                    height: 1.375rem;
                    flex-shrink: 0;
                }

                /* Active item — reuse the app's primary color with a subtle highlight */
                .module-sidebar-item.fi-active .module-sidebar-link {
                    background-color: var(--primary-50, #eff6ff);
                    color: var(--primary-600, #2563eb);
                    font-weight: 600;
                }

                .dark .module-sidebar-item.fi-active .module-sidebar-link {
                    background-color: color-mix(in srgb, var(--primary-500, #3b82f6) 18%, transparent);
                    color: var(--primary-300, #93c5fd);
                }

                /* Section headings */
                .module-sidebar-section {
                    margin-block-start: 0.75rem;
                    padding: 0.25rem 0.625rem;
                    border-block-start: 1px solid var(--gray-200, #e5e7eb);
                }

                .dark .module-sidebar-section {
                    border-block-start-color: var(--gray-800, #1f2937);
                }

                .module-sidebar-section-label {
                    display: block;
                    padding-block-start: 0.5rem;
                    color: var(--gray-500, #6b7280);
                    font-size: 0.6875rem;
                    font-weight: 600;
                    letter-spacing: 0.06em;
                    text-transform: uppercase;
                    white-space: nowrap;
                }

                .dark .module-sidebar-section-label {
                    color: var(--gray-400, #9ca3af);
                }

                /* U126: a module this client does not have, shown to staff only */
                .module-sidebar-tag {
                    margin-inline-start: auto;
                    padding: 0.0625rem 0.375rem;
                    border: 1px dashed var(--gray-300, #d1d5db);
                    border-radius: 9999px;
                    color: var(--gray-500, #6b7280);
                    font-size: 0.625rem;
                    font-weight: 600;
                    white-space: nowrap;
                }

                .dark .module-sidebar-tag {
                    border-color: var(--gray-600, #4b5563);
                    color: var(--gray-400, #9ca3af);
                }

                /* Collapsed: icons only; a heading shrinks to its divider */
                .module-sidebar.is-collapsed .module-sidebar-label,
                .module-sidebar.is-collapsed .module-sidebar-tag,
                .module-sidebar.is-collapsed .module-sidebar-section-label {
                    display: none;
                }

                .module-sidebar.is-collapsed .module-sidebar-section {
                    margin-block-start: 0.375rem;
                    padding-block: 0.375rem 0;
                }

                .module-sidebar.is-collapsed .module-sidebar-link {
                    justify-content: center;
                    padding-inline: 0;
                }

                /* Mobile: slide-out drawer (labels always visible, collapse disabled) */
                .module-sidebar-backdrop {
                    position: fixed;
                    top: var(--module-topbar-height);
                    inset-inline: 0;
                    bottom: 0;
                    z-index: 15;
                    background-color: rgba(0, 0, 0, 0.5);
                }

                @media (min-width: 768px) {
                    .module-sidebar-backdrop {
                        display: none !important;
                    }
                }

                @media (max-width: 767px) {
                    .module-sidebar {
                        width: var(--module-sidebar-width);
                        transform: translateX(-100%);
                        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
                    }

                    [dir="rtl"] .module-sidebar {
                        transform: translateX(100%);
                    }

                    .module-sidebar.is-mobile-open,
                    [dir="rtl"] .module-sidebar.is-mobile-open {
                        transform: translateX(0);
                    }

                    .module-sidebar.is-collapsed {
                        width: var(--module-sidebar-width);
                    }

                    .module-sidebar.is-collapsed .module-sidebar-label,
                    .module-sidebar.is-collapsed .module-sidebar-section-label {
                        display: inline;
                    }

                    .module-sidebar.is-collapsed .module-sidebar-tag {
                        display: inline;
                    }

                    .module-sidebar.is-collapsed .module-sidebar-link {
                        justify-content: flex-start;
                        padding-inline: 0.625rem;
                    }

                    .module-sidebar-header {
                        display: flex;
                    }
                }

                /* ---- Mobile plan P1-P6 (2026-11-10). Phones only; desktop from
                   768px up is untouched. See docs/mobile-view-plan.md. ---- */

                /* P2: the labelled Menu button and the page strip exist on phones only. */
                .module-mobile-menu-btn,
                .module-mobile-tabs {
                    display: none;
                }

                @media (max-width: 767px) {
                    /* P2: one Menu button replaces the two unlabelled 24px icons.
                       Filament's own page-sidebar toggles go: the drawer now lists
                       this module's pages too. */
                    .fi-topbar-open-sidebar-btn,
                    .fi-topbar-close-sidebar-btn,
                    .fi-topbar-module-sidebar-toggle {
                        display: none !important;
                    }

                    .module-mobile-menu-btn {
                        display: inline-flex;
                        align-items: center;
                        gap: 0.375rem;
                        min-block-size: 44px;
                        min-inline-size: 44px;
                        padding-inline: 0.5rem;
                        border-radius: 0.5rem;
                        color: var(--gray-700, #374151);
                        font-size: 0.875rem;
                        font-weight: 600;
                        flex-shrink: 0;
                    }

                    .dark .module-mobile-menu-btn {
                        color: var(--gray-200, #e5e7eb);
                    }

                    .module-mobile-menu-icon {
                        inline-size: 1.5rem;
                        block-size: 1.5rem;
                    }

                    /* This module's pages: one scrolling line under the top bar. */
                    .module-mobile-tabs {
                        display: flex;
                        gap: 0.25rem;
                        padding: 0.375rem 0.5rem;
                        overflow-x: auto;
                        scrollbar-width: none;
                        background-color: var(--color-white, #fff);
                        border-block-end: 1px solid var(--gray-200, #e5e7eb);
                    }

                    /* Fade only the edge that has more tabs behind it (user,
                       2026-11-23, item 3). A fixed right-hand fade left a tab cut
                       at the left with no hint ("rview" for Overview) once the
                       active tab was centred. Classes come from the strip's
                       Alpine state. */
                    .module-mobile-tabs.has-more-end {
                        mask-image: linear-gradient(to right, #000 calc(100% - 2rem), transparent);
                    }

                    .module-mobile-tabs.has-more-start {
                        mask-image: linear-gradient(to right, transparent, #000 2rem);
                    }

                    .module-mobile-tabs.has-more-start.has-more-end {
                        mask-image: linear-gradient(to right, transparent, #000 2rem, #000 calc(100% - 2rem), transparent);
                    }

                    [dir='rtl'] .module-mobile-tabs.has-more-end {
                        mask-image: linear-gradient(to left, #000 calc(100% - 2rem), transparent);
                    }

                    [dir='rtl'] .module-mobile-tabs.has-more-start {
                        mask-image: linear-gradient(to left, transparent, #000 2rem);
                    }

                    [dir='rtl'] .module-mobile-tabs.has-more-start.has-more-end {
                        mask-image: linear-gradient(to left, transparent, #000 2rem, #000 calc(100% - 2rem), transparent);
                    }

                    /* Item 1: on scroll down the first row slides away and the
                       tabs stay pinned; scrolling up brings it back (script at
                       the end of this file). Never while the menu drawer is
                       open: the drawer is fixed inside this container, and a
                       transform would move it with the bar. */
                    .fi-topbar-ctn {
                        transition: transform 0.2s ease;
                    }

                    .fi-topbar-ctn.is-row-hidden:not(:has(.module-sidebar.is-mobile-open)) {
                        transform: translateY(calc(-1 * var(--topbar-row-height, 64px)));
                    }

                    @media (prefers-reduced-motion: reduce) {
                        .fi-topbar-ctn {
                            transition: none;
                        }
                    }

                    .module-mobile-tabs::-webkit-scrollbar {
                        display: none;
                    }

                    .dark .module-mobile-tabs {
                        background-color: var(--gray-900, #111827);
                        border-block-end-color: var(--gray-800, #1f2937);
                    }

                    .module-mobile-tab {
                        flex-shrink: 0;
                        display: inline-flex;
                        align-items: center;
                        /* 44px: the minimum comfortable tap target (was 40px). */
                        min-block-size: 44px;
                        padding-inline: 0.75rem;
                        border-radius: 999px;
                        color: var(--gray-600, #4b5563);
                        font-size: 0.875rem;
                        font-weight: 500;
                        white-space: nowrap;
                        text-decoration: none;
                    }

                    .dark .module-mobile-tab {
                        color: var(--gray-300, #d1d5db);
                    }

                    .module-mobile-tab.is-active {
                        background-color: var(--primary-50, #eff6ff);
                        color: var(--primary-600, #2563eb);
                        font-weight: 600;
                    }

                    .dark .module-mobile-tab.is-active {
                        background-color: color-mix(in srgb, var(--primary-500, #3b82f6) 18%, transparent);
                        color: var(--primary-300, #93c5fd);
                    }

                    .module-mobile-tab:focus-visible {
                        outline: 2px solid var(--primary-500, #3b82f6);
                        outline-offset: -2px;
                    }

                    .module-sidebar-link {
                        min-block-size: 44px;
                    }

                    /* Tap targets found by the phone audit (user, 2026-11-23,
                       109 pages at 390px). A picker's clear cross was 16x16px,
                       and the Overview "Open" links, settings "Configure ..."
                       links and journal names were 19-22px tall. The cross gets
                       a larger invisible hit area, mostly vertical so it does
                       not take taps meant for the dropdown arrow beside it; the
                       links get height, not a new look. */
                    .fi-select-input-value-remove-btn,
                    .fi-select-input-badge-remove {
                        position: relative;
                    }

                    .fi-select-input-value-remove-btn::after,
                    .fi-select-input-badge-remove::after {
                        content: '';
                        position: absolute;
                        inset: -8px -4px;
                    }

                    .ovb-panel__link,
                    .fi-sc-text .fi-link,
                    .fi-section-header-heading a {
                        display: inline-flex;
                        align-items: center;
                        min-block-size: 32px;
                    }

                    .module-sidebar {
                        inline-size: min(85vw, 300px);
                    }

                    /* P3: the top bar fits; bell and avatar stay whole. */
                    .fi-topbar {
                        gap: 0.25rem;
                        padding-inline: 0.5rem;
                    }

                    .fi-topbar-start {
                        min-inline-size: 0;
                    }

                    .fi-topbar-end {
                        min-inline-size: 0;
                        gap: 0.25rem;
                    }

                    /* Mobile top bar, user 2026-11-23 (items 2 and 3): the Menu
                       button is an icon (its aria-label still names it), and the
                       room it frees goes to the company name, which read
                       "My Compa..." at 390px. */
                    .module-mobile-menu-btn > span {
                        display: none;
                    }

                    .company-switcher-name {
                        display: inline-block;
                        max-inline-size: clamp(5.5rem, calc(100vw - 15rem), 10rem);
                        overflow: hidden;
                        text-overflow: ellipsis;
                        white-space: nowrap;
                        vertical-align: middle;
                    }

                    /* Search is an icon until tapped, then takes the room it needs. */
                    .fi-global-search-field {
                        max-inline-size: 2.75rem;
                        transition: max-inline-size 0.2s ease;
                    }

                    .fi-global-search-field input::placeholder {
                        color: transparent;
                    }

                    /* Capped by the screen width, and the company name steps
                       aside while searching, so the bell and avatar stay on
                       screen at 390px (review, 2026-11-11). */
                    .fi-global-search-field:focus-within {
                        max-inline-size: min(11rem, 40vw);
                    }

                    .fi-topbar:has(.fi-global-search-field:focus-within) .company-switcher-name {
                        display: none;
                    }

                    /* The company switcher's 320px panel opened from the
                       button's left edge and ran past the right of a 390px
                       screen, cutting off its Reset button (user, 2026-11-11).
                       On phones it is placed from the right with the page
                       gutter, and never starts left of the screen. Only
                       `left` is overridden: Filament sets its width inside a
                       cascade layer, which this sheet cannot outrank. */
                    /* Card lists (contentGrid: contacts, customers, vendors,
                       employees, departments, candidates, jobs, projects,
                       plugins) on phones (user, 2026-11-11; mobile plan P7).
                       Cards were 212px with an empty picture row, and over
                       300px with a logo drawn 200px tall, so a screen held
                       about three. Now: the checkbox sits in the corner,
                       a picture is a 48px thumbnail beside the name, and a
                       missing picture takes no space. Only the card's outer
                       stack turns sideways; its text column stays stacked. */
                    .fi-ta-content-grid .fi-ta-record {
                        position: relative;
                    }

                    .fi-ta-content-grid .fi-ta-record > .fi-ta-record-checkbox {
                        position: absolute;
                        top: 0.75rem;
                        inset-inline-end: 0.75rem;
                        margin: 0;
                    }

                    .fi-ta-content-grid .fi-ta-record-content > .fi-grid-col > .fi-ta-stack {
                        flex-direction: row;
                        align-items: flex-start;
                        gap: 0.75rem;
                        padding-inline-end: 1.5rem;
                    }

                    .fi-ta-content-grid .fi-ta-record-content > .fi-grid-col > .fi-ta-stack > .fi-ta-col:has(.fi-ta-image) {
                        flex: 0 0 auto;
                        width: auto;
                    }

                    .fi-ta-content-grid .fi-ta-record-content > .fi-grid-col > .fi-ta-stack > .fi-ta-col:has(.fi-ta-image):not(:has(img)) {
                        display: none;
                    }

                    .fi-ta-content-grid .fi-ta-record-content > .fi-grid-col > .fi-ta-stack > .fi-grid-col:not(:has(.fi-ta-image)) {
                        min-width: 0;
                        flex: 1 1 auto;
                    }

                    .fi-ta-content-grid .fi-ta-image img {
                        width: 3rem !important;
                        height: 3rem !important;
                        max-width: 3rem !important;
                        object-fit: contain;
                        border-radius: 0.5rem;
                    }

                    /* Dashboards on phones (user, 2026-11-11: "don't make the
                       dashboard too long"). The Invoice dashboard was about
                       4.5 screens: stat cards now sit two per row, and the
                       "Top" lists stay hidden until the page's Show lists
                       button adds .dashboard-show-lists. Filters fold by
                       themselves (DashboardFilters). Charts stay. */
                    [data-dashboard-widgets] .fi-wi-stats-overview .fi-section-content.fi-grid {
                        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                        gap: 0.5rem;
                    }

                    /* Overview only (it has the Show details button): on a
                       phone just "At a glance" shows; charts, detailed stats
                       and lists wait for the button (user, 2026-11-11).
                       Scoped to [data-overview]: other dashboards have no
                       button, so hiding there would make lists unreachable. */
                    [data-overview]:not(.dashboard-show-lists) .fi-wi-table,
                    [data-overview]:not(.dashboard-show-lists) .fi-wi-chart,
                    [data-overview]:not(.dashboard-show-lists) .fi-wi-stats-overview:not(:has(.overview-headline-stat)) {
                        display: none;
                    }

                    .fi-dropdown-panel:has(.company-switcher-form) {
                        left: max(0px, calc(100% - 20rem - 1rem)) !important;
                    }

                    .fi-topbar-end .fi-icon-btn,
                    .fi-topbar-end .fi-user-menu-trigger {
                        flex-shrink: 0;
                    }

                    /* P1: 16px fields, so iPhone Safari does not zoom in on focus. */
                    .fi-body input:not([type='checkbox']):not([type='radio']):not([type='range']),
                    .fi-body select,
                    .fi-body textarea {
                        font-size: 16px !important;
                    }

                    /* P4: tab strips scroll on one line, with a fade showing more. */
                    .fi-tabs {
                        flex-wrap: nowrap;
                        overflow-x: auto;
                        scrollbar-width: none;
                        -webkit-overflow-scrolling: touch;
                        mask-image: linear-gradient(to right, #000 85%, transparent);
                    }

                    [dir='rtl'] .fi-tabs {
                        mask-image: linear-gradient(to left, #000 85%, transparent);
                    }

                    .fi-tabs::-webkit-scrollbar {
                        display: none;
                    }

                    .fi-tabs-item {
                        flex-shrink: 0;
                        white-space: nowrap;
                    }

                    /* P5: fingertip-sized hit areas (padding, not bigger icons). */
                    .fi-icon-btn {
                        min-inline-size: 40px;
                        min-block-size: 40px;
                    }

                    .fi-ta-actions .fi-link,
                    .fi-pagination-item-btn {
                        min-block-size: 40px;
                        padding-block: 0.5rem;
                    }

                    /* P6: the record status bar scrolls on one line, not wraps. */
                    .state-container {
                        flex-wrap: nowrap !important;
                        justify-content: flex-start !important;
                        overflow-x: auto;
                        scrollbar-width: none;
                    }

                    .state-container::-webkit-scrollbar {
                        display: none;
                    }

                    .state-container .state {
                        flex-shrink: 0;
                    }

                    /* Each step hides its radio with position:absolute. With no
                       positioned ancestor inside the scroller, the hidden radios
                       escaped it and pushed the five-step purchase page to 481px
                       on a 390px phone (audit 2026-11-20). */
                    .state-container,
                    .state-container .state {
                        position: relative;
                    }

                    /* U50 (user, 2026-11-20: "fix the phone list cards"): on a
                       phone, list rows become cards - first value bold on its
                       own line, the rest wrapping under it, actions at the end.
                       Supersedes "Do not rebuild lists as cards" in
                       docs/planned/mobile-view-plan.md. Display is not set on
                       cells, so columns hidden by visibleFrom() stay hidden.
                       Totals rows are hidden: they have no place in a card. */
                    @media (max-width: 639px) {
                        .fi-resource-list-records-page .fi-ta-table,
                        .fi-resource-list-records-page .fi-ta-table > tbody {
                            display: block;
                            inline-size: 100%;
                        }

                        .fi-resource-list-records-page .fi-ta-table > thead,
                        .fi-resource-list-records-page .fi-ta-table .fi-ta-summary-header-row,
                        .fi-resource-list-records-page .fi-ta-table .fi-ta-summary-row {
                            display: none;
                        }

                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row {
                            display: flex;
                            flex-wrap: wrap;
                            align-items: center;
                            column-gap: 0.75rem;
                            row-gap: 0.125rem;
                            padding-block: 0.625rem;
                            padding-inline: 0.5rem;
                        }

                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td {
                            padding: 0 !important;
                            inline-size: auto !important;
                            max-inline-size: 100%;
                            min-inline-size: 0;
                        }

                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td > *,
                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td .fi-ta-col,
                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td .fi-ta-text {
                            padding-block: 0.125rem !important;
                            padding-inline: 0 !important;
                        }

                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td.fi-ta-cell:not(.fi-ta-selection-cell):first-child,
                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td.fi-ta-selection-cell + td {
                            flex-basis: calc(100% - 3rem);
                            flex-grow: 1;
                            font-weight: 600;
                        }

                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td:has(.fi-ta-actions) {
                            margin-inline-start: auto;
                        }

                        .fi-resource-list-records-page .fi-ta-table .fi-ta-text,
                        .fi-resource-list-records-page .fi-ta-table .fi-ta-text-item {
                            white-space: normal;
                        }

                        /* Each value names itself (TRACE365, 2026-11-23): a product
                           card showed two unlabelled prices, a bare 0 (variants) and
                           two "Units" quantities (on hand, forecasted). The label is
                           the column's own, from data-label (HasFilamentDefaults).
                           Not on the lead value, images, or clickable icons such as
                           the favourite star; empty "—" values are left out. */
                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td[data-label]::before {
                            content: attr(data-label);
                            display: block;
                            font-size: 0.6875rem;
                            line-height: 1rem;
                            font-weight: 400;
                            color: var(--gray-500);
                        }

                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td[data-label=""]::before,
                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td:has(.fi-ta-image)::before,
                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td:has(button.fi-ta-col)::before,
                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td.fi-ta-cell:not(.fi-ta-selection-cell):first-child::before,
                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td.fi-ta-selection-cell + td::before,
                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td.fi-ta-cell-name::before {
                            content: none;
                        }

                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td:has(.fi-ta-placeholder),
                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row > td:has(.fi-ta-text):not(:has(.fi-ta-text-item)) {
                            display: none;
                        }

                        /* A row with a name leads with it, after the checkbox:
                           the product list's first cell is the favourite star,
                           which became the bold line on its own. */
                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row:has(> td.fi-ta-cell-name) > td.fi-ta-selection-cell {
                            order: -2;
                        }

                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row:has(> td.fi-ta-cell-name) > td.fi-ta-cell-name {
                            order: -1;
                            flex-basis: calc(100% - 3rem);
                            flex-grow: 1;
                            font-weight: 600;
                        }

                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row:has(> td.fi-ta-cell-name) > td.fi-ta-selection-cell + td:not(.fi-ta-cell-name),
                        .fi-resource-list-records-page .fi-ta-table > tbody > tr.fi-ta-row:has(> td.fi-ta-cell-name) > td.fi-ta-cell:not(.fi-ta-selection-cell):not(.fi-ta-cell-name):first-child {
                            flex-basis: auto;
                            flex-grow: 0;
                            font-weight: inherit;
                        }
                    }

                    /* "What currency was this sale in?" on a phone (plan #10
                       MC-2 step 1): a bottom sheet rather than a centred box,
                       currency and footer buttons stacked full width and at
                       least 48 px tall (a thumb target), the rate in 28 px
                       type. Only this dialog carries the class
                       (AsksSaleCurrency); every other modal is unchanged. */
                    @media (max-width: 639px) {
                        .fi-modal-window-ctn:has(> .deka-sale-currency-sheet) {
                            grid-template-rows: 1fr auto;
                            padding: 0;
                        }

                        .fi-modal-window-ctn > .fi-modal-window.deka-sale-currency-sheet {
                            grid-row-start: 2;
                            inline-size: 100%;
                            max-inline-size: none;
                            margin: 0;
                            border-end-start-radius: 0;
                            border-end-end-radius: 0;
                            border-start-start-radius: 1rem;
                            border-start-end-radius: 1rem;
                            padding-block-end: env(safe-area-inset-bottom, 0px);
                        }

                        .fi-modal-window-ctn > .fi-modal-window.deka-sale-currency-sheet.fi-transition-enter-start,
                        .fi-modal-window-ctn > .fi-modal-window.deka-sale-currency-sheet.fi-transition-leave-end {
                            opacity: 1;
                            transform: translateY(100%);
                        }

                        .fi-modal-window-ctn > .fi-modal-window.deka-sale-currency-sheet.fi-transition-enter-end,
                        .fi-modal-window-ctn > .fi-modal-window.deka-sale-currency-sheet.fi-transition-leave-start {
                            transform: translateY(0);
                        }

                        .deka-sale-currency-sheet .fi-fo-toggle-buttons {
                            display: flex;
                            flex-direction: column;
                            gap: 0.5rem;
                        }

                        .deka-sale-currency-sheet .fi-fo-toggle-buttons .fi-btn,
                        .deka-sale-currency-sheet .fi-modal-footer-actions .fi-btn {
                            inline-size: 100%;
                            min-block-size: 3rem;
                            justify-content: center;
                        }

                        .deka-sale-currency-sheet .fi-modal-footer-actions {
                            display: flex;
                            flex-direction: column-reverse;
                            gap: 0.5rem;
                        }

                        .deka-sale-currency-sheet input.deka-sale-currency-rate {
                            font-size: 1.75rem;
                            line-height: 2.25rem;
                            font-variant-numeric: tabular-nums;
                        }
                    }

                    @media (max-width: 639px) and (prefers-reduced-motion: reduce) {
                        .fi-modal-window-ctn > .fi-modal-window.deka-sale-currency-sheet.fi-transition-enter-start,
                        .fi-modal-window-ctn > .fi-modal-window.deka-sale-currency-sheet.fi-transition-leave-end {
                            transform: none;
                        }
                    }
                }
                @endverbatim
            </style>

            <script>
                (function () {
                    function registerModuleSidebarStore() {
                        if (! window.Alpine || Alpine.store('moduleSidebar')) {
                            return;
                        }

                        Alpine.store('moduleSidebar', {
                            collapsed: false,
                            mobileOpen: false,

                            init() {
                                try {
                                    this.collapsed = localStorage.getItem('moduleSidebarCollapsed') === '1';
                                } catch (e) {}

                                this.sync();
                            },

                            toggle() {
                                this.collapsed = ! this.collapsed;
                                this.save();
                                this.sync();
                            },

                            primaryToggle() {
                                if (window.matchMedia('(max-width: 767px)').matches) {
                                    this.mobileOpen = ! this.mobileOpen;
                                } else {
                                    this.toggle();
                                }
                            },

                            closeMobile() {
                                this.mobileOpen = false;
                            },

                            save() {
                                try {
                                    localStorage.setItem('moduleSidebarCollapsed', this.collapsed ? '1' : '0');
                                } catch (e) {}
                            },

                            sync() {
                                var el = document.documentElement;
                                el.classList.add('module-sidebar-ready');
                                el.classList.toggle('module-sidebar-collapsed', this.collapsed);
                            },
                        });
                    }

                    document.addEventListener('alpine:init', registerModuleSidebarStore);
                    registerModuleSidebarStore();
                })();

                /* Mobile top bar, item 1 (user, 2026-11-23): scrolling down
                   slides the first row away so the list gets its room, the
                   page tabs stay pinned, and scrolling up brings the row back.
                   Phones only; never near the top of the page, while the menu
                   drawer or a dropdown is open, or while typing in search. */
                (function () {
                    if (window.dekaTopbarAutoHide) {
                        return;
                    }

                    window.dekaTopbarAutoHide = true;

                    var phone = window.matchMedia('(max-width: 767px)');
                    var lastY = window.scrollY;
                    var pending = false;

                    function busy(container) {
                        if (document.querySelector('.module-sidebar.is-mobile-open')) {
                            return true;
                        }

                        if (container.contains(document.activeElement) && document.activeElement.matches('input, textarea, select')) {
                            return true;
                        }

                        return Array.prototype.some.call(
                            document.querySelectorAll('.fi-dropdown-panel'),
                            function (panel) { return panel.offsetParent !== null; }
                        );
                    }

                    function update() {
                        pending = false;

                        var container = document.querySelector('.fi-topbar-ctn');
                        var row = container && container.querySelector('.fi-topbar');

                        if (! container || ! row) {
                            return;
                        }

                        var y = window.scrollY;
                        var delta = y - lastY;

                        if (! phone.matches || y < row.offsetHeight * 2 || busy(container)) {
                            container.classList.remove('is-row-hidden');
                            lastY = y;

                            return;
                        }

                        // Ignore small jitters; act on a clear direction.
                        if (Math.abs(delta) < 8) {
                            return;
                        }

                        container.style.setProperty('--topbar-row-height', row.offsetHeight + 'px');
                        container.classList.toggle('is-row-hidden', delta > 0);
                        lastY = y;
                    }

                    window.addEventListener('scroll', function () {
                        if (! pending) {
                            pending = true;
                            window.requestAnimationFrame(update);
                        }
                    }, { passive: true });
                })();

                /* "/" goes to search, as in Zoho Books (TRACE365, user
                   2026-11-30): the list's own search on a list page ("Search
                   in Invoices"), otherwise the global search. Ignored while
                   typing in a field. Registered once: the assets block runs once per
                   page, and the flag guards against a second copy. It lives
                   in this script block: a second script tag in the assets block
                   was printed as text on every page (v1.18.8). */
                (function () {
                    if (window.__dekaSlashSearch) {
                        return;
                    }

                    window.__dekaSlashSearch = true;

                    document.addEventListener('keydown', function (event) {
                        if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
                            return;
                        }

                        var target = event.target;
                        var tag = target && target.tagName ? target.tagName.toLowerCase() : '';

                        if (tag === 'input' || tag === 'textarea' || tag === 'select' || (target && target.isContentEditable)) {
                            return;
                        }

                        var field = document.querySelector('.fi-ta-search-field input')
                            || document.querySelector('.fi-global-search-field input');

                        if (! field) {
                            return;
                        }

                        event.preventDefault();
                        field.focus();
                        field.select();
                    });
                })();
            </script>
        @endassets
@endif
</div>
