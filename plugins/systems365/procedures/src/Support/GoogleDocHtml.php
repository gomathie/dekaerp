<?php

namespace Systems365\Procedure\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Reads the HTML of a Google Docs "Web page (.html, zipped)" export as plain
 * text (plan 12 Task 10, D-SOP-13): the document's sections, each with an
 * introduction and steps.
 *
 * Only text is taken, by walking the parsed tree: no tag, attribute, style,
 * script or link address is ever copied, so nothing in the file can become
 * markup in our pages. That is why no HTML cleaner is used: there is no HTML
 * left to clean, and the screens escape the text.
 *
 * Reviewers' comments exported with the Doc and its table of contents are
 * left out: the first are notes between colleagues, the second repeats the
 * headings.
 *
 * @phpstan-type DocStep array{title: string, lines: list<string>, images: list<string>}
 * @phpstan-type DocSection array{title: string, intro: list<string>, steps: list<DocStep>}
 */
class GoogleDocHtml
{
    protected const SKIPPED = [
        'script', 'style', 'head', 'title', 'noscript', 'template', 'iframe', 'object', 'embed',
        'svg', 'math', 'form', 'input', 'button', 'select', 'textarea', 'link', 'meta', 'base',
    ];

    protected const BLOCKS = [
        'address', 'article', 'aside', 'blockquote', 'body', 'center', 'dd', 'div', 'dl', 'dt', 'figcaption',
        'figure', 'footer', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'html', 'li', 'main', 'nav',
        'ol', 'p', 'pre', 'section', 'table', 'ul',
    ];

    /**
     * Deeper nesting than any document has; a file built to exhaust the
     * stack is cut off here.
     */
    protected const MAX_NESTING = 100;

    /**
     * @var list<array{type: string, text: string, level: int, ordered: bool}>
     */
    protected array $events = [];

    protected ?string $documentTitle = null;

    /**
     * Each top-level heading is a section. A document without headings is
     * one section named after the document, and text before the first
     * heading becomes a section of its own, so nothing is dropped silently.
     *
     * @return list<DocSection>
     */
    public static function sections(string $html, string $fallbackTitle): array
    {
        $reader = new self;
        $reader->read($html);

        $title = $reader->documentTitle ?? $fallbackTitle;
        $top = $reader->topLevel($reader->events);

        if ($top === null) {
            return $reader->events === [] ? [] : [$reader->section($title, $reader->events)];
        }

        $sections = [];
        $current = ['title' => $title, 'events' => []];

        foreach ($reader->events as $event) {
            if ($event['type'] === 'heading' && $event['level'] === $top) {
                $sections[] = $current;
                $current = ['title' => $event['text'], 'events' => []];

                continue;
            }

            $current['events'][] = $event;
        }

        $sections[] = $current;

        // Before the first heading there is usually nothing (or the title).
        if ($sections[0]['events'] === []) {
            array_shift($sections);
        }

        return array_map(fn (array $section): array => $reader->section($section['title'], $section['events']), $sections);
    }

    /**
     * The whole page as one procedure: its top headings become the steps.
     * For a file that is one Doc tab (2026-12-22, HiTrace): Google's exports
     * drop tab titles, so the file is the only boundary a tab keeps.
     *
     * @return list<DocSection>
     */
    public static function whole(string $html, string $title): array
    {
        $reader = new self;
        $reader->read($html);

        return $reader->events === [] ? [] : [$reader->section($title, $reader->events)];
    }

    protected function read(string $html): void
    {
        $document = new DOMDocument;

        $previous = libxml_use_internal_errors(true);

        try {
            // NONET: nothing in the file may make the server fetch an address.
            // The prefix says UTF-8, which Google writes; without it libxml
            // reads accents as Latin-1.
            $loaded = trim($html) !== ''
                && $document->loadHTML('<?xml encoding="UTF-8">'.mb_scrub($html, 'UTF-8'), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $body = $loaded ? $document->getElementsByTagName('body')->item(0) : null;

        if ($body instanceof DOMElement) {
            $this->walk($body, 0);
        }
    }

    /**
     * Text outside any paragraph is gathered into lines; blocks are read by
     * their kind.
     */
    protected function walk(DOMNode $parent, int $nesting): void
    {
        if ($nesting > self::MAX_NESTING) {
            return;
        }

        $text = '';
        $images = [];

        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && in_array(strtolower($child->nodeName), self::BLOCKS, true)) {
                $this->lines($text, $images);
                $text = '';
                $images = [];
                $this->block($child, $nesting + 1);

                continue;
            }

            $text .= $this->inline($child, $images, $nesting + 1);
        }

        $this->lines($text, $images);
    }

    protected function block(DOMElement $element, int $nesting): void
    {
        $tag = strtolower($element->nodeName);

        if ($this->isComment($element) || $this->isContentsEntry($element)) {
            return;
        }

        $images = [];

        if (preg_match('/^h([1-6])$/', $tag, $matches)) {
            $text = $this->clean($this->inline($element, $images, $nesting), keepLines: false);

            if ($text !== '') {
                $this->add('heading', $text, (int) $matches[1]);
            }

            $this->images($images);

            return;
        }

        if ($tag === 'p') {
            $text = $this->inline($element, $images, $nesting);
            $title = $this->clean($text, keepLines: false);

            // Google writes the document's title as <p class="title">.
            if ($this->documentTitle === null
                && $title !== ''
                && in_array('title', preg_split('/\s+/', $element->getAttribute('class')) ?: [], true)) {
                $this->documentTitle = $title;
                $text = '';
            }

            $this->lines($text, $images);

            return;
        }

        if ($tag === 'ol' || $tag === 'ul') {
            $this->items($element, 0, $nesting);

            return;
        }

        if ($tag === 'table') {
            $this->rows($element, $nesting);

            return;
        }

        $this->walk($element, $nesting);
    }

    /**
     * A table row is one line, its cells separated by a bar. A table inside
     * a cell is read as that cell's text.
     */
    protected function rows(DOMElement $table, int $nesting): void
    {
        foreach ($table->childNodes as $row) {
            if (! $row instanceof DOMElement) {
                continue;
            }

            if (in_array(strtolower($row->nodeName), ['thead', 'tbody', 'tfoot'], true)) {
                $this->rows($row, $nesting + 1);

                continue;
            }

            $cells = [];
            $images = [];

            foreach ($row->childNodes as $cell) {
                $cells[] = $this->clean($this->inline($cell, $images, $nesting), keepLines: false);
            }

            // Empty cells stay, so the columns line up when the screens draw
            // the rows as a table; a row with nothing in it is dropped.
            if (implode('', $cells) !== '') {
                $this->lines(implode(' | ', array_map(fn (string $cell): string => str_replace('|', '/', $cell), $cells)), $images);
            } else {
                $this->images($images);
            }
        }
    }

    /**
     * Google writes every list level as its own list and names the level in
     * the class ("lst-kix_abc-1"); other exports nest them.
     */
    protected function items(DOMElement $list, int $depth, int $nesting): void
    {
        if ($nesting > self::MAX_NESTING) {
            return;
        }

        if (preg_match('/\blst-[A-Za-z0-9_]+-(\d)\b/', $list->getAttribute('class'), $matches)) {
            $depth = (int) $matches[1];
        }

        $ordered = strtolower($list->nodeName) === 'ol';

        foreach ($list->childNodes as $item) {
            if (! $item instanceof DOMElement) {
                continue;
            }

            if (in_array(strtolower($item->nodeName), ['ol', 'ul'], true)) {
                $this->items($item, $depth + 1, $nesting + 1);

                continue;
            }

            $images = [];
            $nested = [];
            $lines = $this->split($this->inline($item, $images, $nesting, $nested));

            if ($lines !== []) {
                $this->add('item', array_shift($lines), $depth, $ordered);
            }

            foreach ($lines as $line) {
                $this->add('line', $line);
            }

            $this->images($images);

            foreach ($nested as $inner) {
                $this->items($inner, $depth + 1, $nesting + 1);
            }
        }
    }

    /**
     * The text of a node. Pictures found on the way go to $images, nested
     * lists to $lists when the caller wants them apart.
     *
     * @param  list<string>  $images
     * @param  list<DOMElement>|null  $lists
     */
    protected function inline(DOMNode $node, array &$images, int $nesting, ?array &$lists = null): string
    {
        if ($node instanceof DOMText) {
            return preg_replace('/\s+/u', ' ', $node->nodeValue ?? '') ?? '';
        }

        if (! $node instanceof DOMElement || $nesting > self::MAX_NESTING * 2) {
            return '';
        }

        $tag = strtolower($node->nodeName);

        if (in_array($tag, self::SKIPPED, true)) {
            return '';
        }

        if ($tag === 'br') {
            return "\n";
        }

        if ($tag === 'img') {
            $images[] = $node->getAttribute('src');

            return '';
        }

        // The "[a]" mark of a reviewer's comment.
        if ($tag === 'a' && str_starts_with($node->getAttribute('href'), '#cmnt')) {
            return '';
        }

        if ($lists !== null && ($tag === 'ol' || $tag === 'ul')) {
            $lists[] = $node;

            return '';
        }

        $text = '';

        foreach ($node->childNodes as $child) {
            $text .= $this->inline($child, $images, $nesting + 1, $lists);
        }

        return in_array($tag, self::BLOCKS, true) ? "\n".$text."\n" : $text;
    }

    /**
     * The box of a reviewer's comment at the end of the export: a <div> of
     * paragraphs, the first starting with a link back to its mark.
     */
    protected function isComment(DOMElement $element): bool
    {
        foreach ($element->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->nodeName);

            if ($tag === 'a' && str_starts_with($child->getAttribute('href'), '#cmnt_ref')) {
                return true;
            }

            return strtolower($element->nodeName) === 'div' && $tag === 'p' && $this->isComment($child);
        }

        return false;
    }

    /**
     * A line of the table of contents: a link to a heading of this document
     * and at most a page number.
     */
    protected function isContentsEntry(DOMElement $element): bool
    {
        if (strtolower($element->nodeName) !== 'p') {
            return false;
        }

        $linked = '';

        foreach ($element->getElementsByTagName('a') as $link) {
            if (str_starts_with($link->getAttribute('href'), '#h.')) {
                $linked .= $link->textContent;
            }
        }

        return $linked !== ''
            && preg_match('/^[\s\d.\x{00a0}]*$/u', str_replace($linked, '', $element->textContent)) === 1;
    }

    /**
     * @param  list<string>  $images
     */
    protected function lines(string $text, array $images): void
    {
        foreach ($this->split($text) as $line) {
            $this->add('line', $line);
        }

        $this->images($images);
    }

    /**
     * @param  list<string>  $images
     */
    protected function images(array $images): void
    {
        foreach ($images as $source) {
            $this->add('image', $source);
        }
    }

    protected function add(string $type, string $text, int $level = 0, bool $ordered = false): void
    {
        $this->events[] = ['type' => $type, 'text' => $text, 'level' => $level, 'ordered' => $ordered];
    }

    /**
     * @return list<string>
     */
    protected function split(string $text): array
    {
        return array_values(array_filter(
            array_map(fn (string $line): string => $this->clean($line), explode("\n", $text)),
            fn (string $line): bool => $line !== '',
        ));
    }

    protected function clean(string $text, bool $keepLines = true): string
    {
        // Control characters and the marks that turn text around or hide it
        // have no place in an instruction someone will copy.
        $text = preg_replace('/[\x{0000}-\x{0008}\x{000b}\x{000c}\x{000e}-\x{001f}\x{007f}\x{200b}\x{202a}-\x{202e}\x{2066}-\x{2069}\x{feff}]/u', '', $text) ?? '';
        $text = preg_replace($keepLines ? '/[^\S\n]+/u' : '/\s+/u', ' ', $text) ?? '';

        return trim($text);
    }

    /**
     * @param  list<array{type: string, text: string, level: int, ordered: bool}>  $events
     */
    protected function topLevel(array $events): ?int
    {
        $levels = array_column(array_filter($events, fn (array $event): bool => $event['type'] === 'heading'), 'level');

        return $levels === [] ? null : min($levels);
    }

    /**
     * The next level of headings starts the steps. Without any, the numbered
     * items of the first level do; without those the section is one step.
     *
     * @param  list<array{type: string, text: string, level: int, ordered: bool}>  $events
     * @return DocSection
     */
    protected function section(string $title, array $events): array
    {
        $level = $this->topLevel($events);
        $isNumbered = fn (array $event): bool => $event['type'] === 'item' && $event['ordered'] && $event['level'] === 0;

        $starts = $level !== null
            ? fn (array $event): bool => $event['type'] === 'heading' && $event['level'] === $level
            : $isNumbered;

        $intro = [];
        $early = [];
        $steps = [];

        foreach ($events as $event) {
            if ($starts($event)) {
                $steps[] = ['title' => $event['text'], 'lines' => [], 'images' => []];

                continue;
            }

            $last = array_key_last($steps);

            if ($event['type'] === 'image') {
                // A picture belongs to the step it follows; one before the
                // first step goes to that step.
                if ($last === null) {
                    $early[] = $event['text'];
                } else {
                    $steps[$last]['images'][] = $event['text'];
                }

                continue;
            }

            if ($last === null) {
                $intro[] = $event['text'];
            } else {
                $steps[$last]['lines'][] = $event['text'];
            }
        }

        // Plain paragraphs only: one step holding them, for the editor to split.
        if ($steps === []) {
            $steps[] = ['title' => $title, 'lines' => $intro, 'images' => []];
            $intro = [];
        }

        $steps[0]['images'] = [...$early, ...$steps[0]['images']];

        return ['title' => $title, 'intro' => $intro, 'steps' => $steps];
    }
}
