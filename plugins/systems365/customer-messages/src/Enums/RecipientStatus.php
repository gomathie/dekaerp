<?php

namespace Systems365\CustomerMessage\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RecipientStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';

    case Sent = 'sent';

    case Failed = 'failed';

    case Skipped = 'skipped';

    public function getLabel(): string
    {
        return __('customer-messages::enums.recipient-status.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Sent    => 'success',
            self::Failed  => 'danger',
            self::Skipped => 'warning',
        };
    }
}
