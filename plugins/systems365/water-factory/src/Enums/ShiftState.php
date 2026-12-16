<?php

namespace Systems365\WaterFactory\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ShiftState: string implements HasColor, HasLabel
{
    case DRAFT = 'draft';

    case SUBMITTED = 'submitted';

    case REVERSED = 'reversed';

    public function getLabel(): string
    {
        return __('water-factory::enums/shift-state.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::DRAFT     => 'gray',
            self::SUBMITTED => 'success',
            self::REVERSED  => 'danger',
        };
    }
}
