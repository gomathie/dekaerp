<?php

namespace Systems365\CustomerMessage\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MessageStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';

    case Scheduled = 'scheduled';

    case Sending = 'sending';

    case Sent = 'sent';

    public function getLabel(): string
    {
        return __('customer-messages::enums.status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft     => 'gray',
            self::Scheduled => 'info',
            self::Sending   => 'warning',
            self::Sent      => 'success',
        };
    }

    /** Only a message that has not started going out may be changed. */
    public function isEditable(): bool
    {
        return $this === self::Draft || $this === self::Scheduled;
    }
}
