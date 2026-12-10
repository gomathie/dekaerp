<?php

namespace Systems365\Assistant\Support;

use Illuminate\Support\HtmlString;

/**
 * Turns the model's answer into safe HTML (plan §5, Output).
 *
 * Everything is escaped first; only a small subset is then rebuilt from the
 * escaped text: paragraphs, bulleted and numbered lists, and **bold**. Links
 * are dropped (their text is kept): the model can be steered by text it read,
 * so an address it writes is never trusted. The links shown under an answer
 * are the ones our own tools built (ToolContext).
 */
class AnswerRenderer
{
    protected const BULLET = '/^\s*[-*•]\s+/u';

    protected const NUMBERED = '/^\s*\d+[.)]\s+/';

    public static function toHtml(?string $text): HtmlString
    {
        $text = static::withoutLinks((string) $text);

        $blocks = preg_split("/\n\s*\n/", trim(str_replace("\r\n", "\n", $text))) ?: [];
        $html = [];

        foreach ($blocks as $block) {
            $lines = array_values(array_filter(array_map('rtrim', explode("\n", $block)), fn (string $line): bool => trim($line) !== ''));

            // A block may open with a sentence and continue with a list
            // ("Steps:" then "- ..."), so each block is read as runs of
            // plain lines, bullets and numbered items.
            foreach (static::runs($lines) as [$kind, $run]) {
                $html[] = match ($kind) {
                    'ul' => '<ul>'.implode('', array_map(
                        fn (string $line): string => '<li>'.static::inline((string) preg_replace(self::BULLET, '', $line)).'</li>',
                        $run,
                    )).'</ul>',
                    'ol' => '<ol>'.implode('', array_map(
                        fn (string $line): string => '<li>'.static::inline((string) preg_replace(self::NUMBERED, '', $line)).'</li>',
                        $run,
                    )).'</ol>',
                    default => '<p>'.implode('<br>', array_map(
                        fn (string $line): string => static::inline((string) preg_replace('/^\s*#{1,6}\s+/', '', $line)),
                        $run,
                    )).'</p>',
                };
            }
        }

        return new HtmlString(implode('', $html));
    }

    /**
     * Markdown links become their text; bare addresses are removed.
     */
    public static function withoutLinks(string $text): string
    {
        $text = (string) preg_replace('/!?\[([^\]]*)\]\((?:[^()]|\([^()]*\))*\)/u', '$1', $text);

        return (string) preg_replace('#\b(?:https?://|www\.)\S+#iu', '', $text);
    }

    /**
     * @param  array<int, string>  $lines
     * @return list<array{0: string, 1: list<string>}>
     */
    protected static function runs(array $lines): array
    {
        $runs = [];

        foreach ($lines as $line) {
            $kind = match (true) {
                (bool) preg_match(self::BULLET, $line)   => 'ul',
                (bool) preg_match(self::NUMBERED, $line) => 'ol',
                default                                  => 'p',
            };

            $last = array_key_last($runs);

            if ($last !== null && $runs[$last][0] === $kind) {
                $runs[$last][1][] = $line;
            } else {
                $runs[] = [$kind, [$line]];
            }
        }

        return $runs;
    }

    protected static function inline(string $line): string
    {
        $escaped = e(trim($line));

        return (string) preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $escaped);
    }
}
