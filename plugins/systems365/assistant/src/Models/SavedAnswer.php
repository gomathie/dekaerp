<?php

namespace Systems365\Assistant\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Systems365\Assistant\Ai\Tools\SearchGuide;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\GuideAudience;

/**
 * A written answer to a common question, used when no AI service can answer.
 *
 * Platform-wide, like the guide: no company, written only on the Saved
 * answers page by an active Super Admin. Shown through AnswerRenderer, so
 * its text is escaped and any link in it is dropped.
 */
class SavedAnswer extends Model
{
    /**
     * Share of the question's words a saved answer must contain, and share of
     * the saved question's words the person's question must contain. Both,
     * so neither a short question ("user?") nor a long one that only shares
     * a word or two picks a confident-looking wrong answer.
     */
    public const MIN_QUESTION_COVERAGE = 0.6;

    public const MIN_ANSWER_COVERAGE = 0.5;

    public const ORIGIN_WRITTEN = 'written';

    public const ORIGIN_PREPARED = 'prepared';

    public const ORIGIN_LEARNED = 'learned';

    protected $table = 'assistant_saved_answers';

    protected $fillable = [
        'question',
        'phrases',
        'answer',
        'locale',
        'audience',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active'    => 'boolean',
            'times_used'   => 'integer',
            'last_used_at' => 'datetime',
            'reviewed_at'  => 'datetime',
        ];
    }

    /**
     * The best active answer for this question, in this language, that this
     * person's guide audience may receive; null when none is close enough.
     */
    public static function bestFor(string $question, ?User $user, string $locale): ?self
    {
        $wanted = SearchGuide::stems($question);

        if ($wanted === []) {
            return null;
        }

        $audiences = array_map(fn (GuideAudience $audience): string => $audience->value, GuideAudience::visibleTo($user));

        $best = null;
        $bestScore = 0.0;

        $candidates = static::query()
            ->where('is_active', true)
            ->where('locale', $locale)
            ->whereIn('audience', $audiences)
            ->get();

        foreach ($candidates as $candidate) {
            // The saved question and each other phrasing are matched on
            // their own: phrasings joined together would make every
            // question look covered.
            foreach ($candidate->phrasings() as $phrasing) {
                $known = SearchGuide::stems($phrasing);

                if ($known === []) {
                    continue;
                }

                $shared = count(array_intersect($wanted, $known));
                $questionCoverage = $shared / count($wanted);
                $answerCoverage = $shared / count($known);

                if ($shared < min(2, count($wanted))
                    || $questionCoverage < static::MIN_QUESTION_COVERAGE
                    || $answerCoverage < static::MIN_ANSWER_COVERAGE) {
                    continue;
                }

                $score = $questionCoverage + $answerCoverage;

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best = $candidate;
                }
            }
        }

        return $best;
    }

    /**
     * @return list<string>
     */
    public function phrasings(): array
    {
        return array_values(array_filter(array_map(
            'trim',
            [(string) $this->question, ...(preg_split('/\R/u', (string) $this->phrases) ?: [])],
        ), fn (string $line): bool => $line !== ''));
    }

    /**
     * A Super Admin has read it. The link to the person's message is cut,
     * so the reviewed text stays when their conversation is deleted.
     */
    public function markReviewedBy(User $user): void
    {
        $this->forceFill([
            'reviewed_by_id'    => $user->getKey(),
            'reviewed_at'       => now(),
            'source_message_id' => null,
            'updated_by_id'     => $user->getKey(),
        ]);
    }

    public function recordUse(): void
    {
        // A query update: counting a use is not an edit of the answer.
        static::query()->whereKey($this->getKey())->update([
            'times_used'   => DB::raw('times_used + 1'),
            'last_used_at' => now(),
        ]);
    }
}
