<?php

namespace Systems365\Support\Support;

use Systems365\Support\Models\Company;
use Systems365\Support\Models\Letter;

/**
 * A letter printed on its own company's letterhead, through the shared
 * `support::pdfs.document` layout (one layout for every printed document,
 * R-8). The company and logo come from the letter's company, never the
 * session's: a staff member working in another company still prints the
 * letter as the company that wrote it.
 */
class LetterDocument
{
    /**
     * @return array<string, mixed>
     */
    public static function data(Letter $letter): array
    {
        $company = Company::withoutGlobalScopes()->find($letter->company_id);

        $recipientLines = collect(preg_split('/\R/', (string) $letter->recipient_address) ?: [])
            ->map(fn (string $line): string => trim($line))
            ->filter()
            ->values()
            ->all();

        return [
            'title'         => $letter->type?->label() ?? '',
            'number'        => (string) $letter->number,
            'accent'        => PrintedDocument::accent($company),
            'company'       => PrintedDocument::company($company),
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

    public static function fileName(Letter $letter): string
    {
        return preg_replace('/[^A-Za-z0-9_-]+/', '_', $letter->number ?: 'letter-'.$letter->getKey()).'.pdf';
    }
}
