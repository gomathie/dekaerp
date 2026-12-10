{{--
    Settings menu helper (user-approved design, 2026-12-10): only the group
    holding the current page starts open, and a search box finds a setting by
    name across every group. Drawn before Filament's sub-navigation list and
    driven through the sidebar store's collapsed groups, so a group's own
    toggle keeps working.
--}}
<div
    class="fi-settings-menu-search mb-3"
    x-data="{
        query: '',
        list() {
            return this.$root.parentElement?.querySelector('.fi-page-sub-navigation-sidebar');
        },
        groups() {
            return Array.from(this.list()?.querySelectorAll('[data-group-label^=sub_navigation_]') ?? []);
        },
        setCollapsed(labels) {
            const others = (this.$store.sidebar.collapsedGroups ?? [])
                .filter((label) => ! String(label).startsWith('sub_navigation_'));

            this.$store.sidebar.collapsedGroups = others.concat(labels);
        },
        currentOnly() {
            const groups = this.groups();
            const current = groups.find((group) => group.querySelector('.fi-active'));

            groups.forEach((group) => {
                group.hidden = false;
                group.querySelectorAll('.fi-sidebar-item').forEach((item) => item.hidden = false);
            });

            this.setCollapsed(groups
                .filter((group) => group !== current)
                .map((group) => group.dataset.groupLabel));

            this.$refs.empty.hidden = true;
        },
        search() {
            const term = this.query.trim().toLowerCase();

            if (term === '') {
                this.currentOnly();

                return;
            }

            const closed = [];
            let found = 0;

            this.groups().forEach((group) => {
                const groupName = group.querySelector('.fi-sidebar-group-label')?.textContent.toLowerCase() ?? '';
                let matches = 0;

                group.querySelectorAll('.fi-sidebar-item').forEach((item) => {
                    const hit = groupName.includes(term) || item.textContent.toLowerCase().includes(term);

                    item.hidden = ! hit;
                    matches += hit ? 1 : 0;
                });

                group.hidden = matches === 0;
                found += matches;

                if (matches === 0) {
                    closed.push(group.dataset.groupLabel);
                }
            });

            this.setCollapsed(closed);
            this.$refs.empty.hidden = found > 0;
        },
    }"
    x-init="$nextTick(() => currentOnly())"
>
    <label for="fi-settings-menu-search" class="sr-only">{{ __('support::settings-menu.label') }}</label>

    <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
        <x-filament::input
            id="fi-settings-menu-search"
            type="search"
            autocomplete="off"
            x-model="query"
            x-on:input.debounce.150ms="search()"
            x-on:keydown.escape="query = ''; search()"
            :placeholder="__('support::settings-menu.placeholder')"
        />
    </x-filament::input.wrapper>

    <p x-ref="empty" hidden class="mt-2 px-1 text-sm text-gray-500 dark:text-gray-400">
        {{ __('support::settings-menu.no-match') }}
    </p>
</div>
