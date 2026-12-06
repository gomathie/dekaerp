<?php

namespace Systems365\CustomerMessage\Enums;

use Filament\Support\Contracts\HasLabel;

enum Channel: string implements HasLabel
{
    case Sms = 'sms';

    case Email = 'email';

    public function getLabel(): string
    {
        return __('customer-messages::enums.channel.'.$this->value);
    }
}
