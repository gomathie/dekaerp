<?php

namespace Systems365\Inventory\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Current quality of a lot (plan 13 WF-2). `none` is every lot that existed
 * before the gate: it behaves as today. Held and rejected lots never leave
 * internal stock except a rejected lot that is scrapped.
 */
enum LotQualityState: string implements HasColor, HasLabel
{
    case NONE = 'none';

    case HELD = 'held';

    case RELEASED = 'released';

    case REJECTED = 'rejected';

    public function getLabel(): string
    {
        return __('inventories::enums/lot-quality-state.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::NONE     => 'gray',
            self::HELD     => 'warning',
            self::RELEASED => 'success',
            self::REJECTED => 'danger',
        };
    }

    public function mayLeaveStock(): bool
    {
        return $this === self::NONE || $this === self::RELEASED;
    }
}
