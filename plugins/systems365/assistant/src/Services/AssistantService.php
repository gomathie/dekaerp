<?php

namespace Systems365\Assistant\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\UserMessage;
use Systems365\Assistant\Ai\DekaAgent;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Assistant\Ai\Tools\SearchGuide;
use Systems365\Assistant\Exceptions\AssistantRefusal;
use Systems365\Assistant\Models\CompanySetting;
use Systems365\Assistant\Models\Conversation;
use Systems365\Assistant\Models\Message;
use Systems365\Assistant\Models\SavedAnswer;
use Systems365\Assistant\Support\AnswerLearning;
use Systems365\Assistant\Support\AssistantAccess;
use Systems365\Assistant\Support\GuidePassages;
use Systems365\Assistant\Support\ProcedureAnswers;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\Pages\Guide;
use Throwable;

/**
 * Every question goes through ask(). It repeats every check the screens make
 * (a super-admin Gate::before skips policies, and a Livewire call can be
 * forged), in this order: access, platform pause, question length, rate
 * limit, monthly budget, conversation ownership.
 *
 * Without an AI service (no key set, or every provider failed) the question
 * is still answered (user, 2026-12-10: "is there a way for Ask DEKA to work
 * if no AI is set"): with a written answer, else the guide passage that
 * covers it, else the matching guide articles (answerWithoutAi(), user
 * 2026-12-14). No AI, no tokens, nothing leaves DEKA.
 *
 * No question or answer text is logged or sent to Sentry (plan §5); only ids,
 * token counts and error codes.
 */
class AssistantService
{
    protected const LANGUAGES = [
        'en'    => 'English',
        'ar'    => 'Arabic',
        'es'    => 'Spanish',
        'fr'    => 'French',
        'pt_BR' => 'Brazilian Portuguese',
        'ru'    => 'Russian',
        'sw'    => 'Swahili',
    ];

    /**
     * @return array{conversation: Conversation, question: Message, answer: Message}
     */
    public function ask(User $user, int $companyId, string $question, ?int $conversationId = null, ?string $pageTitle = null): array
    {
        if (! AssistantAccess::mayUse($user, $companyId)) {
            throw new AssistantRefusal('not-allowed');
        }

        if (AssistantAccess::isPaused()) {
            throw new AssistantRefusal('paused');
        }

        $question = trim($question);

        if ($question === '') {
            throw new AssistantRefusal('empty');
        }

        if (mb_strlen($question) > (int) config('assistant.max_question_length', 1000)) {
            throw new AssistantRefusal('too-long');
        }

        $guideOnly = ! ProviderChain::isAvailable();

        // Per person across companies: an abuser cannot reset the count by
        // switching company.
        $rateKey = 'assistant:questions:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($rateKey, max(1, (int) config('assistant.questions_per_hour', 30)))) {
            throw new AssistantRefusal('rate-limited');
        }

        // The budget counts AI tokens. Once it is used up the person still
        // gets the matching guide articles, which use none.
        $overBudget = ! $guideOnly && $this->usedThisMonth($companyId) >= CompanySetting::forCompany($companyId)->monthlyBudget();

        $conversation = $this->conversation($user, $companyId, $conversationId, $question);

        RateLimiter::hit($rateKey, 3600);

        $history = $this->history($conversation, $companyId);

        $questionMessage = $this->store($conversation, [
            'role'    => Message::ROLE_USER,
            'content' => $question,
        ]);

        if ($guideOnly || $overBudget) {
            $answer = $this->store($conversation, [
                ...$this->answerWithoutAi($user, $companyId, $question),
                'error_code' => $overBudget ? 'budget' : null,
            ]);

            $this->touch($conversation);

            return ['conversation' => $conversation, 'question' => $questionMessage, 'answer' => $answer];
        }

        $context = new ToolContext(
            $user,
            $companyId,
            AssistantAccess::dataToolsAllowed($companyId),
            AssistantAccess::procedureTextAllowed($companyId),
        );
        $agent = new DekaAgent($context, $history, $pageTitle, $this->language());

        try {
            $response = $agent->prompt($question, provider: ProviderChain::forPrompt(), timeout: (int) config('assistant.timeout_seconds', 45));
        } catch (Throwable $exception) {
            // Only the kind of failure: a provider's message can echo the
            // prompt, and the question is the person's own text.
            Log::warning('assistant.answer-failed', [
                'company_id'      => $companyId,
                'conversation_id' => $conversation->getKey(),
                'exception'       => $exception::class,
            ]);

            // The person still gets the matching guide articles, so a provider
            // outage or an empty credit balance never leaves them with nothing.
            $answer = $this->store($conversation, [
                ...$this->answerWithoutAi($user, $companyId, $question),
                'error_code' => 'provider-failed',
            ]);

            $this->touch($conversation);

            return ['conversation' => $conversation, 'question' => $questionMessage, 'answer' => $answer];
        }

        $answer = $this->store($conversation, [
            'role'          => Message::ROLE_ASSISTANT,
            'content'       => (string) $response->text,
            'sources'       => $context->sources(),
            'blocks'        => $context->blocks(),
            'provider'      => $response->meta->provider ?? null,
            'model'         => $response->meta->model ?? null,
            'input_tokens'  => (int) ($response->usage->promptTokens ?? 0),
            'output_tokens' => (int) ($response->usage->completionTokens ?? 0),
            // Whether a figure tool read this company's records; only an
            // answer that did not may ever become a saved answer.
            'used_company_data' => $context->usedCompanyData(),
        ]);

        $this->touch($conversation);

        return ['conversation' => $conversation, 'question' => $questionMessage, 'answer' => $answer];
    }

    /**
     * The answer given without AI (no key, budget used up, every provider
     * failed), best first: a Super Admin's written answer to this question,
     * then the guide passage that covers it, then only the matching
     * articles. Nothing leaves DEKA and no tokens are used.
     *
     * The text comes only from our own written answers or our own guide,
     * never from the question, and is shown through AnswerRenderer.
     *
     * @return array<string, mixed>
     */
    protected function answerWithoutAi(User $user, int $companyId, string $question): array
    {
        // The company's own matching procedures, as links our code built: the
        // person may read them, and nothing is sent anywhere.
        $procedures = ProcedureAnswers::sources(ProcedureAnswers::find($user, $companyId, $question));
        $sources = [...$procedures, ...static::guideSources($question)];
        $answer = [
            'role'              => Message::ROLE_ASSISTANT,
            'content'           => '',
            'sources'           => $sources,
            'provider'          => Message::PROVIDER_GUIDE,
            'used_company_data' => $procedures !== [],
        ];

        $saved = SavedAnswer::bestFor($question, $user, app()->getLocale());

        if ($saved) {
            $saved->recordUse();

            return [...$answer, 'content' => (string) $saved->answer, 'model' => Message::MODEL_SAVED_ANSWER];
        }

        $passage = GuidePassages::best($question);

        if (! $passage) {
            return $answer;
        }

        // The passage's own article leads the links, so "read the rest" is
        // the first thing under the answer.
        $articleUrl = Guide::getUrl(['article' => $passage['articleId']]);

        return [
            ...$answer,
            'content' => GuidePassages::asAnswer($passage),
            'model'   => Message::MODEL_GUIDE_PASSAGE,
            'sources' => array_values([
                ['title' => $passage['articleTitle'], 'url' => $articleUrl, 'kind' => 'guide'],
                ...array_filter($sources, fn (array $source): bool => $source['url'] !== $articleUrl),
            ]),
        ];
    }

    /**
     * The guide articles that best match the question, as answer sources.
     * Links are built here from our own guide, never from model text, and
     * GuideLibrary only returns articles this person's audience may read.
     *
     * @return array<int, array{title: string, url: string, kind: string}>
     */
    public static function guideSources(string $question): array
    {
        return array_map(fn (array $article): array => [
            'title' => (string) $article['title'],
            'url'   => Guide::getUrl(['article' => $article['id']]),
            'kind'  => 'guide',
        ], SearchGuide::rank($question, 5));
    }

    /**
     * Tokens the company used this calendar month (AQ7).
     */
    public function usedThisMonth(int $companyId): int
    {
        return (int) Message::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('created_at', '>=', now()->startOfMonth())
            ->selectRaw('COALESCE(SUM(input_tokens), 0) + COALESCE(SUM(output_tokens), 0) as used')
            ->value('used');
    }

    /**
     * Records Helpful / Not helpful on one of this person's answers.
     */
    public function rate(User $user, int $companyId, int $messageId, bool $helpful): void
    {
        $message = Message::withoutGlobalScopes()
            ->whereKey($messageId)
            ->where('company_id', $companyId)
            ->where('user_id', $user->getKey())
            ->where('role', Message::ROLE_ASSISTANT)
            ->first();

        if (! $message) {
            throw new AssistantRefusal('not-found');
        }

        // A query update: the answer row is not the person's to edit
        // otherwise, and only this one field changes.
        Message::withoutGlobalScopes()->whereKey($message->getKey())->update(['helpful' => $helpful]);

        // A Helpful answer may become a draft saved answer for a Super Admin
        // to review; every condition is in AnswerLearning.
        if ($helpful) {
            AnswerLearning::learnFrom($message, $user);
        }
    }

    /**
     * Deletes this person's conversations in this company (AQ6: the person
     * can clear their history).
     */
    public function clearHistory(User $user, int $companyId): int
    {
        return Conversation::ownedBy((int) $user->getKey(), $companyId)->delete();
    }

    protected function conversation(User $user, int $companyId, ?int $conversationId, string $question): Conversation
    {
        if ($conversationId !== null) {
            $conversation = Conversation::ownedBy((int) $user->getKey(), $companyId)->whereKey($conversationId)->first();

            if (! $conversation) {
                throw new AssistantRefusal('not-found');
            }

            return $conversation;
        }

        try {
            $conversation = new Conversation;
            $conversation->forceFill([
                'company_id'      => $companyId,
                'user_id'         => $user->getKey(),
                'title'           => Str::limit($question, 80, '…'),
                'last_message_at' => now(),
            ])->save();
        } catch (ValidationException) {
            // A read-only company (trial ended, invoice overdue) refuses new
            // rows; the guard is protected and stays as it is.
            throw new AssistantRefusal('read-only');
        }

        return $conversation;
    }

    /**
     * @return array<int, UserMessage|AssistantMessage>
     */
    protected function history(Conversation $conversation, int $companyId): array
    {
        $figures = AssistantAccess::dataToolsAllowed($companyId);
        $procedureText = AssistantAccess::procedureTextAllowed($companyId);

        return $conversation->messages()
            ->whereNull('error_code')
            // A guide-only answer has no text of its own to remember.
            ->where(fn ($query) => $query->whereNull('provider')->orWhere('provider', '!=', Message::PROVIDER_GUIDE))
            ->reorder('id', 'desc')
            ->limit(max(0, (int) config('assistant.history_messages', 10)))
            ->get()
            ->reverse()
            ->filter(fn (Message $message): bool => $this->mayResend($message, $figures, $procedureText))
            ->map(fn (Message $message): UserMessage|AssistantMessage => $message->role === Message::ROLE_USER
                ? new UserMessage((string) $message->content)
                : new AssistantMessage((string) $message->content))
            ->values()
            ->all();
    }

    /**
     * Earlier answers go to the provider again with every follow-up. One
     * that was written from the company's procedures or figures goes only
     * while the company still agrees to that: withdrawing an agreement has
     * to stop the text in old answers too.
     */
    protected function mayResend(Message $message, bool $figures, bool $procedureText): bool
    {
        if (! $message->used_company_data) {
            return true;
        }

        $fromProcedures = collect((array) $message->sources)->contains('kind', ProcedureAnswers::SOURCE_KIND);
        $fromFigures = ! $fromProcedures || filled($message->blocks);

        return (! $fromProcedures || $procedureText) && (! $fromFigures || $figures);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function store(Conversation $conversation, array $attributes): Message
    {
        try {
            $message = new Message;
            $message->forceFill([
                'conversation_id' => $conversation->getKey(),
                'company_id'      => $conversation->company_id,
                'user_id'         => $conversation->user_id,
                ...$attributes,
            ])->save();
        } catch (ValidationException) {
            throw new AssistantRefusal('read-only');
        }

        return $message;
    }

    protected function touch(Conversation $conversation): void
    {
        Conversation::withoutGlobalScopes()->whereKey($conversation->getKey())->update(['last_message_at' => now()]);
    }

    protected function language(): string
    {
        return static::languageName(app()->getLocale());
    }

    public static function languageName(string $locale): string
    {
        return static::LANGUAGES[$locale] ?? 'English';
    }
}
