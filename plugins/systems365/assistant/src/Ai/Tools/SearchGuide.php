<?php

namespace Systems365\Assistant\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Support\Services\GuideLibrary;

/**
 * Searches the guide articles this person may read (GuideLibrary::visible()
 * is the audience gate; a clerk never sees an administrator's article).
 *
 * GuideLibrary::search() matches its whole term as one substring, so a
 * question like "record part payment" would find nothing. The words are
 * searched one by one and the articles ranked by how many matched, titles
 * first.
 */
class SearchGuide implements Tool
{
    protected const STOP_WORDS = ['the', 'and', 'for', 'how', 'can', 'what', 'with', 'from', 'into', 'does', 'do', 'my', 'a', 'an', 'to', 'of', 'in', 'on', 'is', 'i'];

    public function __construct(protected ToolContext $context) {}

    public function description(): Stringable|string
    {
        return 'Search the DEKA user guide. Returns matching article ids, titles and summaries. Use English keywords (the guide is written in English), for example "part payment invoice". Search again with other words if nothing fits.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'keywords' => $schema->string()->description('A few English keywords describing what the person wants to do')->required(),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $hits = static::rank((string) $request->string('keywords'));

        if ($hits === []) {
            return 'No guide article matches these keywords.';
        }

        return collect($hits)
            ->map(fn (array $hit): string => sprintf('id: %s | %s (%s): %s', $hit['id'], $hit['title'], $hit['category'], (string) ($hit['summary'] ?? '')))
            ->implode("\n");
    }

    /**
     * The meaningful words of a text, lower case, without stop words or
     * words under three letters. One rule for every keyword match in the
     * assistant (guide ranking, guide passages, saved answers).
     *
     * @return list<string>
     */
    public static function words(string $text): array
    {
        return collect(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(mb_substr($text, 0, 1000))) ?: [])
            ->filter(fn (string $word): bool => mb_strlen($word) >= 3 && ! in_array($word, static::STOP_WORDS, true))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * words(), with a plural "s" dropped from longer words, so "payments"
     * meets "payment". Used for matching only, never for searching the guide
     * text itself (its search is a substring match, which already finds both).
     *
     * @return list<string>
     */
    public static function stems(string $text): array
    {
        return array_values(array_unique(array_map(
            fn (string $word): string => mb_strlen($word) > 4 && str_ends_with($word, 's') && ! str_ends_with($word, 'ss') ? mb_substr($word, 0, -1) : $word,
            static::words($text),
        )));
    }

    /**
     * @return array<int, array{id: string, title: string, summary: ?string, category: string, categoryId: string}>
     */
    public static function rank(string $keywords, int $limit = 6): array
    {
        $library = app(GuideLibrary::class);
        $keywords = trim(mb_substr($keywords, 0, 200));

        $words = collect(static::words($keywords))->take(8)->values();

        $scores = [];
        $articles = [];

        // The whole phrase first: an exact title match beats scattered words.
        foreach ($library->search($keywords, 10) as $position => $hit) {
            $articles[$hit['id']] = $hit;
            $scores[$hit['id']] = ($scores[$hit['id']] ?? 0) + 10 - $position;
        }

        foreach ($words as $word) {
            foreach ($library->search($word, 40) as $hit) {
                $articles[$hit['id']] = $hit;
                $inTitle = str_contains(mb_strtolower($hit['title']), $word);
                $scores[$hit['id']] = ($scores[$hit['id']] ?? 0) + ($inTitle ? 3 : 1);
            }
        }

        arsort($scores);

        return array_values(array_map(
            fn (int|string $id): array => $articles[$id],
            array_slice(array_keys($scores), 0, $limit),
        ));
    }
}
