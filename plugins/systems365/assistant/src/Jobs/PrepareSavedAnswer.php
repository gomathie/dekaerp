<?php

namespace Systems365\Assistant\Jobs;

use Filament\Facades\Filament;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Systems365\Assistant\Ai\DekaAgent;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Assistant\Models\SavedAnswer;
use Systems365\Assistant\Services\AssistantService;
use Systems365\Assistant\Services\ProviderChain;
use Systems365\Assistant\Support\AnswerLearning;
use Systems365\Assistant\Support\AssistantAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Services\GuideLibrary;
use Throwable;

/**
 * Asks the AI about one guide article and keeps the answer as a switched-off
 * saved answer for a Super Admin to read (user, 2026-12-14: prepare answers
 * while AI credit lasts, so Deka AI still answers when it is gone).
 *
 * Only the guide goes to the AI: the question is the article's own title, the
 * agent gets the guide tools only (no pages, no API reference, no company
 * figures), and no company's data is read. One try: a failed article is
 * logged and skipped rather than paid for again.
 *
 * The guide is read as the Super Admin who asked (GuideLibrary reads the
 * signed-in user), set on the web guard for this job only. The only row
 * written is the saved answer, which has no company, so the read-only guard
 * is not involved.
 */
class PrepareSavedAnswer implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 120;

    public int $tries = 1;

    public function __construct(public string $articleId, public string $locale, public int $requestedById) {}

    public function handle(): void
    {
        $user = User::query()->find($this->requestedById);

        // Repeated here: the Super Admin may have lost the role, or the
        // platform been paused, since the button was pressed.
        if (! AssistantAccess::isPlatformAdmin($user) || AssistantAccess::isPaused() || ! ProviderChain::isAvailable()) {
            return;
        }

        if (SavedAnswer::query()->where('article_id', $this->articleId)->where('locale', $this->locale)->exists()) {
            return;
        }

        $previousLocale = app()->getLocale();
        Auth::shouldUse('web');
        // Put back whoever was signed in afterwards: with a sync queue this
        // runs inside the Super Admin's own request.
        $previousUser = Auth::guard('web')->user();
        Auth::guard('web')->setUser($user);
        app()->setLocale($this->locale);

        // Article links are built by the admin panel's routes.
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        try {
            $found = app(GuideLibrary::class)->article($this->articleId);

            if (! $found) {
                return;
            }

            $title = (string) ($found['article']['title'] ?? '');
            $context = new ToolContext($user, 0, false);
            $agent = new DekaAgent($context, [], null, AssistantService::languageName($this->locale), guideToolsOnly: true);

            $response = $agent->prompt(
                'Explain, as a short answer with numbered steps, how to do this in DEKA: "'.$title.'". Read the guide article about it first.',
                provider: ProviderChain::forPrompt(),
                timeout: (int) config('assistant.timeout_seconds', 45),
            );

            $text = trim((string) $response->text);

            if ($text === '') {
                return;
            }

            // The article asked about, and every article the AI read: the
            // most restricted of their audiences receives the answer.
            $audiences = [app(GuideLibrary::class)->audienceOf($found['category'])];

            if ($context->sources() !== []) {
                $audiences[] = AnswerLearning::audienceFor($context->sources(), $user);
            }

            $draft = new SavedAnswer;
            $draft->fill([
                'question'  => mb_substr($title, 0, 300),
                'answer'    => mb_substr($text, 0, 4000),
                'locale'    => $this->locale,
                'audience'  => AnswerLearning::mostRestricted($audiences)->value,
                'is_active' => false,
            ]);
            $draft->forceFill([
                'origin'        => SavedAnswer::ORIGIN_PREPARED,
                'article_id'    => $this->articleId,
                'created_by_id' => $user->getKey(),
            ])->save();
        } catch (Throwable $exception) {
            // Only the kind of failure, as for questions: no text.
            Log::warning('assistant.prepare-failed', [
                'article_id' => $this->articleId,
                'exception'  => $exception::class,
            ]);
        } finally {
            if ($previousUser) {
                Auth::guard('web')->setUser($previousUser);
            } else {
                Auth::guard('web')->forgetUser();
            }
            app()->setLocale($previousLocale);
        }
    }
}
