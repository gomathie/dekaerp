<?php

namespace Systems365\WaterFactory\Enums;

use Filament\Support\Contracts\HasLabel;

/** How a bagger is paid (plan 13 D-GF-6: some per bag, some fixed). */
enum BaggerPayBasis: string implements HasLabel
{
    case PER_BAG = 'per_bag';

    case FIXED = 'fixed';

    public function getLabel(): string
    {
        return __('water-factory::enums/bagger-pay-basis.'.$this->value);
    }
}
