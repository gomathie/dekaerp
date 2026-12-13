<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Systems365\Assistant\Ai\DekaAgent;
use Systems365\Assistant\Filament\Pages\SavedAnswers;
use Systems365\Assistant\Livewire\AskDekaPanel;
use Systems365\Assistant\Models\Message;
use Systems365\Assistant\Models\SavedAnswer;
use Systems365\Assistant\Services\AssistantService;
use Systems365\Assistant\Support\GuidePassages;
use Systems365\Security\Models\User;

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
