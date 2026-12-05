<?php

namespace Systems365\CustomerMessage\Enums;

use Filament\Support\Contracts\HasLabel;

enum Audience: string implements HasLabel
{
    case One = 'one';

    case Tag = 'tag';

    case All = 'all';

    case Picked = 'picked';

    public function getLabel(): string
    {
        return __('customer-messages::enums.audience.'.$this->value);
    }

    public function isBulk(): bool
    {
        return $this !== self::One;
    }
}
