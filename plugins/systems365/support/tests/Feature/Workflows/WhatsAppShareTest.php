<?php

use Illuminate\Validation\ValidationException;
use Systems365\Support\Support\PhoneTime;
use Systems365\Support\Support\WhatsAppShare;

/**
 * "Share on WhatsApp" (user, 2026-12-24): one link builder for invoices,
 * shipment tracking, procedures and letters. DEKA sends nothing; the link
 * opens WhatsApp with the text ready.
 */
it('builds a wa.me link with the number as digits and the text encoded', function (): void {
    expect(WhatsAppShare::url('+233 (24) 412-3456', 'Invoice INV-260001: https://x.test/a?b=1&c=2'))
        ->toBe('https://wa.me/233244123456?text='.rawurlencode('Invoice INV-260001: https://x.test/a?b=1&c=2'))
        ->and(WhatsAppShare::url('00260971234567', 'Hi'))->toBe('https://wa.me/260971234567?text=Hi');
});

it('gives a local number the company calling code, and leaves it out without one', function (): void {
    expect(WhatsAppShare::number('024 412 3456', '+233'))->toBe('233244123456')
        ->and(WhatsAppShare::number('024 412 3456', null))->toBeNull()
        ->and(WhatsAppShare::url('024 412 3456', 'Hi'))->toBe('https://wa.me/?text=Hi')
        ->and(WhatsAppShare::url(null, 'Hi'))->toBe('https://wa.me/?text=Hi')
        ->and(WhatsAppShare::number('12', '+233'))->toBeNull();
});

it('caps the text length', function (): void {
    $url = WhatsAppShare::url(null, str_repeat('a', 5000));

    expect(strlen(rawurldecode(substr($url, strlen('https://wa.me/?text=')))))->toBe(WhatsAppShare::MAX_TEXT);
});

it('accepts a phone time within 72 hours and refuses one outside it', function (): void {
    expect(PhoneTime::parse(null))->toBeNull()
        ->and(PhoneTime::parse(now()->subHours(71)->toIso8601String()))->not->toBeNull()
        ->and(fn () => PhoneTime::parse(now()->subHours(73)->toIso8601String()))->toThrow(ValidationException::class)
        ->and(fn () => PhoneTime::parse(now()->addMinutes(6)->toIso8601String()))->toThrow(ValidationException::class)
        ->and(fn () => PhoneTime::parse('not a time'))->toThrow(ValidationException::class);
});
