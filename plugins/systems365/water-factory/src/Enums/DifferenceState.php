<?php

namespace Systems365\WaterFactory\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Where a difference stands (plan 13 D-GF-12: flagged, a manager decides).
 * REPLACED: the bag check it came from was corrected before anyone decided.
 */
enum DifferenceState: string implements HasLabel
{
    case OPEN = 'open';

    case WRITTEN_OFF = 'written_off';

    case CHARGED = 'charged';

    case REPLACED = 'replaced';

    public function getLabel(): string
    {
        return __('water-factory::enums/difference-state.'.$this->value);
    }
}
