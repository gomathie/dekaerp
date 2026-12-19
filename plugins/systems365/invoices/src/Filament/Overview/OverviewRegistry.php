<?php

namespace Systems365\Invoice\Filament\Overview;

use Closure;
use Illuminate\Support\Carbon;
use Systems365\Support\Filament\DashboardAccess;

/**
 * The sections of the combined Overview dashboard (user, 2026-11-11: Sales,
 * Purchases and Invoices on one page, filterable by section).
 *
 * Sales and Purchases depend on Invoices, never the reverse, so each plugin
 * contributes its own section here instead of Invoices naming them. A
 * section is shown only when its own dashboard's canAccess() allows it, so
 * the module switch and the page permission keep deciding, in one place.
 *
 * Static and keyed: packageBooted() can run more than once, and a second
 * registration replaces the first instead of adding a duplicate.
 */
class OverviewRegistry
{
    public const GROUP_SALES_PURCHASES = 'sales-purchases';

    public const GROUP_OPERATIONS = 'operations';

    public const GROUP_ACCOUNTING = 'accounting';

    /** Overview tabs after All, in display order (DB-10). */
    public const GROUPS = [self::GROUP_SALES_PURCHASES, self::GROUP_OPERATIONS, self::GROUP_ACCOUNTING];

    /** @var array<string, array{label: Closure, widgets: list<class-string>, filters: Closure, visible: Closure, sort: int, group: string}> */
    protected static array $sections = [];

    /**
     * The groups the current user has at least one visible section in, each
     * with the keys of those sections only (DB-10). A group whose sections
     * are all hidden (module off, no permission, money switch) is left out,
     * so its tab never opens on an empty page.
     *
     * @return array<string, list<string>>
     */
    public static function groups(): array
    {
        $groups = [];

        foreach (static::visible() as $key => $section) {
            $groups[$section['group']][] = $key;
        }

        return array_filter(array_replace(array_fill_keys(static::GROUPS, []), $groups));
    }

    /** The group a section belongs to, or null for a section the user may not see. */
    public static function groupOf(string $section): ?string
    {
        return static::visible()[$section]['group'] ?? null;
    }

    /**
     * @param  Closure(): string  $label
     * @param  list<class-string>  $widgets
     * @param  Closure(): array<int, mixed>  $filters  extra filter fields, shown when only this section is selected
     * @param  Closure(): bool  $visible
     * @param  (Closure(): list<array{key: string, label: string, count: int, url: ?string, tone: string}>)|null  $attention  what needs someone today (Needs attention and the greeting's summary line); `key` is the stable name the mobile app reads, never shown
     * @param  (Closure(): list<array{label: string, url: string, icon: string}>)|null  $actions  quick "new" actions for the greeting
     * @param  (Closure(Carbon, Carbon): array<string, float>)|null  $today  this section's figures for the mobile app's day, keyed by the app's own names
     */
    public static function register(string $key, Closure $label, array $widgets, Closure $filters, Closure $visible, int $sort = 0, ?string $headline = null, ?Closure $attention = null, ?Closure $actions = null, int $columns = 3, ?string $group = null, ?Closure $today = null): void
    {
        static::$sections[$key] = [
            // The Overview tab this section sits under (DB-10, user
            // 2026-12-13: "group sales and purchases to one page, and also
            // all under operations; Accounting stands on its own"). Each
            // module names its own group, so no module names another. A
            // module that names none is operational, the catch-all the user
            // asked for.
            'group'     => in_array($group, static::GROUPS, true) ? $group : self::GROUP_OPERATIONS,
            // Grid columns on a wide screen when this section's tab is open
            // (DB-4, 2026-11-23). Six lets a section lay breakdowns three to
            // a row and lists two to a row; the default keeps every other
            // section's widgets exactly as wide as before.
            'columns'   => $columns,
            'label'     => $label,
            'widgets'   => $widgets,
            'filters'   => $filters,
            'visible'   => $visible,
            'sort'      => $sort,
            // The section's card in the "At a glance" row, shown first.
            'headline'  => $headline,
            'attention' => $attention,
            'actions'   => $actions,
            'today'     => $today,
        ];
    }

    /**
     * Every visible section's open items, only those with something to do.
     * One source for the Needs attention list and the greeting's summary,
     * so the two never disagree.
     *
     * @param  list<string>|null  $only  section keys to keep; null keeps every visible section
     * @return list<array{key?: string, label: string, count: int, url: ?string, tone: string}>
     */
    public static function attentionItems(?array $only = null): array
    {
        $items = [];

        foreach (static::visible() as $key => $section) {
            // A group tab lists only its own sections' items (DB-10).
            if ($only !== null && ! in_array($key, $only, true)) {
                continue;
            }

            foreach ((($section['attention'] ?? null) ?: fn (): array => [])() as $item) {
                if (($item['count'] ?? 0) > 0) {
                    $items[] = $item;
                }
            }
        }

        return $items;
    }

    /**
     * The visible sections' figures for one day (mobile app, 2026-12-19).
     * Read through visible(), so the module switch, the page permission and
     * the money switch decide here as on the web; a hidden section's figure
     * is absent, never zero.
     *
     * @return array<string, float>
     */
    public static function todayFigures(Carbon $start, Carbon $end): array
    {
        $figures = [];

        foreach (static::visible() as $section) {
            $figures += ((($section['today'] ?? null) ?: fn (): array => [])($start, $end));
        }

        return $figures;
    }

    /**
     * @return list<array{label: string, url: string, icon: string}>
     */
    public static function quickActions(): array
    {
        $actions = [];

        foreach (static::visible() as $section) {
            array_push($actions, ...((($section['actions'] ?? null) ?: fn (): array => [])()));
        }

        return $actions;
    }

    /**
     * The sections the current user may see, in display order.
     *
     * @return array<string, array{label: Closure, widgets: list<class-string>, filters: Closure, visible: Closure, sort: int}>
     */
    public static function visible(): array
    {
        // The user's dashboard switches (user, 2026-11-20): none at all, or
        // none of the money sections. Supersedes "no dashboard permission of
        // its own" (2026-11-13) for these two switches only.
        if (! DashboardAccess::mayViewDashboards()) {
            return [];
        }

        $sections = array_filter(static::$sections, fn (array $section): bool => (bool) ($section['visible'])());

        if (! DashboardAccess::mayViewMoney()) {
            $sections = array_diff_key($sections, array_flip(DashboardAccess::MONEY_SECTIONS));
        }

        uasort($sections, fn (array $a, array $b): int => $a['sort'] <=> $b['sort']);

        return $sections;
    }

    public static function forget(string $key): void
    {
        unset(static::$sections[$key]);
    }

    public static function flush(): void
    {
        static::$sections = [];
    }
}
