<?php

namespace Systems365\Fleet\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Why a vehicle is off the road (WP-25).
 */
enum DowntimeReason: string implements HasLabel
{
    case REPAIR = 'repair';

    case SERVICE = 'service';

    case ACCIDENT = 'accident';

    case OTHER = 'other';

    public function getLabel(): string
    {
        return __('fleet::enums/downtime-reason.'.$this->value);
    }
}
