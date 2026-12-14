<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use Systems365\Assistant\Ai\DekaAgent;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Assistant\Ai\Tools\ReadArticle;
use Systems365\Assistant\Ai\Tools\SearchGuide;
use Systems365\Assistant\Filament\Pages\SavedAnswers;
use Systems365\Assistant\Jobs\PrepareSavedAnswer;
use Systems365\Assistant\Livewire\AskDekaPanel;
use Systems365\Assistant\Models\Message;
use Systems365\Assistant\Models\SavedAnswer;
use Systems365\Assistant\Services\AssistantService;
use Systems365\Assistant\Support\GuidePassages;
use Systems365\Security\Models\User;
use Systems365\Support\Services\GuideLibrary;

require_once __DIR__.'/../Helpers/AssistantHelper.php';

/**
 * User, 2026-12-14: without AI, Deka AI answers with a Super Admin's written
 * answer, else the guide passage that covers the question, else only the
 * matching articles. Nothing is sent to a provider and no tokens count.
 */
beforeEach(function (): void {
    AssistantHelper::install();
    FilamentHelper::bootAdminPanel();
    AssistantHelper::fakeAnswers([]);
    config(['ai.providers.anthropic.key' => null]);
});

function savedAnswer(array $attributes = []): SavedAnswer
{
    $answer = new SavedAnswer;
    $answer->forceFill([
        'question'  => 'How do I add a new user?',
        'answer'    => 'Open Settings, then Users, and press New user.',
        'locale'    => 'en',
        'audience'  => 'user',
        'is_active' => true,
        ...$attributes,
    ])->save();

    return $answer;
}

it('answers with the guide passage that covers the question', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);

    $answer = app(AssistantService::class)->ask($user, $company->id, 'How do I record a part payment on an invoice?')['answer'];

    expect($answer->provider)->toBe(Message::PROVIDER_GUIDE)
        ->and($answer->model)->toBe(Message::MODEL_GUIDE_PASSAGE)
        ->and($answer->content)->toStartWith('**')
        ->and(mb_strtolower($answer->content))->toContain('payment')
        ->and($answer->input_tokens + $answer->output_tokens)->toBe(0)
        // The passage's own article is the first link, to read the rest.
        ->and($answer->sources[0]['kind'])->toBe('guide')
        ->and($answer->sources[0]['url'])->toContain('article=')
        ->and(collect($answer->sources)->pluck('url')->duplicates())->toBeEmpty();

    Livewire::test(AskDekaPanel::class)
        ->set('conversationId', $answer->conversation_id)
        ->assertSee(__('assistant::assistant.guide-only.answered'));

    DekaAgent::assertNeverPrompted();
});

it('never answers a clerk with a passage from an administrator\'s article', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    AssistantHelper::user($company);

    // "Company profile and letterhead" is an administrator article.
    $passage = GuidePassages::best('company profile letterhead tax identifiers');

    expect($passage === null || ! str_starts_with($passage['articleId'], 'admin-'))->toBeTrue();
});

it('gives no passage for a question that shares only one word with the guide', function (): void {
    AssistantHelper::user(AssistantHelper::company());

    expect(GuidePassages::best('zebra invoice xylophone quasar'))->toBeNull();
});

it('answers with a saved answer first and counts its use', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);
    $saved = savedAnswer(['phrases' => "create a login for a colleague\ninvite someone"]);

    $answer = app(AssistantService::class)->ask($user, $company->id, 'how can I add users?')['answer'];

    expect($answer->model)->toBe(Message::MODEL_SAVED_ANSWER)
        ->and($answer->content)->toBe('Open Settings, then Users, and press New user.')
        ->and($saved->fresh()->times_used)->toBe(1);

    // Another way of asking it, matched on its own.
    expect(app(AssistantService::class)->ask($user, $company->id, 'How do I create a login for my colleague?')['answer']->model)
        ->toBe(Message::MODEL_SAVED_ANSWER);
});

it('keeps a saved answer to its audience, its language and its switch', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);

    savedAnswer(['audience' => 'admin', 'answer' => 'Administrators only.']);
    savedAnswer(['locale' => 'fr', 'answer' => 'En français.']);
    savedAnswer(['is_active' => false, 'answer' => 'Switched off.']);

    expect(SavedAnswer::bestFor('How do I add a new user?', $user, 'en'))->toBeNull()
        ->and(SavedAnswer::bestFor('How do I add a new user?', $user, 'fr')?->answer)->toBe('En français.');
});

it('does not give a saved answer to a question that only shares a word', function (): void {
    $user = AssistantHelper::user(AssistantHelper::company());
    savedAnswer(['question' => 'How do I record a part payment on an invoice?']);

    expect(SavedAnswer::bestFor('invoice', $user, 'en'))->toBeNull()
        ->and(SavedAnswer::bestFor('Why is my invoice total wrong after changing the tax?', $user, 'en'))->toBeNull();
});

it('shows a saved answer escaped and without links', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);
    savedAnswer(['answer' => '<script>alert(1)</script> See [this page](https://evil.example) or https://evil.example/x']);

    $answer = app(AssistantService::class)->ask($user, $company->id, 'How do I add a new user?')['answer'];

    Livewire::test(AskDekaPanel::class)
        ->set('conversationId', $answer->conversation_id)
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSeeHtml('evil.example')
        ->assertSee('this page');
});

it('generates the saved answers page permission and keeps the page to Super Admins', function (): void {
    $generated = collect(FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all();

    expect($generated)->toContain('page_assistant_saved_answers');

    AssistantHelper::user(AssistantHelper::company(), ['page_assistant_saved_answers']);

    expect(SavedAnswers::canAccess())->toBeFalse();
});

it('lets a Super Admin write a saved answer', function (): void {
    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    SecurityHelper::grantPermissions($admin, ['page_assistant_saved_answers']);
    Auth::shouldUse('web');
    Auth::guard('web')->login($admin);
    FilamentHelper::bootAdminPanel();

    expect(SavedAnswers::canAccess())->toBeTrue();

    Livewire::test(SavedAnswers::class)
        ->callTableAction('create', data: [
            'question'  => 'How do I print an invoice?',
            'phrases'   => "print invoice\ndownload invoice pdf",
            'answer'    => 'Open the invoice and press Print.',
            'locale'    => 'en',
            'audience'  => 'user',
            'is_active' => true,
        ])
        ->assertHasNoTableActionErrors();

    $saved = SavedAnswer::query()->where('question', 'How do I print an invoice?')->firstOrFail();

    expect($saved->created_by_id)->toBe($admin->id)
        ->and($saved->phrasings())->toBe(['How do I print an invoice?', 'print invoice', 'download invoice pdf']);
});

/**
 * User, 2026-12-14: "build both, show the notice to users". AI answers become
 * saved answers in two ways, both as switched-off drafts a Super Admin reads
 * first: answers a person marked Helpful (learned), and answers the AI wrote
 * about each guide article on request (prepared).
 */
function aiAnswerFor(User $user, int $companyId, string $question = 'How do I add a new user?', ?int $conversationId = null): Message
{
    config(['ai.providers.anthropic.key' => 'test-key']);
    AssistantHelper::fakeAnswers(['Open Settings, then Users, and press New user.']);

    return app(AssistantService::class)->ask($user, $companyId, $question, $conversationId)['answer'];
}

it('keeps a Helpful first answer as a switched-off draft for review', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);
    $answer = aiAnswerFor($user, $company->id);

    expect($answer->used_company_data)->toBeFalse();

    app(AssistantService::class)->rate($user, $company->id, $answer->id, true);
    app(AssistantService::class)->rate($user, $company->id, $answer->id, true);

    $drafts = SavedAnswer::query()->where('origin', SavedAnswer::ORIGIN_LEARNED)->get();

    expect($drafts)->toHaveCount(1)
        ->and($drafts->first()->is_active)->toBeFalse()
        ->and($drafts->first()->question)->toBe('How do I add a new user?')
        ->and($drafts->first()->audience)->toBe('user')
        ->and($drafts->first()->source_message_id)->toBe($answer->id)
        // Switched off: not given to anyone until a Super Admin turns it on.
        ->and(SavedAnswer::bestFor('How do I add a new user?', $user, 'en'))->toBeNull();
});

it('learns nothing from a follow-up, from company figures, or from Not helpful', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);
    $service = app(AssistantService::class);

    $first = aiAnswerFor($user, $company->id);
    $followUp = aiAnswerFor($user, $company->id, 'And for a second company?', $first->conversation_id);
    $service->rate($user, $company->id, $followUp->id, true);

    $service->rate($user, $company->id, $first->id, false);

    $withFigures = aiAnswerFor($user, $company->id, 'How many invoices are overdue?');
    Message::withoutGlobalScopes()->whereKey($withFigures->id)->update(['used_company_data' => true]);
    $service->rate($user, $company->id, $withFigures->id, true);

    // Answers from before 2026-12-14 have no record of it: treated as figures.
    $unknown = aiAnswerFor($user, $company->id, 'How do I print a delivery note?');
    Message::withoutGlobalScopes()->whereKey($unknown->id)->update(['used_company_data' => null]);
    $service->rate($user, $company->id, $unknown->id, true);

    expect(SavedAnswer::query()->count())->toBe(0);
});

it('deletes an unreviewed draft with the person\'s history, and keeps a reviewed one', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);
    $service = app(AssistantService::class);

    $kept = aiAnswerFor($user, $company->id);
    $service->rate($user, $company->id, $kept->id, true);
    $reviewed = SavedAnswer::query()->where('source_message_id', $kept->id)->firstOrFail();

    $dropped = aiAnswerFor($user, $company->id, 'How do I print an invoice?');
    $service->rate($user, $company->id, $dropped->id, true);

    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    $reviewed->markReviewedBy($admin);
    $reviewed->save();

    $service->clearHistory($user, $company->id);

    expect(SavedAnswer::query()->pluck('id')->all())->toBe([$reviewed->id])
        ->and($reviewed->fresh()->reviewed_by_id)->toBe($admin->id)
        ->and($reviewed->fresh()->source_message_id)->toBeNull();
});

it('tells people that Helpful answers may be read to improve answers', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    AssistantHelper::user($company);

    Livewire::test(AskDekaPanel::class)
        ->assertSee(__('assistant::assistant.panel.learning-notice'));
});

it('queues one prepared answer per guide article not prepared yet', function (): void {
    Bus::fake();

    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    Auth::shouldUse('web');
    Auth::guard('web')->login($admin);

    $articles = collect(app(GuideLibrary::class)->visible())->flatMap(fn (array $category): array => $category['items'] ?? []);
    $first = (string) $articles->first()['id'];

    savedAnswer(['article_id' => $first, 'origin' => SavedAnswer::ORIGIN_PREPARED, 'is_active' => false]);

    expect(SavedAnswers::prepare('en', $admin))->toBe($articles->count() - 1);

    Bus::assertDispatched(PrepareSavedAnswer::class, fn (PrepareSavedAnswer $job): bool => $job->locale === 'en' && $job->requestedById === $admin->id);
    Bus::assertNotDispatched(PrepareSavedAnswer::class, fn (PrepareSavedAnswer $job): bool => $job->articleId === $first);
});

it('prepares a switched-off answer from the guide only, for a Super Admin only', function (): void {
    config(['ai.providers.anthropic.key' => 'test-key']);
    AssistantHelper::fakeAnswers(['1. Open Settings.', '2. Never used.']);

    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    $article = collect(app(GuideLibrary::class)->categories())
        ->first(fn (array $category): bool => ($category['audience'] ?? 'user') === 'admin')['items'][0];

    $clerk = AssistantHelper::user(AssistantHelper::company());
    (new PrepareSavedAnswer((string) $article['id'], 'en', $clerk->id))->handle();

    expect(SavedAnswer::query()->count())->toBe(0);

    (new PrepareSavedAnswer((string) $article['id'], 'en', $admin->id))->handle();

    $prepared = SavedAnswer::query()->firstOrFail();

    expect($prepared->origin)->toBe(SavedAnswer::ORIGIN_PREPARED)
        ->and($prepared->is_active)->toBeFalse()
        ->and($prepared->article_id)->toBe((string) $article['id'])
        ->and($prepared->question)->toBe((string) $article['title'])
        // The article is for administrators, so the answer is too.
        ->and($prepared->audience)->toBe('admin')
        // Whoever was signed in before is signed in again.
        ->and(Auth::guard('web')->id())->toBe($clerk->id);

    // The guide tools only: no pages, no API reference, no figures.
    $tools = collect((new DekaAgent(new ToolContext($admin, 0, true), guideToolsOnly: true))->tools())->map(fn (object $tool): string => $tool::class)->all();

    expect($tools)->toBe([SearchGuide::class, ReadArticle::class]);
});

it('turns a reviewed draft on from the saved answers page', function (): void {
    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    SecurityHelper::grantPermissions($admin, ['page_assistant_saved_answers']);
    Auth::shouldUse('web');
    Auth::guard('web')->login($admin);
    FilamentHelper::bootAdminPanel();

    $draft = savedAnswer(['origin' => SavedAnswer::ORIGIN_PREPARED, 'is_active' => false]);

    Livewire::test(SavedAnswers::class)
        ->callTableAction('turn-on', $draft);

    expect($draft->fresh()->is_active)->toBeTrue()
        ->and($draft->fresh()->reviewed_by_id)->toBe($admin->id);
});
