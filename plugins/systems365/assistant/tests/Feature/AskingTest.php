<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\Usage;
use Laravel\Ai\Responses\TextResponse;
use Livewire\Livewire;
use Systems365\Assistant\Ai\DekaAgent;
use Systems365\Assistant\Exceptions\AssistantRefusal;
use Systems365\Assistant\Livewire\AskDekaPanel;
use Systems365\Assistant\Models\CompanySetting;
use Systems365\Assistant\Models\Conversation;
use Systems365\Assistant\Models\Message;
use Systems365\Assistant\Models\PlatformSetting;
use Systems365\Assistant\Services\AssistantService;
use Systems365\Assistant\Services\ProviderChain;

require_once __DIR__.'/../Helpers/AssistantHelper.php';

beforeEach(function (): void {
    AssistantHelper::install();
    FilamentHelper::bootAdminPanel();
});

function askRefusal(callable $ask): ?string
{
    try {
        $ask();
    } catch (AssistantRefusal $refusal) {
        return $refusal->reason;
    }

    return null;
}

it('answers a question and stores it with its token counts', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);

    AssistantHelper::fakeAnswers([
        new TextResponse('Open Sales, then Quotations.', new Usage(promptTokens: 120, completionTokens: 30), new Meta('anthropic', 'claude-haiku-5-5')),
    ]);

    $result = app(AssistantService::class)->ask($user, $company->id, 'How do I make a quotation?');

    expect($result['answer']->content)->toBe('Open Sales, then Quotations.')
        ->and($result['answer']->input_tokens)->toBe(120)
        ->and($result['answer']->output_tokens)->toBe(30)
        ->and($result['conversation']->company_id)->toBe($company->id)
        ->and(app(AssistantService::class)->usedThisMonth($company->id))->toBe(150);

    DekaAgent::assertPrompted('How do I make a quotation?');
});

it('refuses in the right order and sends nothing to a provider', function (): void {
    $company = AssistantHelper::company();
    $user = AssistantHelper::user($company);
    $service = app(AssistantService::class);

    AssistantHelper::fakeAnswers([]);

    expect(askRefusal(fn () => $service->ask($user, $company->id, 'Hello?')))->toBe('not-allowed');

    AssistantHelper::enable($company);
    PlatformSetting::current()->forceFill(['is_paused' => true])->save();
    expect(askRefusal(fn () => $service->ask($user, $company->id, 'Hello?')))->toBe('paused');

    PlatformSetting::current()->forceFill(['is_paused' => false])->save();
    expect(askRefusal(fn () => $service->ask($user, $company->id, '   ')))->toBe('empty')
        ->and(askRefusal(fn () => $service->ask($user, $company->id, str_repeat('a', 1001))))->toBe('too-long');

    DekaAgent::assertNeverPrompted();
});

it('answers with matching guide articles when no AI service is set up', function (): void {
    // User, 2026-12-10: Ask DEKA must still help without an AI key. No
    // provider is asked and no tokens count, so the budget does not apply.
    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);

    AssistantHelper::fakeAnswers([]);
    config(['ai.providers.anthropic.key' => null]);
    CompanySetting::forCompany($company->id)->forceFill(['monthly_token_budget' => 0])->save();

    $result = app(AssistantService::class)->ask($user, $company->id, 'How do I add a new user and record a part payment on an invoice?');

    $sources = collect($result['answer']->sources);

    expect($result['answer']->provider)->toBe(Message::PROVIDER_GUIDE)
        ->and($result['answer']->error_code)->toBeNull()
        ->and($result['answer']->input_tokens + $result['answer']->output_tokens)->toBe(0)
        ->and($sources)->not->toBeEmpty()
        ->and($sources->pluck('kind')->unique()->all())->toBe(['guide'])
        // Links are our own guide pages, and only articles this person may
        // read: a clerk never gets an administrator's article.
        ->and($sources->every(fn (array $source): bool => str_contains($source['url'], 'article=')))->toBeTrue()
        ->and($sources->contains(fn (array $source): bool => str_contains($source['url'], 'article=admin-')))->toBeFalse();

    DekaAgent::assertNeverPrompted();
});

it('lists matching guide articles when every AI service fails', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);

    AssistantHelper::fakeAnswers(fn () => throw new RuntimeException('Overloaded'));

    $result = app(AssistantService::class)->ask($user, $company->id, 'How do I record a part payment on an invoice?');

    expect($result['answer']->error_code)->toBe('provider-failed')
        ->and($result['answer']->provider)->toBe(Message::PROVIDER_GUIDE)
        ->and($result['answer']->sources)->not->toBeEmpty();

    // Since 2026-12-14 (user) the guide passage covering the question is
    // shown too, so the notice says "this is what the guide says" rather
    // than only pointing at the articles.
    Livewire::test(AskDekaPanel::class)
        ->set('conversationId', $result['conversation']->id)
        ->assertSee(__('assistant::assistant.panel.failed-with-answer'))
        ->assertSee($result['answer']->sources[0]['title']);
});

it('limits questions per person per hour, across companies', function (): void {
    config(['assistant.questions_per_hour' => 2]);

    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);
    $service = app(AssistantService::class);

    AssistantHelper::fakeAnswers(['One.', 'Two.']);

    $service->ask($user, $company->id, 'First?');
    $service->ask($user, $company->id, 'Second?');

    expect(askRefusal(fn () => $service->ask($user, $company->id, 'Third?')))->toBe('rate-limited');

    RateLimiter::clear('assistant:questions:'.$user->getKey());
});

it('answers from the guide only once a company has used its monthly token budget', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);

    CompanySetting::forCompany($company->id)->forceFill(['monthly_token_budget' => 100])->save();

    AssistantHelper::fakeAnswers([
        new TextResponse('Done.', new Usage(promptTokens: 90, completionTokens: 20), new Meta('anthropic', 'claude-haiku-5-5')),
    ]);

    app(AssistantService::class)->ask($user, $company->id, 'First?');

    // Past the budget no AI is asked; the person gets the matching guide
    // articles instead (user, 2026-12-10).
    $second = app(AssistantService::class)->ask($user, $company->id, 'How do I record a part payment on an invoice?')['answer'];

    expect($second->error_code)->toBe('budget')
        ->and($second->provider)->toBe(Message::PROVIDER_GUIDE)
        ->and($second->sources)->not->toBeEmpty()
        ->and(app(AssistantService::class)->usedThisMonth($company->id))->toBe(110);

    DekaAgent::assertPrompted('First?');
});

it('lists only the providers that have a key, in the configured order', function (): void {
    config([
        'ai.providers.anthropic.key' => null,
        'ai.providers.openai.key'    => 'k1',
        'ai.providers.deepseek.key'  => 'k2',
    ]);

    expect(ProviderChain::forPrompt())->toBe([
        'openai'   => null,
        'deepseek' => null,
    ]);

    config(['ai.providers.anthropic.key' => 'k0']);

    expect(array_keys(ProviderChain::forPrompt()))->toBe(['anthropic', 'openai', 'deepseek'])
        ->and(ProviderChain::forPrompt()['anthropic'])->toBe('claude-haiku-5-5');
});

it('hands the question to the next provider when one is rate-limited', function (): void {
    config(['ai.providers.openai.key' => 'k1']);

    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);

    AssistantHelper::fakeAnswers(function (string $prompt, $attachments, $provider) {
        if ($provider->name() === 'anthropic') {
            throw RateLimitedException::forProvider('anthropic');
        }

        return 'Answered by the second provider.';
    });

    $result = app(AssistantService::class)->ask($user, $company->id, 'Hello?');

    expect($result['answer']->content)->toBe('Answered by the second provider.')
        ->and($result['answer']->provider)->toBe('openai');
});

it('stores a failed answer without logging the question', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);

    AssistantHelper::fakeAnswers(fn () => throw new RuntimeException('Provider echoed: secret question text'));

    Log::spy();

    $result = app(AssistantService::class)->ask($user, $company->id, 'secret question text');

    expect($result['answer']->error_code)->toBe('provider-failed')
        ->and($result['answer']->content)->toBe('');

    Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context): bool {
        return $message === 'assistant.answer-failed'
            && ! str_contains(json_encode($context), 'secret question text');
    });
});

it('keeps a conversation to the person who started it, in that company', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $owner = AssistantHelper::user($company);

    AssistantHelper::fakeAnswers(['Mine.']);
    $conversation = app(AssistantService::class)->ask($owner, $company->id, 'My question?')['conversation'];

    $colleague = AssistantHelper::user($company);

    expect(askRefusal(fn () => app(AssistantService::class)->ask($colleague, $company->id, 'Follow up?', $conversation->id)))->toBe('not-found');

    Livewire::test(AskDekaPanel::class)
        ->set('conversationId', $conversation->id)
        ->assertDontSee('My question?')
        ->assertDontSee('Mine.');

    expect(askRefusal(fn () => app(AssistantService::class)->rate($colleague, $company->id, $conversation->messages()->where('role', Message::ROLE_ASSISTANT)->value('id'), true)))->toBe('not-found');
});

it('asks from the panel and shows the answer with its sources escaped', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    AssistantHelper::user($company);

    AssistantHelper::fakeAnswers(['Use **Create**. <script>alert(1)</script> See [this](https://evil.example).']);

    Livewire::test(AskDekaPanel::class)
        ->set('question', 'How?')
        ->call('ask')
        ->assertSet('question', '')
        ->assertSeeHtml('<strong>Create</strong>')
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSee('https://evil.example');
});

it('clears the person\'s own history only', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $first = AssistantHelper::user($company);

    AssistantHelper::fakeAnswers(['One.', 'Two.']);
    app(AssistantService::class)->ask($first, $company->id, 'Mine?');

    $second = AssistantHelper::user($company);
    app(AssistantService::class)->ask($second, $company->id, 'Theirs?');

    Livewire::test(AskDekaPanel::class)->call('clearHistory');

    expect(Conversation::withoutGlobalScopes()->where('user_id', $second->id)->count())->toBe(0)
        ->and(Conversation::withoutGlobalScopes()->where('user_id', $first->id)->count())->toBe(1);
});

it('deletes conversations 90 days after their last message', function (): void {
    $company = AssistantHelper::enable(AssistantHelper::company());
    $user = AssistantHelper::user($company);

    AssistantHelper::fakeAnswers(['Old.', 'New.']);
    $old = app(AssistantService::class)->ask($user, $company->id, 'Old?')['conversation'];
    $recent = app(AssistantService::class)->ask($user, $company->id, 'New?')['conversation'];

    Conversation::withoutGlobalScopes()->whereKey($old->id)->update(['last_message_at' => now()->subDays(91)]);
    Conversation::withoutGlobalScopes()->whereKey($recent->id)->update(['last_message_at' => now()->subDays(89)]);

    $this->artisan('assistant:prune')->assertSuccessful();

    expect(Conversation::withoutGlobalScopes()->whereKey($old->id)->exists())->toBeFalse()
        ->and(Message::withoutGlobalScopes()->where('conversation_id', $old->id)->exists())->toBeFalse()
        ->and(Conversation::withoutGlobalScopes()->whereKey($recent->id)->exists())->toBeTrue();
});
