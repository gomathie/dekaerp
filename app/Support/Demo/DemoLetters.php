<?php

namespace App\Support\Demo;

use Systems365\Support\Enums\LetterType;
use Systems365\Support\Models\Letter;
use Systems365\Support\Models\Letterhead;
use Systems365\Support\Policies\LetterPolicy;
use Systems365\Support\Services\LetterheadWriter;
use Systems365\Support\Services\LetterWriter;

/**
 * An offer letter and a supplier agreement, written by LetterWriter (it
 * asks LetterPolicy in the company and numbers the letters), on the
 * company letterhead. The letterhead is saved through LetterheadWriter
 * only when the company has none of its own yet, so a letterhead someone
 * edited is never overwritten.
 */
class DemoLetters
{
    public const OFFER = 'Offer of employment - Production Supervisor';

    public const AGREEMENT = 'Supply agreement - packaging film';

    public function run(DemoPopulator $demo): string
    {
        $companyId = $demo->company()->id;
        $user = $demo->user();
        $policy = app(LetterPolicy::class);

        if (isset($demo->profile()->extras()['letters'])) {
            return $this->profileLetters($demo, $demo->profile()->extras()['letters']);
        }

        if (! $policy->createIn($user, $companyId, LetterType::LETTER) || ! $policy->createIn($user, $companyId, LetterType::AGREEMENT)) {
            return 'skipped: the demo user may not write letters and agreements in this company.';
        }

        if (Letter::withoutGlobalScopes()->where('company_id', $companyId)->whereIn('subject', [self::OFFER, self::AGREEMENT])->exists()) {
            return 'skipped: demo letters already there.';
        }

        if (! Letterhead::query()->where('company_id', $companyId)->exists()) {
            app(LetterheadWriter::class)->save($companyId, [
                'tagline'       => 'Pure water, delivered across Ghana',
                'accent_color'  => '#0e7490',
                'logo_position' => 'left',
                'footer'        => 'NORTHSTAR GROUP LTD - Registered in Ghana',
            ], $user);
        }

        $supplier = $demo->profile()->suppliers()[0][0] ?? 'Packaging supplier';
        $writer = app(LetterWriter::class);

        $writer->create([
            'type'              => LetterType::LETTER->value,
            'subject'           => self::OFFER,
            'recipient_name'    => 'Ms. Abena Owusu',
            'recipient_address' => "P.O. Box 1452\nTema, Ghana",
            'letter_date'       => now()->subDays(6)->toDateString(),
            'body'              => "Dear Abena,\n\nWe are pleased to offer you the position of Production Supervisor at our Tema factory, starting on 2 February.\n\nYour monthly salary will be GHS 6,500, with 21 days of annual leave and medical cover for you and your family. You will report to the Factory Manager.\n\nPlease sign and return a copy of this letter within ten days to accept the offer.\n\nYours sincerely,",
        ], false, $companyId, $user);

        $writer->create([
            'type'              => LetterType::AGREEMENT->value,
            'subject'           => self::AGREEMENT,
            'recipient_name'    => $supplier,
            'recipient_address' => 'Accra, Ghana',
            'letter_date'       => now()->subDays(20)->toDateString(),
            'body'              => "This agreement is made between NORTHSTAR GROUP LTD (the Buyer) and {$supplier} (the Supplier).\n\n1. Goods. The Supplier will deliver printed sachet film rolls to the Buyer's Tema factory each month, as ordered.\n2. Price. GHS 420 per roll, fixed for twelve months from the date of this agreement.\n3. Delivery. Within five working days of each purchase order.\n4. Quality. Rolls that fail the Buyer's seal test are replaced at no cost.\n5. Payment. Thirty days from the invoice date.\n6. Term. Twelve months, renewable by written agreement of both parties.\n\nSigned for the Buyer and for the Supplier.",
        ], false, $companyId, $user);

        return 'offer letter and supplier agreement written on the company letterhead.';
    }

    /** @param array{letterhead: array<string, string>, items: list<array<string, mixed>>} $content */
    protected function profileLetters(DemoPopulator $demo, array $content): string
    {
        $companyId = (int) $demo->company()->id;
        $user = $demo->user();
        $policy = app(LetterPolicy::class);

        foreach ($content['items'] as $item) {
            $type = LetterType::from($item['type']);

            if (! $policy->createIn($user, $companyId, $type)) {
                return 'skipped: the demo user may not write the configured letters.';
            }
        }

        if (! Letterhead::query()->where('company_id', $companyId)->exists()) {
            app(LetterheadWriter::class)->save($companyId, $content['letterhead'], $user);
        }

        $created = 0;

        foreach ($content['items'] as $item) {
            if (Letter::withoutGlobalScopes()->where('company_id', $companyId)->where('subject', $item['subject'])->exists()) {
                continue;
            }

            $customerName = $demo->profile()->customers()[$item['customer']][0] ?? null;
            $customer = $customerName ? $demo->contact($customerName) : null;

            if (! $customer) {
                throw new \RuntimeException('A letter recipient is missing: run the contacts section first.');
            }

            app(LetterWriter::class)->create([
                'type'              => $item['type'],
                'subject'           => $item['subject'],
                'recipient_name'    => $customer->name,
                'recipient_address' => $item['address'],
                'letter_date'       => now()->subDays($item['days_ago'])->toDateString(),
                'body'              => $item['body'],
            ], false, $companyId, $user);
            $created++;
        }

        return $created === 0 ? 'skipped: demo letters already there.' : "{$created} letter(s) written on the company letterhead.";
    }
}
