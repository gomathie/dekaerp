<?php

namespace Systems365\Assistant\Ai;

use Illuminate\Support\Facades\Route;
use Systems365\Security\Models\User;

/**
 * What one question's tools share: who is asking, in which company, and the
 * links our own code built while answering.
 *
 * The answer shows only the links collected here (plan §5, "links are only
 * those our code built"). Addresses the model writes are removed by
 * AnswerRenderer, so a guide article or an injected record text cannot send
 * the person anywhere we did not choose.
 */
class ToolContext
{
    /**
     * @var array<string, array{title: string, url: string, kind: string}>
     */
    protected array $sources = [];

    /**
     * @var list<array{label: string, value: string, url: ?string}>
     */
    protected array $figures = [];

    /**
     * Steps, tables and charts, in the order the tools added them.
     *
     * @var list<array<string, mixed>>
     */
    protected array $blocks = [];

    /**
     * An answer is short; a model that keeps calling tools must not fill the
     * panel with blocks.
     */
    public const MAX_BLOCKS = 4;

    public const MAX_TABLE_ROWS = 10;

    protected bool $usedCompanyData = false;

    public function __construct(
        public readonly User $user,
        public readonly int $companyId,
        public readonly bool $dataTools,
        public readonly bool $procedureText = false,
    ) {}

    public function addSource(string $kind, string $title, string $url): void
    {
        $this->sources[$url] = ['title' => $title, 'url' => $url, 'kind' => $kind];
    }

    /**
     * A link to a resource's list, only when its route exists. Some resources
     * register conditionally, and a link built without the check took every
     * dashboard down once (protected decision, 2026-12-03, DEKAERP-2J).
     *
     * @param  class-string  $resource
     * @param  array<string, mixed>  $parameters
     */
    public function addResourceSource(string $title, string $resource, array $parameters = []): void
    {
        if (! Route::has($resource::getRouteBaseName().'.index') || ! $resource::canViewAny()) {
            return;
        }

        $this->addSource('page', $title, $resource::getUrl('index', $parameters));
    }

    /**
     * A figure card shown above the answer (2026-12-14, after OpenUI's
     * "closed component library"): the tool, not the model, decides what is
     * shown, so a card always says exactly what our own query counted. The
     * model may describe the figure in words; it cannot add, change or link a
     * card. The link is built like a source (route checked, list permission).
     *
     * @param  class-string|null  $resource
     * @param  array<string, mixed>  $parameters
     */
    public function addFigure(string $label, string $value, ?string $resource = null, array $parameters = []): void
    {
        $this->figures[] = ['label' => $label, 'value' => $value, 'url' => $this->listUrl($resource, $parameters)];
    }

    /**
     * @return list<array{label: string, value: string, url: ?string}>
     */
    public function figures(): array
    {
        return $this->figures;
    }

    /**
     * Numbered steps (ShowSteps). The text is the model's, shown escaped; a
     * step's link is only ever a page of the person's own menu, resolved by
     * our code (FindPage::menu()), never an address the model wrote.
     *
     * @param  list<array{text: string, url: ?string, page: ?string}>  $steps
     */
    public function addSteps(array $steps): bool
    {
        return $this->addBlock(['type' => 'steps', 'items' => array_values($steps)]);
    }

    /**
     * A table a figure tool built from this company's records (user,
     * 2026-12-14: names are shown to the person only). The rows never go to
     * the AI provider: the tool returns counts to the model, and the rows
     * only reach the panel through here.
     *
     * @param  list<string>  $columns
     * @param  list<list<string>>  $rows
     * @param  class-string|null  $resource
     * @param  array<string, mixed>  $parameters
     */
    public function addTable(string $title, array $columns, array $rows, int $total, ?string $resource = null, array $parameters = []): bool
    {
        return $this->addBlock([
            'type'    => 'table',
            'title'   => $title,
            'columns' => array_values($columns),
            'rows'    => array_slice(array_values($rows), 0, self::MAX_TABLE_ROWS),
            'more'    => max(0, $total - min(count($rows), self::MAX_TABLE_ROWS)),
            'url'     => $this->listUrl($resource, $parameters),
        ]);
    }

    /**
     * A chart our own measure computed (DrawChart, ChartMeasures). The model
     * chose the measure and the period from a closed list; every value is
     * ours.
     *
     * @param  list<string>  $labels
     * @param  list<float>  $values
     * @param  list<string>  $display
     */
    public function addChart(string $title, string $summary, array $labels, array $values, array $display): bool
    {
        return $this->addBlock([
            'type'    => 'chart',
            'title'   => $title,
            'summary' => $summary,
            'labels'  => array_values($labels),
            'values'  => array_values($values),
            'display' => array_values($display),
        ]);
    }

    /**
     * What the panel draws above the answer: the figure cards first, then
     * steps, tables and charts in the order they were added.
     *
     * @return list<array<string, mixed>>
     */
    public function blocks(): array
    {
        $figures = $this->figures === [] ? [] : [['type' => 'figures', 'items' => $this->figures]];

        return [...$figures, ...$this->blocks];
    }

    /**
     * @param  array<string, mixed>  $block
     */
    protected function addBlock(array $block): bool
    {
        if (count($this->blocks) >= self::MAX_BLOCKS) {
            return false;
        }

        $this->blocks[] = $block;

        return true;
    }

    /**
     * @param  class-string|null  $resource
     * @param  array<string, mixed>  $parameters
     */
    protected function listUrl(?string $resource, array $parameters = []): ?string
    {
        if ($resource === null || ! Route::has($resource::getRouteBaseName().'.index') || ! $resource::canViewAny()) {
            return null;
        }

        return $resource::getUrl('index', $parameters);
    }

    /**
     * Called by every tool that reads this company's records or procedures. An
     * answer marked this way is never turned into a saved answer for every
     * company (AnswerLearning).
     */
    public function markCompanyData(): void
    {
        $this->usedCompanyData = true;
    }

    public function usedCompanyData(): bool
    {
        return $this->usedCompanyData;
    }

    /**
     * @return array<int, array{title: string, url: string, kind: string}>
     */
    public function sources(): array
    {
        return array_values($this->sources);
    }
}
