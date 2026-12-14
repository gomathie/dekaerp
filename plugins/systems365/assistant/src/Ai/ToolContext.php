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

    protected bool $usedCompanyData = false;

    public function __construct(
        public readonly User $user,
        public readonly int $companyId,
        public readonly bool $dataTools,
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
        $url = null;

        if ($resource !== null && Route::has($resource::getRouteBaseName().'.index') && $resource::canViewAny()) {
            $url = $resource::getUrl('index', $parameters);
        }

        $this->figures[] = ['label' => $label, 'value' => $value, 'url' => $url];
    }

    /**
     * @return list<array{label: string, value: string, url: ?string}>
     */
    public function figures(): array
    {
        return $this->figures;
    }

    /**
     * Called by every figure tool when it reads this company's records. An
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
