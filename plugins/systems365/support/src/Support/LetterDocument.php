<?php

namespace Systems365\Support\Support;

use Illuminate\Support\Carbon;
use Systems365\Support\Enums\LetterType;
use Systems365\Support\Models\Letter;

/**
 * A letter printed on its own company's letterhead, through the shared
 * `support::pdfs.document` layout (one layout for every printed document,
 * R-8). The company and logo come from the letter's company, never the
 * session's: a staff member working in another company still prints the
 * letter as the company that wrote it.
 *
 * Letters, and only letters, print the company's edited letterhead
 * (CompanyLetterhead, 2026-12-24); invoices keep PrintedDocument::company().
 */
class LetterDocument
{
    /**
     * @return array<string, mixed>
     */
    public static function data(Letter $letter): array
    {
        // The company's own letterhead (2026-12-24): edited lines over the
        // company record, read by the letter's company, never the session's.
        $letterhead = CompanyLetterhead::forLetters((int) $letter->company_id);

        $recipientLines = collect(preg_split('/\R/', (string) $letter->recipient_address) ?: [])
            ->map(fn (string $line): string => trim($line))
            ->filter()
            ->values()
            ->all();

        return [
            'title'         => $letter->type?->label() ?? '',
            'number'        => (string) $letter->number,
            'accent'        => $letterhead['accent'],
            'company'       => $letterhead['company'],
            'letter_footer' => $letterhead['footer'],
            'logo_center'   => $letterhead['logo_center'],
            'party_label'   => __('support::letters.pdf.to'),
            'party'         => ['name' => (string) $letter->recipient_name, 'lines' => $recipientLines, 'tax_id' => null],
            'meta'          => array_values(array_filter([
                $letter->letter_date ? [__('support::letters.pdf.date'), $letter->letter_date->translatedFormat('j F Y')] : null,
            ])),
            // The layout prints the letter block instead of the line table
            // when these are set; both are printed escaped (subject with
            // {{ }}, body through e() and nl2br), never as HTML.
            'letter_subject' => (string) $letter->subject,
            'letter_body'    => (string) $letter->body,
            'lines'          => [],
            'totals'         => [],
            'show_discount'  => false,
            'notes'          => null,
            'terms'          => null,
        ];
    }

    /**
     * A sample letter on the company's letterhead with unsaved values, for
     * the letterhead page's live preview. The same layout and escaping as a
     * real letter.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function sample(int $companyId, array $values): array
    {
        $letterhead = CompanyLetterhead::forLetters($companyId, $values);

        return [
            'title'          => LetterType::LETTER->label(),
            'number'         => 'LTR-'.now()->format('y').'0001',
            'accent'         => $letterhead['accent'],
            'company'        => $letterhead['company'],
            'letter_footer'  => $letterhead['footer'],
            'logo_center'    => $letterhead['logo_center'],
            'party_label'    => __('support::letters.pdf.to'),
            'party'          => ['name' => __('support::letters.letterhead.sample-recipient'), 'lines' => [], 'tax_id' => null],
            'meta'           => [[__('support::letters.pdf.date'), now()->translatedFormat('j F Y')]],
            'letter_subject' => __('support::letters.letterhead.sample-subject'),
            'letter_body'    => __('support::letters.letterhead.sample-body'),
            'lines'          => [],
            'totals'         => [],
            'show_discount'  => false,
            'notes'          => null,
            'terms'          => null,
        ];
    }

    /**
     * The letter being typed, on its company's letterhead, for the live
     * preview of the create and edit pages (owner, 2026-12-26: "the letter
     * head should show while editing"). Built through data() on an unsaved
     * copy, so the preview is the printed letter: same layout, same
     * escaping, and the letterhead of the company passed in (the record's
     * own on edit), never another one.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function preview(int $companyId, array $values, ?string $number = null): array
    {
        $letter = new Letter;
        $type = LetterType::tryFrom((string) ($values['type'] ?? '')) ?? LetterType::LETTER;

        $letter->forceFill([
            'company_id'        => $companyId,
            'type'              => $type,
            'number'            => (string) $number,
            'subject'           => mb_substr((string) ($values['subject'] ?? ''), 0, 255),
            'recipient_name'    => mb_substr((string) ($values['recipient_name'] ?? ''), 0, 255),
            'recipient_address' => mb_substr((string) ($values['recipient_address'] ?? ''), 0, 2000),
            'body'              => mb_substr((string) ($values['body'] ?? ''), 0, 20000),
            'letter_date'       => rescue(fn () => filled($values['letter_date'] ?? null) ? Carbon::parse((string) $values['letter_date']) : null, null, false),
        ]);

        return static::data($letter);
    }

    public static function fileName(Letter $letter): string
    {
        return preg_replace('/[^A-Za-z0-9_-]+/', '_', $letter->number ?: 'letter-'.$letter->getKey()).'.pdf';
    }
}
