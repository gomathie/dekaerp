<?php

namespace Systems365\Support\Enums;

enum LetterType: string
{
    case LETTER = 'letter';

    case CONFIRMATION = 'confirmation';

    case AGREEMENT = 'agreement';

    case WAYBILL = 'waybill';

    // Legal notices, NDAs and similar (HiTrace, user 2026-12-24: "a tab for
    // agreements and legal"). Listed with agreements, never with letters.
    case LEGAL = 'legal';

    public function label(): string
    {
        return __('support::enums/letter-type.'.$this->value);
    }

    /**
     * The types the "Agreements and legal" tab lists; every other type is a
     * letter. One list, so the tab and the upload default agree.
     *
     * @return list<string>
     */
    public static function agreementValues(): array
    {
        return [self::AGREEMENT->value, self::LEGAL->value];
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])
            ->all();
    }
}
