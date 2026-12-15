<?php

namespace Systems365\Logistics\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * What a rate card's bands measure (WP-19, D19).
 */
enum RateBasis: string implements HasLabel
{
    case WEIGHT = 'weight';

    case VOLUME = 'volume';

    case FLAT = 'flat';

    public static function options(): array
    {
        return [
            self::WEIGHT->value => __('logistics::enums/rate-basis.weight'),
            self::VOLUME->value => __('logistics::enums/rate-basis.volume'),
            self::FLAT->value   => __('logistics::enums/rate-basis.flat'),
        ];
    }

    public function getLabel(): string
    {
        return __('logistics::enums/rate-basis.'.$this->value);
    }

    public function unit(): string
    {
        return match ($this) {
            self::WEIGHT => 'kg',
            self::VOLUME => 'm³',
            self::FLAT   => '',
        };
    }
}
