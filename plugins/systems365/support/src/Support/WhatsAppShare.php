<?php

namespace Systems365\Support\Support;

use Systems365\Support\Models\Company;
use Systems365\Support\Models\Country;

/**
 * "Share on WhatsApp" links (user, 2026-12-24: invoices, shipment tracking,
 * procedures, letters). The server never sends anything: the link opens
 * WhatsApp on the person's own phone or computer with the text ready, and
 * they press send. One builder for every screen, so the number and text
 * rules cannot drift apart.
 */
class WhatsAppShare
{
    /** WhatsApp refuses very long prefilled text; a share is a short note and a link. */
    public const MAX_TEXT = 1000;

    /**
     * @param  string|null  $phone  the recipient's number as typed on the contact, or null
     * @param  string|null  $dialCode  the company's country calling code ("+233", "233")
     */
    public static function url(?string $phone, string $text, ?string $dialCode = null): string
    {
        $text = mb_substr(trim($text), 0, self::MAX_TEXT);
        $number = static::number($phone, $dialCode);

        return 'https://wa.me/'.($number ?? '').'?text='.rawurlencode($text);
    }

    /**
     * Digits only, in the international form wa.me needs. A local number
     * (leading 0) gets the company's calling code; without one the number is
     * left out rather than guessed, so the person picks the chat themselves.
     */
    public static function number(?string $phone, ?string $dialCode = null): ?string
    {
        $phone = trim((string) $phone);

        if ($phone === '') {
            return null;
        }

        $international = str_starts_with($phone, '+') || str_starts_with($phone, '00');
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($phone, '00')) {
            $digits = substr($digits, 2);
        }

        if ($digits === '' || strlen($digits) < 6 || strlen($digits) > 15) {
            return null;
        }

        if ($international) {
            return $digits;
        }

        if (str_starts_with($digits, '0')) {
            $code = preg_replace('/\D+/', '', (string) $dialCode) ?? '';

            return $code === '' ? null : $code.ltrim($digits, '0');
        }

        // Already written without a plus but with its country code.
        return $digits;
    }

    /** The calling code of a company's country, read past the scopes. */
    public static function dialCodeFor(?int $companyId): ?string
    {
        if (! $companyId) {
            return null;
        }

        $countryId = Company::withoutGlobalScopes()->whereKey($companyId)->value('country_id');

        return $countryId ? Country::query()->whereKey($countryId)->value('phone_code') : null;
    }
}
