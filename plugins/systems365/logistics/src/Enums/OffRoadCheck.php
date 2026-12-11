<?php

namespace Systems365\Logistics\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * What dispatch does with a vehicle that is off the road (WP-25, K3): warn by
 * default, refuse when the company chooses to.
 */
enum OffRoadCheck: string implements HasLabel
{
    case WARN = 'warn';

    case BLOCK = 'block';

    public function getLabel(): string
    {
        return __('logistics::enums/off-road-check.'.$this->value);
    }
}
