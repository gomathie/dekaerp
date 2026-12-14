<?php

namespace Systems365\Assistant\Ai\Tools;

use Filament\Clusters\Cluster;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Systems365\Assistant\Ai\ToolContext;
use Throwable;

/**
 * "Take me there" (phase A2). Looks up a page in the person's own menu.
 *
 * The menu is Filament's navigation for this request: it already holds only
 * the pages this person may open in this company (each page's canAccess(),
 * the module grants, the dashboard switches). So the link offered is one the
 * person could have clicked anyway, built by Filament, never by the model.
 */
class FindPage implements Tool
{
    public function __construct(protected ToolContext $context) {}

    public function description(): Stringable|string
    {
        return 'Find a page in this person\'s DEKA menu by name, for example "invoices" or "purchase orders". Returns the menu path. Only pages this person may open are listed. A link to the page is shown to the person automatically.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('The page to find, in the person\'s language or English')->required(),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $needle = mb_strtolower(trim(mb_substr((string) $request->string('name'), 0, 100)));

        if (mb_strlen($needle) < 2) {
            return 'Give the name of a page.';
        }

        $matches = array_values(array_filter(
            static::menu(),
            fn (array $page): bool => str_contains(mb_strtolower($page['label']), $needle)
                || str_contains(mb_strtolower($page['group'].' '.$page['label']), $needle),
        ));

        if ($matches === []) {
            return 'No page with that name is in this person\'s menu.';
        }

        foreach (array_slice($matches, 0, 3) as $page) {
            $this->context->addSource('page', trim($page['group'].' › '.$page['label'], ' ›'), $page['url']);
        }

        return collect(array_slice($matches, 0, 3))
            ->map(fn (array $page): string => 'Menu: '.trim($page['group'].' › '.$page['label'], ' ›'))
            ->implode("\n");
    }

    /**
     * @return array<int, array{group: string, label: string, url: string}>
     */
    public static function menu(): array
    {
        $panel = Filament::getCurrentPanel();

        try {
            $navigation = $panel?->getNavigation() ?? [];
        } catch (Throwable $exception) {
            report($exception);

            return [];
        }

        $pages = [];

        foreach ($navigation as $group) {
            if (! $group instanceof NavigationGroup) {
                continue;
            }

            $groupLabel = (string) ($group->getLabel() ?? '');

            foreach ($group->getItems() as $item) {
                if (! $item instanceof NavigationItem || ! $item->isVisible() || blank($item->getUrl())) {
                    continue;
                }

                $pages[] = ['group' => $groupLabel, 'label' => (string) $item->getLabel(), 'url' => (string) $item->getUrl()];

                foreach ($item->getChildItems() as $child) {
                    if ($child instanceof NavigationItem && $child->isVisible() && filled($child->getUrl())) {
                        $pages[] = ['group' => $groupLabel, 'label' => (string) $child->getLabel(), 'url' => (string) $child->getUrl()];
                    }
                }
            }
        }

        return [...$pages, ...static::clusterPages($panel, $pages)];
    }

    /**
     * The pages inside each cluster of the person's menu.
     *
     * The panel's navigation holds a cluster as one entry ("Invoices ›
     * Customers"); the pages in it (Payments, Credit notes) are only its tabs.
     * Without them Deka AI told a Super Admin there was no Payments page in
     * their menu (production, 2026-12-15). A cluster is read only when its own
     * entry is in this person's menu, and each page in it passes the same two
     * checks Filament uses for the cluster's tabs (shouldRegisterNavigation(),
     * canAccess()), so nothing is listed that the tabs would not show.
     *
     * @param  array<int, array{group: string, label: string, url: string}>  $menu
     * @return array<int, array{group: string, label: string, url: string}>
     */
    protected static function clusterPages(?Panel $panel, array $menu): array
    {
        if (! $panel instanceof Panel) {
            return [];
        }

        $entries = collect($menu)->keyBy('url');
        $pages = [];

        foreach ($panel->getClusters() as $cluster) {
            if (! is_subclass_of($cluster, Cluster::class)) {
                continue;
            }

            try {
                $entry = $entries->get($cluster::getUrl());

                if ($entry === null) {
                    continue;
                }

                $path = trim($entry['group'].' › '.$entry['label'], ' ›');

                foreach ($panel->getClusteredComponents($cluster) as $component) {
                    if (! is_string($component) || ! $component::shouldRegisterNavigation() || ! $component::canAccess()) {
                        continue;
                    }

                    foreach ($component::getNavigationItems() as $item) {
                        if ($item instanceof NavigationItem && $item->isVisible() && filled($item->getUrl())) {
                            $pages[] = ['group' => $path, 'label' => (string) $item->getLabel(), 'url' => (string) $item->getUrl()];
                        }
                    }
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $pages;
    }
}
