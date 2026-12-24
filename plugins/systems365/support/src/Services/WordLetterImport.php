<?php

namespace Systems365\Support\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Validation\ValidationException;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\LetterType;
use Systems365\Support\Models\Letter;
use ZipArchive;

/**
 * A Word file (.docx) becomes a letter or template on the company letterhead
 * (HiTrace, user 2026-12-24: "create additional agreements or upload them on
 * the same letterhead").
 *
 * The file is hostile input, by the same rules as procedures'
 * GoogleDocImport: the type is read from the bytes, the zip is never
 * unpacked to disk (one entry is read into memory by name), names with "..",
 * a backslash, a drive or a leading "/" refuse the whole file, and sizes are
 * capped before anything is read. The XML is parsed without network and with
 * any DOCTYPE refused, so no entity can reach a file or an address. Only the
 * text survives: images, fields and formatting are dropped, and the letter
 * prints it escaped like any other. It is saved through LetterWriter, which
 * asks the create right and numbers letters, so an upload is never a second
 * way in.
 */
class WordLetterImport
{
    public const MAX_BYTES = 10 * 1024 * 1024;

    public const MAX_UNPACKED_BYTES = 50 * 1024 * 1024;

    public const MAX_DOCUMENT_XML_BYTES = 20 * 1024 * 1024;

    public const MAX_ENTRIES = 2000;

    /** LetterWriter's body limit; longer text is refused, never cut short. */
    public const MAX_BODY_CHARACTERS = 20000;

    protected const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    public function __construct(protected LetterWriter $writer) {}

    public function import(string $path, string $originalName, string $type, bool $isTemplate, ?int $companyId = null, ?User $actor = null): Letter
    {
        $body = $this->text($path);

        if (mb_strlen($body) > self::MAX_BODY_CHARACTERS) {
            throw $this->refuse('too-long');
        }

        return $this->writer->create([
            'type'    => LetterType::tryFrom($type)?->value ?? LetterType::AGREEMENT->value,
            'subject' => $this->subject($originalName),
            'body'    => $body,
        ], $isTemplate, $companyId, $actor);
    }

    /**
     * The document's text: paragraphs as lines with a blank line between,
     * table rows as "cell | cell".
     */
    public function text(string $path): string
    {
        if (! is_file($path) || filesize($path) === 0 || filesize($path) > self::MAX_BYTES) {
            throw $this->refuse('size');
        }

        $handle = fopen($path, 'rb');
        $magic = $handle ? fread($handle, 4) : '';

        if ($handle) {
            fclose($handle);
        }

        if ($magic !== "PK\x03\x04") {
            throw $this->refuse('not-word');
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw $this->refuse('not-word');
        }

        try {
            $xml = $this->documentXml($zip);
        } finally {
            $zip->close();
        }

        return $this->paragraphs($xml);
    }

    protected function documentXml(ZipArchive $zip): string
    {
        if ($zip->numFiles < 1 || $zip->numFiles > self::MAX_ENTRIES) {
            throw $this->refuse('not-word');
        }

        $unpacked = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stat = $zip->statIndex($index);
            $name = (string) ($stat['name'] ?? '');

            if ($name === '' || str_contains($name, '..') || str_contains($name, '\\')
                || str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name) === 1) {
                throw $this->refuse('unsafe');
            }

            $unpacked += (int) ($stat['size'] ?? 0);

            if ($unpacked > self::MAX_UNPACKED_BYTES) {
                throw $this->refuse('size');
            }
        }

        $stat = $zip->statName('word/document.xml');

        if ($stat === false) {
            throw $this->refuse('not-word');
        }

        if ((int) $stat['size'] > self::MAX_DOCUMENT_XML_BYTES) {
            throw $this->refuse('size');
        }

        $xml = $zip->getFromName('word/document.xml');

        if (! is_string($xml) || $xml === '') {
            throw $this->refuse('not-word');
        }

        return $xml;
    }

    protected function paragraphs(string $xml): string
    {
        // A DOCTYPE is how an XML entity reaches a file or an address; Word
        // never writes one, so any file that has one is refused outright.
        if (stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
            throw $this->refuse('unsafe');
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            throw $this->refuse('not-word');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', self::W);
        $body = $xpath->query('/w:document/w:body')->item(0);

        if (! $body instanceof DOMElement) {
            throw $this->refuse('not-word');
        }

        $blocks = [];

        foreach ($body->childNodes as $node) {
            if (! $node instanceof DOMElement || $node->namespaceURI !== self::W) {
                continue;
            }

            if ($node->localName === 'p') {
                $blocks[] = $this->runText($node);
            } elseif ($node->localName === 'tbl') {
                $rows = [];

                foreach ($xpath->query('./w:tr', $node) as $row) {
                    $cells = [];

                    foreach ($xpath->query('./w:tc', $row) as $cell) {
                        $cells[] = trim(preg_replace('/\s+/u', ' ', $this->runText($cell)) ?? '');
                    }

                    $rows[] = implode(' | ', $cells);
                }

                $blocks[] = implode("\n", $rows);
            }
        }

        $text = implode("\n\n", array_map(fn (string $block): string => rtrim($block), $blocks));
        $text = preg_replace('/[^\P{C}\n\t]/u', '', $text) ?? '';
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? '';

        return trim($text);
    }

    /**
     * The visible text under a node: text runs, tabs and line breaks. Field
     * codes (w:instrText) and deleted text (w:delText) are not w:t and so
     * are left out; images carry no w:t.
     */
    protected function runText(DOMElement $node): string
    {
        $text = '';

        foreach ($node->getElementsByTagNameNS(self::W, '*') as $element) {
            match ($element->localName) {
                't'        => $text .= $element->textContent,
                'tab'      => $text .= "\t",
                'br', 'cr' => $text .= "\n",
                'p'        => $text .= $text === '' ? '' : "\n",
                default    => null,
            };
        }

        return $text;
    }

    protected function subject(string $originalName): string
    {
        $name = pathinfo($originalName, PATHINFO_FILENAME);
        $name = trim(preg_replace('/[\p{C}]+/u', '', (string) $name) ?? '');

        return mb_substr($name !== '' ? $name : __('support::letters.upload.untitled'), 0, 255);
    }

    protected function refuse(string $reason): ValidationException
    {
        return ValidationException::withMessages(['file' => __('support::letters.upload.refused.'.$reason)]);
    }
}
