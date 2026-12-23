<?php

namespace Systems365\Support\Support;

use Systems365\Support\Models\Company;
use Systems365\Support\Models\Letterhead;

/**
 * The one reader of a company's letterhead for letters (HiTrace, user
 * 2026-12-24: every line on the letterhead editable).
 *
 * Saved values win; an empty one falls back to the company record, so a
 * company that never edits its letterhead prints exactly as before. Read past
 * the scopes by the letter's own company, never the session's. Only letters
 * use it: invoices and other documents keep PrintedDocument::company(), so
 * a letterhead edit never changes an invoice.
 */
class CompanyLetterhead
{
    public const LOGO_POSITIONS = ['left', 'center'];

    /**
     * The values the page starts from and the letter prints with: saved
     * values over the company record's.
     *
     * @return array<string, ?string>
     */
    public static function values(int $companyId): array
    {
        $saved = Letterhead::query()->where('company_id', $companyId)->first();
        $defaults = static::defaults($companyId);

        return collect(Letterhead::FIELDS)
            ->mapWithKeys(fn (string $field): array => [
                $field => filled($saved?->{$field}) ? (string) $saved->{$field} : $defaults[$field],
            ])
            ->all();
    }

    /**
     * What the company record says, field by field.
     *
     * @return array<string, ?string>
     */
    public static function defaults(int $companyId): array
    {
        $company = Company::withoutGlobalScopes()->find($companyId);
        $printed = PrintedDocument::company($company);

        return [
            'company_name'  => $printed['name'] !== '' ? $printed['name'] : null,
            'tagline'       => null,
            'address'       => $printed['lines'] === [] ? null : implode("\n", $printed['lines']),
            'phone'         => $printed['phone'],
            'email'         => $printed['email'],
            'website'       => $printed['website'],
            'registration'  => $printed['tax_id'] !== null ? __('support::documents.tax-id').': '.$printed['tax_id'] : null,
            'footer'        => null,
            'accent_color'  => filled($company?->color) ? (string) $company->color : null,
            'logo_position' => 'left',
        ];
    }

    /**
     * The layout's parts for a letter of this company. $values replaces the
     * saved ones (the page's preview of unsaved changes).
     *
     * @param  array<string, mixed>|null  $values
     * @return array{company: array<string, mixed>, accent: string, footer: ?string, logo_center: bool}
     */
    public static function forLetters(int $companyId, ?array $values = null): array
    {
        $values = $values === null
            ? static::values($companyId)
            : array_merge(static::defaults($companyId), array_filter(
                array_intersect_key($values, array_flip(Letterhead::FIELDS)),
                fn (mixed $value): bool => filled($value),
            ));

        $lines = fn (mixed $text): array => collect(preg_split('/\R/', (string) $text) ?: [])
            ->map(fn (string $line): string => trim($line))
            ->filter(fn (string $line): bool => $line !== '')
            ->values()
            ->all();

        // Every value is printed by the layout through {{ }}; the colour is
        // printed into a style rule, so it passes the hex-only guard instead.
        return [
            'company' => [
                'name'         => (string) ($values['company_name'] ?? ''),
                'tagline'      => filled($values['tagline'] ?? null) ? (string) $values['tagline'] : null,
                'lines'        => $lines($values['address'] ?? null),
                'tax_id'       => null,
                'registration' => $lines($values['registration'] ?? null),
                'phone'        => filled($values['phone'] ?? null) ? (string) $values['phone'] : null,
                'email'        => filled($values['email'] ?? null) ? (string) $values['email'] : null,
                'website'      => filled($values['website'] ?? null) ? (string) $values['website'] : null,
                'logo'         => PrintedDocument::logo(Company::withoutGlobalScopes()->find($companyId)),
            ],
            'accent'      => PrintedDocument::accentFrom($values['accent_color'] ?? null),
            'footer'      => filled($values['footer'] ?? null) ? (string) $values['footer'] : null,
            'logo_center' => ($values['logo_position'] ?? 'left') === 'center',
        ];
    }
}
