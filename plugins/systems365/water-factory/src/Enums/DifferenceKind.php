<?php

namespace Systems365\WaterFactory\Enums;

use Filament\Support\Contracts\HasLabel;

/** What a row on the factory's differences list is about (plan 13 A-GF-5). */
enum DifferenceKind: string implements HasLabel
{
    case BAGS_SHORT = 'bags_short';

    case BAGS_OVER = 'bags_over';

    case WATER_SHORT = 'water_short';

    case WATER_OVER = 'water_over';

    case MONEY_SHORT = 'money_short';

    public function getLabel(): string
    {
        return __('water-factory::enums/difference-kind.'.$this->value);
    }
}
