<?php

namespace Systems365\WaterFactory\Enums;

use Filament\Support\Contracts\HasLabel;

enum CloseoutState: string implements HasLabel
{
    case OPEN = 'open';

    case CLOSED = 'closed';

    public function getLabel(): ?string
    {
        return __('water-factory::enums/closeout-state.'.$this->value);
    }
}
