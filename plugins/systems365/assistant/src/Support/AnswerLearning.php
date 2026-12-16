<?php

namespace Systems365\Assistant\Support;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Systems365\Assistant\Models\Message;
use Systems365\Assistant\Models\SavedAnswer;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\GuideAudience;
use Systems365\Support\Services\GuideLibrary;

/**
 * Turns AI answers into saved answers for when no AI can answer (user,
 * 2026-12-14: "build both, show the notice to users").
 *
 * Every rule about which AI answer may become one lives here:
 * - only an answer the person marked Helpful,
 * - only the first answer of a conversation (a follow-up depends on what
 *   came before and means nothing on its own),
 * - only when no figure tool ran (used_company_data is false, not null: an
 *   answer that may hold one company's figures is never shown to others),
 * - always as a switched-off draft that a Super Admin reads, edits and turns
 *   on. The person is told in the panel (assistant.panel.learning-notice).
 *
 * A draft holds the person's own question, so it is linked to their message
 * and deleted with it (90 days, or Clear history) until a Super Admin has
 * reviewed it.
 */
class AnswerLearning
{
    /**
     * The answer as text: what the model wrote, then the steps it showed
     * (ShowSteps), numbered and without their links. The steps are drawn
     * outside the text, and a link points into one person's menu, which
     * means nothing to the company that later reads the saved answer.
     */
    public static function answerText(Message $answer): string
    {
        $steps = collect((array) $answer->blocks)
            ->where('type', 'steps')
            ->flatMap(fn (array $block): array => (array) ($block['items'] ?? []))
            ->values()
            ->map(fn (array $step, int $index): string => ($index + 1).'. '.trim((string) ($step['text'] ?? '')))
            ->implode("\n");

        return trim(trim((string) $answer->content)."\n\n".$steps);
    }

    public static function learnFrom(Message $answer, User $user): ?SavedAnswer
    {
        if ($answer->role !== Message::ROLE_ASSISTANT
            || $answer->provider === null
            || $answer->provider === Message::PROVIDER_GUIDE
            || filled($answer->error_code)
            || $answer->used_company_data !== false
            || blank(static::answerText($answer))) {
            return null;
        }

        $earlier = Message::withoutGlobalScopes()
            ->where('conversation_id', $answer->conversation_id)
            ->where('id', '<', $answer->id)
            ->orderBy('id')
            ->get(['id', 'role', 'content']);

        // Exactly one earlier message, the question: the first answer.
        if ($earlier->count() !== 1 || $earlier->first()->role !== Message::ROLE_USER) {
            return null;
        }

        // Marked Helpful twice: the first draft stands.
        if (SavedAnswer::query()->where('source_message_id', $answer->getKey())->exists()) {
            return null;
        }

        $draft = new SavedAnswer;
        $draft->fill([
            'question'  => mb_substr(trim((string) $earlier->first()->content), 0, 300),
            'answer'    => mb_substr(static::answerText($answer), 0, 4000),
            'locale'    => app()->getLocale(),
            'audience'  => static::audienceFor((array) $answer->sources, $user)->value,
            'is_active' => false,
        ]);
        $draft->forceFill([
            'origin'            => SavedAnswer::ORIGIN_LEARNED,
            'source_message_id' => $answer->getKey(),
        ]);

        // In its own transaction (a savepoint inside a request's): on
        // PostgreSQL a failed insert aborts the whole enclosing transaction,
        // so two simultaneous Helpful clicks broke everything after the
        // second one (AnswersWithoutAiTest, 2026-12-14). The savepoint is
        // rolled back alone and the first draft stands.
        try {
            DB::transaction(fn () => $draft->save());
        } catch (UniqueConstraintViolationException) {
            return null;
        }

        return $draft;
    }

    /**
     * Who may receive an answer: the most restricted audience among the
     * guide articles it was built from; with no article known, the most
     * restricted audience the asker could read (the answer may rest on any
     * of it). Fails closed: an administrator's answer goes to administrators
     * only, until a Super Admin decides otherwise on review.
     *
     * @param  array<int, array{url?: string, kind?: string}>  $sources
     */
    public static function audienceFor(array $sources, ?User $asker): GuideAudience
    {
        $library = app(GuideLibrary::class);
        $audiences = [];

        foreach ($sources as $source) {
            if (($source['kind'] ?? null) !== 'guide') {
                continue;
            }

            parse_str((string) parse_url((string) ($source['url'] ?? ''), PHP_URL_QUERY), $query);
            $articleId = (string) ($query['article'] ?? '');

            foreach ($library->categories() as $category) {
                foreach ($category['items'] ?? [] as $item) {
                    if ((string) ($item['id'] ?? '') === $articleId) {
                        $audiences[] = $library->audienceOf($category);
                    }
                }
            }
        }

        if ($audiences === []) {
            $audiences = GuideAudience::visibleTo($asker) ?: [GuideAudience::SuperAdmin];
        }

        return static::mostRestricted($audiences);
    }

    /**
     * The audience fewest people belong to (User, then Admin, then Super
     * Admin, in GuideAudience's order).
     *
     * @param  array<int, GuideAudience>  $audiences
     */
    public static function mostRestricted(array $audiences): GuideAudience
    {
        $order = GuideAudience::cases();
        $rank = fn (GuideAudience $audience): int => (int) array_search($audience, $order, true);

        return array_reduce($audiences, fn (GuideAudience $kept, GuideAudience $audience): GuideAudience => $rank($audience) > $rank($kept) ? $audience : $kept, GuideAudience::User);
    }
}
