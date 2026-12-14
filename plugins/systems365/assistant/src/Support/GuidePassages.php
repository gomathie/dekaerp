<?php

namespace Systems365\Assistant\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Systems365\Assistant\Ai\Tools\SearchGuide;
use Systems365\Support\Services\GuideLibrary;

/**
 * Finds the part of the guide that answers a question, without AI (user,
 * 2026-12-14: "start on guide passage answers"). A section of an article (its
 * h2 or h3) or one step of a step-by-step article is a passage; the one whose
 * heading, article title and text share the most words with the question is
 * returned as plain text, ready for AnswerRenderer.
 *
 * Only articles GuideLibrary::visible() returns are read, so a clerk is never
 * shown a passage from an administrator's article: that method is the
 * guide's whole audience boundary.
 *
 * The text is built from our own guide (a repository asset), stripped to
 * plain words with **bold**, lists and line breaks; links are dropped and
 * AnswerRenderer escapes everything again when it is shown.
 */
class GuidePassages
{
    /**
     * Longest passage shown, in characters. Longer ones end at a line and
     * the article link under the answer carries the rest.
     */
    public const MAX_LENGTH = 1400;

    /**
     * Passages of each article, by article id. The guide is a file in the
     * repository, so its passages are the same for every request.
     *
     * @var array<string, list<array{heading: string, text: string, stems: array<string, true>, headingStems: array<string, true>}>>
     */
    protected static array $cache = [];

    /**
     * @return array{articleId: string, articleTitle: string, heading: string, text: string}|null
     */
    public static function best(string $question): ?array
    {
        $wanted = SearchGuide::stems($question);

        if ($wanted === []) {
            return null;
        }

        $best = null;
        $bestScore = 0;

        foreach (app(GuideLibrary::class)->visible() as $category) {
            foreach ($category['items'] ?? [] as $article) {
                $articleId = (string) ($article['id'] ?? '');

                if ($articleId === '') {
                    continue;
                }

                $titleStems = array_fill_keys(SearchGuide::stems((string) ($article['title'] ?? '')), true);

                foreach (static::passagesOf($articleId, $article) as $passage) {
                    $score = 0;
                    $matched = 0;

                    foreach ($wanted as $word) {
                        $hit = false;

                        if (isset($passage['headingStems'][$word])) {
                            $score += 3;
                            $hit = true;
                        }

                        if (isset($titleStems[$word])) {
                            $score += 2;
                            $hit = true;
                        }

                        if (isset($passage['stems'][$word])) {
                            $score += 1;
                            $hit = true;
                        }

                        $matched += $hit ? 1 : 0;
                    }

                    // A passage that shares one common word with a longer
                    // question is a wrong answer, and a wrong answer read as
                    // an answer is worse than a list of articles.
                    if ($matched < min(2, count($wanted)) || $score < 4) {
                        continue;
                    }

                    if ($score > $bestScore) {
                        $bestScore = $score;
                        $best = [
                            'articleId'    => $articleId,
                            'articleTitle' => (string) ($article['title'] ?? ''),
                            'heading'      => $passage['heading'],
                            'text'         => $passage['text'],
                        ];
                    }
                }
            }
        }

        return $best;
    }

    /**
     * The passage as an answer: its heading in bold, then its text.
     */
    public static function asAnswer(array $passage): string
    {
        $heading = $passage['heading'] !== '' ? $passage['heading'] : $passage['articleTitle'];

        return '**'.str_replace('*', '', $heading)."**\n\n".$passage['text'];
    }

    /**
     * @param  array<string, mixed>  $article
     * @return list<array{heading: string, text: string, stems: array<string, true>, headingStems: array<string, true>}>
     */
    protected static function passagesOf(string $articleId, array $article): array
    {
        if (isset(static::$cache[$articleId])) {
            return static::$cache[$articleId];
        }

        $raw = [];

        foreach ($article['steps'] ?? [] as $step) {
            $lines = [];

            if (filled($step['description'] ?? null)) {
                $lines[] = static::plain((string) $step['description']);
                $lines[] = '';
            }

            foreach (array_values((array) ($step['instructions'] ?? [])) as $index => $instruction) {
                $lines[] = ($index + 1).'. '.static::plain((string) $instruction);
            }

            foreach (['tip', 'note', 'important'] as $extra) {
                if (filled($step[$extra] ?? null) && is_string($step[$extra])) {
                    $lines[] = '';
                    $lines[] = static::plain($step[$extra]);
                }
            }

            $raw[] = ['heading' => static::plain((string) ($step['title'] ?? '')), 'text' => implode("\n", $lines)];
        }

        if (filled($article['htmlContent'] ?? null)) {
            $raw = array_merge($raw, static::sections((string) $article['htmlContent']));
        }

        $passages = [];

        foreach ($raw as $passage) {
            $text = static::shorten(trim($passage['text']));

            if ($text === '') {
                continue;
            }

            $passages[] = [
                'heading'      => trim($passage['heading']),
                'text'         => $text,
                'stems'        => array_fill_keys(SearchGuide::stems($text), true),
                'headingStems' => array_fill_keys(SearchGuide::stems($passage['heading']), true),
            ];
        }

        return static::$cache[$articleId] = $passages;
    }

    /**
     * Splits an article's HTML at its h2 and h3 headings.
     *
     * Public because ReadArticle gives the model the same text: most guide
     * articles keep their whole body in htmlContent, and one reader of that
     * HTML keeps the two from drifting apart.
     *
     * @return list<array{heading: string, text: string}>
     */
    public static function sections(string $html): array
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><div id="root">'.$html.'</div>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('root');

        if (! $root instanceof DOMElement) {
            return [];
        }

        $sections = [];
        $heading = '';
        $blocks = [];

        foreach ($root->childNodes as $node) {
            if ($node instanceof DOMElement && in_array(strtolower($node->nodeName), ['h2', 'h3'], true)) {
                $sections[] = ['heading' => $heading, 'text' => implode("\n\n", array_filter($blocks))];
                $heading = static::headingText($node);
                $blocks = [];

                continue;
            }

            $blocks[] = static::block($node);
        }

        $sections[] = ['heading' => $heading, 'text' => implode("\n\n", array_filter($blocks))];

        return $sections;
    }

    protected static function headingText(DOMElement $heading): string
    {
        $text = '';

        foreach ($heading->childNodes as $child) {
            // The "#" anchor after each heading is a link to itself.
            if ($child instanceof DOMElement && strtolower($child->nodeName) === 'a') {
                continue;
            }

            $text .= $child->textContent;
        }

        return static::squash($text);
    }

    /**
     * One block of the article as plain text with light markdown.
     */
    protected static function block(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return static::squash($node->textContent);
        }

        if (! $node instanceof DOMElement) {
            return '';
        }

        return match (strtolower($node->nodeName)) {
            'ul'             => static::listItems($node, false),
            'ol'             => static::listItems($node, true),
            'table'          => static::table($node),
            'pre'            => static::squash($node->textContent),
            'h4'             => '**'.static::squash(str_replace('*', '', $node->textContent)).'**',
            'div', 'section' => implode("\n\n", array_filter(array_map(
                fn (DOMNode $child): string => static::block($child),
                iterator_to_array($node->childNodes),
            ))),
            default => static::inline($node),
        };
    }

    protected static function listItems(DOMElement $list, bool $numbered): string
    {
        $lines = [];
        $number = 1;

        foreach ($list->childNodes as $item) {
            if (! $item instanceof DOMElement || strtolower($item->nodeName) !== 'li') {
                continue;
            }

            $text = static::inline($item);

            if ($text !== '') {
                $lines[] = ($numbered ? ($number++).'. ' : '- ').$text;
            }
        }

        return implode("\n", $lines);
    }

    protected static function table(DOMElement $table): string
    {
        $lines = [];

        foreach ($table->getElementsByTagName('tr') as $row) {
            $cells = [];

            foreach ($row->childNodes as $cell) {
                if ($cell instanceof DOMElement && in_array(strtolower($cell->nodeName), ['td', 'th'], true)) {
                    $cells[] = static::squash($cell->textContent);
                }
            }

            if (array_filter($cells) !== []) {
                $lines[] = '- '.implode(' — ', array_filter($cells));
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Text of an element on one line, keeping **bold**.
     */
    protected static function inline(DOMNode $node): string
    {
        $text = '';

        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $text .= $child->textContent;

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $name = strtolower($child->nodeName);

            $text .= match (true) {
                in_array($name, ['ul', 'ol'], true)    => ' '.str_replace("\n", ' ', static::listItems($child, $name === 'ol')).' ',
                in_array($name, ['strong', 'b'], true) => '**'.str_replace('*', '', static::squash($child->textContent)).'**',
                $name === 'br'                         => ' ',
                default                                => static::inline($child),
            };
        }

        return static::squash($text);
    }

    /**
     * A short HTML fragment (a step's instruction) as plain text.
     */
    protected static function plain(string $html): string
    {
        $html = (string) preg_replace('#<\s*(strong|b)\s*>(.*?)<\s*/\s*\1\s*>#is', '**$2**', $html);

        return static::squash(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    protected static function squash(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    protected static function shorten(string $text): string
    {
        if (mb_strlen($text) <= static::MAX_LENGTH) {
            return $text;
        }

        $kept = '';

        foreach (explode("\n", $text) as $line) {
            if (mb_strlen($kept) + mb_strlen($line) + 1 > static::MAX_LENGTH) {
                break;
            }

            $kept .= ($kept === '' ? '' : "\n").$line;
        }

        return $kept !== '' ? rtrim($kept)."\n\n…" : mb_substr($text, 0, static::MAX_LENGTH).'…';
    }
}
