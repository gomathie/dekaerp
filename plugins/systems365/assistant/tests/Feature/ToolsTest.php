<?php

use Laravel\Ai\Tools\Request;
use Systems365\Assistant\Ai\DekaAgent;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Assistant\Ai\Tools\ApiReferenceTool;
use Systems365\Assistant\Ai\Tools\LateTransfers;
use Systems365\Assistant\Ai\Tools\OverdueInvoices;
use Systems365\Assistant\Ai\Tools\PurchasesToReceive;
use Systems365\Assistant\Ai\Tools\ReadArticle;
use Systems365\Assistant\Ai\Tools\SearchGuide;
use Systems365\Assistant\Support\AnswerRenderer;
use Systems365\Security\Filament\Resources\CompanyResource;
use Systems365\Support\Enums\GuideAudience;
use Systems365\Support\Services\GuideLibrary;

require_once __DIR__.'/../Helpers/AssistantHelper.php';

beforeEach(function (): void {
    AssistantHelper::install();
    FilamentHelper::bootAdminPanel();
});

function assistantToolNames(DekaAgent $agent): array
{
    return collect($agent->tools())->map(fn (object $tool): string => $tool::class)->all();
}

it('does not read an administrator article to a clerk', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $clerk = AssistantHelper::user($company);

    $library = app(GuideLibrary::class);
    $adminCategory = collect($library->categories())
        ->first(fn (array $category): bool => $library->audienceOf($category) === GuideAudience::Admin);

    expect($adminCategory)->not->toBeNull();

    $adminArticleId = (string) $adminCategory['items'][0]['id'];
    $context = new ToolContext($clerk, $company->id, false);

    $answer = (string) (new ReadArticle($context))->handle(new Request(['id' => $adminArticleId]));

    expect($answer)->toBe('There is no article with this id that this person may read.')
        ->and($context->sources())->toBe([])
        ->and(collect(SearchGuide::rank((string) $adminCategory['items'][0]['title']))->pluck('id')->all())
        ->not->toContain($adminArticleId);
});

it('reads a user article and records it as the source', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $clerk = AssistantHelper::user($company);

    $library = app(GuideLibrary::class);
    $article = $library->visible()[0]['items'][0];
    $context = new ToolContext($clerk, $company->id, false);

    $answer = (string) (new ReadArticle($context))->handle(new Request(['id' => (string) $article['id']]));

    expect($answer)->toContain('Title: ')
        ->and($context->sources())->toHaveCount(1)
        ->and($context->sources()[0]['url'])->toContain('article='.urlencode((string) $article['id']));
});

it('offers figures only after the company agreed, and only to someone who may see them', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $clerk = AssistantHelper::user($company);

    $withoutConsent = new DekaAgent(new ToolContext($clerk, $company->id, false));
    $withConsent = new DekaAgent(new ToolContext($clerk, $company->id, true));

    $dataTools = [OverdueInvoices::class, LateTransfers::class, PurchasesToReceive::class];

    expect(array_intersect(assistantToolNames($withoutConsent), $dataTools))->toBe([])
        // No invoice, transfer or purchase permission: no figures either.
        ->and(array_intersect(assistantToolNames($withConsent), $dataTools))->toBe([]);
});

it('offers the API reference only to an administrator', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $clerk = AssistantHelper::user($company);

    expect(assistantToolNames(new DekaAgent(new ToolContext($clerk, $company->id, false))))
        ->not->toContain(ApiReferenceTool::class);
});

it('escapes answers and drops every link the model wrote', function (): void {
    $html = (string) AnswerRenderer::toHtml("Steps:\n- Open **Sales**\n- Click [here](javascript:alert(1))\n\n<img src=x onerror=alert(1)> www.evil.example/x https://evil.example");

    expect($html)->toContain('<strong>Sales</strong>')
        ->toContain('<li>')
        ->toContain('here')
        ->not->toContain('javascript:')
        ->not->toContain('<img')
        ->not->toContain('evil.example')
        ->toContain('&lt;img');
});

it('keeps a figure card exactly as the tool counted it, and links it only to a list the person may open', function (): void {
    // Figure cards (2026-12-14, after OpenUI's closed component library): the
    // tool decides the card, never the model, and the link is checked like a
    // source. A clerk may not open the companies list, so that card has none.
    $company = AssistantHelper::enable(AssistantHelper::company());
    $clerk = AssistantHelper::user($company);
    $this->actingAs($clerk);

    $context = new ToolContext($clerk, $company->id, true);
    $context->addFigure('Overdue invoices', '3', CompanyResource::class);
    $context->addFigure('Still owed', 'GH₵ 120.00');

    expect($context->figures())->toBe([
        ['label' => 'Overdue invoices', 'value' => '3', 'url' => null],
        ['label' => 'Still owed', 'value' => 'GH₵ 120.00', 'url' => null],
    ]);
});
