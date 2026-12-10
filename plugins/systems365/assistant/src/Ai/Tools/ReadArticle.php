<?php

namespace Systems365\Assistant\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Systems365\Assistant\Ai\ToolContext;
use Systems365\Support\Filament\Pages\Guide;
use Systems365\Support\Services\GuideLibrary;

/**
 * One guide article as plain text, read through GuideLibrary::article(), which
 * returns only articles this person may read. The article's link is recorded
 * by our code (ToolContext) and shown under the answer.
 */
class ReadArticle implements Tool
{
    protected const MAX_CHARACTERS = 8000;

    public function __construct(protected ToolContext $context) {}

    public function description(): Stringable|string
    {
        return 'Read one DEKA guide article in full, by the id search_guide returned.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The article id from search_guide')->required(),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $id = trim((string) $request->string('id'));
        $found = app(GuideLibrary::class)->article($id);

        if ($found === null) {
            return 'There is no article with this id that this person may read.';
        }

        $article = $found['article'];

        $this->context->addSource('guide', (string) ($article['title'] ?? $id), Guide::getUrl(['article' => $id]));

        return mb_substr(static::plainText($article, (string) ($found['category']['name'] ?? '')), 0, static::MAX_CHARACTERS);
    }

    /**
     * @param  array<string, mixed>  $article
     */
    public static function plainText(array $article, string $category): string
    {
        $text = fn (mixed $value): string => trim(html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5));

        $lines = [
            'Title: '.$text($article['title'] ?? ''),
            'Section: '.$category,
            'Summary: '.$text($article['summary'] ?? ''),
        ];

        foreach (($article['steps'] ?? []) as $number => $step) {
            $lines[] = '';
            $lines[] = 'Step '.($number + 1).': '.$text($step['title'] ?? '');

            if (filled($step['description'] ?? null)) {
                $lines[] = $text($step['description']);
            }

            foreach (($step['instructions'] ?? []) as $instruction) {
                $lines[] = '- '.$text($instruction);
            }

            if (filled($step['tip'] ?? null)) {
                $lines[] = 'Tip: '.$text($step['tip']);
            }
        }

        return implode("\n", $lines);
    }
}
