<?php

namespace Systems365\CustomerMessage\Support;

/**
 * Turns a stored contact number into the international form a company's own
 * SMS provider needs (CompanySms::normalizePhoneNumber requires "+").
 *
 * Why: contacts are typed as people say them. On 2026-12-05, 5 of HiTrace's
 * 13 numbers were local ("024…") and would all have been skipped. A local
 * number takes the company's country calling code.
 */
class PhoneNumbers
{
    public static function international(?string $number, ?string $countryCallingCode): ?string
    {
        $digits = preg_replace('/[\s().\-\/]/', '', trim((string) $number));

        if (! is_string($digits) || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = '+'.substr($digits, 2);
        }

        if (! str_starts_with($digits, '+')) {
            $code = preg_replace('/\D/', '', (string) $countryCallingCode);

            if (! ctype_digit($digits) || $code === '' || $code === null) {
                return null;
            }

            $digits = str_starts_with($digits, '0')
                ? '+'.$code.ltrim($digits, '0')
                : (str_starts_with($digits, $code) ? '+'.$digits : '+'.$code.$digits);
        }

        return preg_match('/^\+[1-9]\d{7,14}$/', $digits) ? $digits : null;
    }
}
