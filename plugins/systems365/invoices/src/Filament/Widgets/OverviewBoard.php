<?php

namespace Systems365\Invoice\Filament\Widgets;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\Support\Filament\Contributions\DashboardCardRegistry;
use Throwable;

/**
 * The Overview's All tab as one board (mockup approved by the user,
 * 2026-11-13, after the most-viewed ERP dashboards on Dribbble): one panel
 * per module holding its figures, a small visual per figure and, for
 * Invoices, the list to act on.
 *
 * Layout: a main column (Sales, money in and out, Purchases) and a side
 * column (Needs attention, Invoices). A company without a module simply has
 * no panel for it and the column closes up; with only one column's panels,
 * that column takes the full width (user: "render cleanly when modules are
 * not active").
 *
 * Each section computes its own figures in its own plugin (the `panel()`
 * method on the headline widget it registered), so Invoices never names
 * Sales or Purchases. A panel whose query fails is reported and left out.
 * Refreshes every 5 minutes (user, 2026-11-13).
 */
class OverviewBoard extends Widget
{
    use InteractsWithPageFilters;

    /** The sections that have a panel on the board. */
    public const SECTIONS = ['sales', 'purchases', 'invoices'];

    protected string $view = 'invoices::filament.widgets.overview-board';

    protected static bool $isLazy = false;

    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return OverviewRegistry::visible() !== [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $filters = $this->pageFilters ?? [];

        // On a group tab (DB-10) the board leads the page with that group's
        // panels and Needs attention items only; on All, every section.
        $chosen = (array) ($filters['sections'] ?? []);
        $sections = $chosen === []
            ? OverviewRegistry::visible()
            : array_intersect_key(OverviewRegistry::visible(), array_flip($chosen));

        $panels = [];

        foreach (self::SECTIONS as $key) {
            $class = $sections[$key]['headline'] ?? null;

            if ($class === null || ! method_exists($class, 'panel')) {
                continue;
            }

            try {
                $panels[$key] = app($class)->panel($filters);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        // Expenses sit with Invoices & bills, so they follow that section.
        $invoiceHeadline = $sections['invoices']['headline'] ?? null;

        if ($invoiceHeadline !== null && method_exists($invoiceHeadline, 'expensesPanel')) {
            try {
                if ($expenses = app($invoiceHeadline)->expensesPanel($filters)) {
                    $panels['expenses'] = $expenses;
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return [
            'layout'       => $chosen === [] ? 'all' : 'group',
            'panels'       => $panels,
            'kpis'         => $chosen === [] ? [] : $this->groupFigures($sections, $panels, $filters),
            'attention'    => OverviewRegistry::attentionItems($chosen === [] ? null : array_keys($sections)),
            'showCashFlow' => array_key_exists('invoices', $sections) && OverviewCashFlowChart::canView(),
            'filters'      => $filters,
            'updatedAt'    => now(),
        ];
    }

    /**
     * A dot per module on a group tab, as in the approved mockup (DB-10).
     * Unknown modules are grey.
     */
    public const MODULE_COLOURS = [
        'sales'       => '#d97706',
        'purchases'   => '#0ea5e9',
        'invoices'    => '#8b5cf6',
        'expenses'    => '#8b5cf6',
        'inventory'   => '#10b981',
        'logistics'   => '#0891b2',
        'projects'    => '#6366f1',
        'recruitment' => '#f43f5e',
        'accounting'  => '#d97706',
    ];

    /**
     * The headline figure cards of a group tab (DB-10 refinement, approved
     * mockup): every figure of the group's panels, then one card per module
     * card, its first item as the figure and the rest as the note. Built only
     * from what each module already computes; nothing is counted twice.
     *
     * @param  array<string, array<string, mixed>>  $sections
     * @param  array<string, array<string, mixed>>  $panels
     * @param  array<string, mixed>  $filters
     * @return list<array{module: string, colour: string, label: string, value: string, url: ?string, trend: ?array<string, string>, note: ?string, tone: ?string, viz: ?array<string, mixed>}>
     */
    protected function groupFigures(array $sections, array $panels, array $filters): array
    {
        $figures = [];

        foreach (['sales', 'purchases', 'expenses'] as $key) {
            $panel = $panels[$key] ?? null;

            if ($panel === null) {
                continue;
            }

            foreach ($panel['metrics'] ?? [] as $metric) {
                $figures[] = [
                    'module' => (string) $panel['label'],
                    'colour' => self::MODULE_COLOURS[$key],
                    'label'  => (string) $metric['label'],
                    'value'  => (string) $metric['value'],
                    'url'    => $panel['url'] ?? null,
                    'trend'  => $metric['trend'] ?? null,
                    'note'   => filled($metric['detail'] ?? null) ? (string) $metric['detail'] : null,
                    'tone'   => null,
                    'viz'    => $metric['viz'] ?? null,
                ];
            }
        }

        foreach (DashboardCardRegistry::visible($filters) as $card) {
            if (! array_key_exists($card['key'], $sections) || ($card['items'] ?? []) === []) {
                continue;
            }

            // A module card is one figure card here, its first item the figure
            // and the rest its note, unless an item asks for a card of its own
            // (`own_figure`): Accounting's tab otherwise held a single card in
            // a wide row (2026-12-13, user). The All tab ignores the key. The
            // bar belongs to the module's first figure only.
            $groups = [];

            foreach ($card['items'] as $index => $item) {
                if ($index === 0 || ($item['own_figure'] ?? false)) {
                    $groups[] = [];
                }

                $groups[array_key_last($groups)][] = $item;
            }

            foreach ($groups as $position => $items) {
                [$first, $rest] = [$items[0], array_slice($items, 1)];
                $bar = $position === 0 ? ($card['bar'] ?? null) : null;

                $figures[] = [
                    'module' => (string) $card['label'],
                    'colour' => self::MODULE_COLOURS[$card['key']] ?? '#94a3b8',
                    'label'  => (string) $first['label'],
                    'value'  => (string) $first['value'],
                    'url'    => array_key_exists('url', $first) ? $first['url'] : ($card['url'] ?? null),
                    'trend'  => null,
                    'note'   => $rest === [] ? null : implode(' · ', array_map(fn (array $item): string => $item['label'].' '.$item['value'], $rest)),
                    'tone'   => $first['tone'] ?? null,
                    'viz'    => $bar === null ? null : ['type' => 'progress', 'percent' => (float) $bar['percent'], 'tone' => (string) $bar['tone'], 'caption' => (string) $bar['caption']],
                ];
            }
        }

        return $figures;
    }
}
