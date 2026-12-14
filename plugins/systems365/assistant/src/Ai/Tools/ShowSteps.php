<?php

namespace Systems365\Assistant\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Systems365\Assistant\Ai\ToolContext;

/**
 * Shows a "how do I" answer as numbered steps (AI blocks, user 2026-12-14:
 * "build the AI blocks: steps, table and chart").
 *
 * The model writes each step's text, which the panel prints escaped, and may
 * name a page for it. The page is looked up in the person's own menu
 * (FindPage::menu(): only pages they may open in this company) and the link
 * is Filament's. A page name that is not in that menu gets no link: the model
 * can never choose an address.
 */
class ShowSteps implements Tool
{
    public const MAX_STEPS = 8;

    public const MAX_TEXT = 200;

    public function __construct(protected ToolContext $context) {}

    public function description(): Stringable|string
    {
        return 'Show the person numbered steps for a "how do I" answer, after reading the guide. Give each step a short instruction and, when the step starts on a page of the DEKA menu, that page\'s name (for example "Invoices"); a link is added only if the page is in this person\'s menu. Use it once per answer, with 2 to 8 steps. Do not repeat the steps in your text.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'steps' => $schema->array()
                ->min(2)
                ->max(self::MAX_STEPS)
                ->items($schema->object([
                    'text' => $schema->string()->max(self::MAX_TEXT)->description('The step, in the person\'s language')->required(),
                    'page' => $schema->string()->max(100)->description('Optional: the menu page the step starts on'),
                ]))
                ->required(),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $given = $request['steps'] ?? null;

        if (! is_array($given)) {
            return 'Give the steps as a list.';
        }

        $menu = FindPage::menu();
        $steps = [];

        foreach (array_slice(array_values($given), 0, self::MAX_STEPS) as $step) {
            $text = is_array($step) ? trim(mb_substr(static::oneLine((string) ($step['text'] ?? '')), 0, self::MAX_TEXT)) : '';

            if ($text === '') {
                continue;
            }

            $page = is_array($step) && is_string($step['page'] ?? null) ? static::pageIn($menu, $step['page']) : null;

            $steps[] = [
                'text' => $text,
                'url'  => $page['url'] ?? null,
                'page' => $page === null ? null : trim($page['group'].' › '.$page['label'], ' ›'),
            ];
        }

        if (count($steps) < 2) {
            return 'Give at least two steps.';
        }

        if (! $this->context->addSteps($steps)) {
            return 'This answer already shows enough; answer in text.';
        }

        $linked = count(array_filter($steps, fn (array $step): bool => $step['url'] !== null));

        return 'Shown to the person: '.count($steps).' steps, '.$linked.' with a link to a page. Do not repeat them; add only a short sentence if needed.';
    }

    /**
     * The menu page the model named: the exact label first, then the only
     * page whose label contains the name. Anything less sure gets no link.
     *
     * @param  array<int, array{group: string, label: string, url: string}>  $menu
     * @return array{group: string, label: string, url: string}|null
     */
    public static function pageIn(array $menu, string $name): ?array
    {
        $needle = mb_strtolower(trim(mb_substr($name, 0, 100)));

        if (mb_strlen($needle) < 2) {
            return null;
        }

        foreach ($menu as $page) {
            if (mb_strtolower($page['label']) === $needle || mb_strtolower(trim($page['group'].' › '.$page['label'], ' ›')) === $needle) {
                return $page;
            }
        }

        $matches = array_values(array_filter($menu, fn (array $page): bool => str_contains(mb_strtolower($page['label']), $needle)));

        return count($matches) === 1 ? $matches[0] : null;
    }

    protected static function oneLine(string $text): string
    {
        return (string) preg_replace('/\s+/u', ' ', $text);
    }
}
