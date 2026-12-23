<?php

namespace Systems365\Support\Enums;

enum LetterType: string
{
    case LETTER = 'letter';

    case CONFIRMATION = 'confirmation';

    case AGREEMENT = 'agreement';

    case WAYBILL = 'waybill';

    public function label(): string
    {
        return __('support::enums/letter-type.'.$this->value);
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
