<?php

namespace Systems365\Procedure\Enums;

use Filament\Support\Contracts\HasLabel;

enum Difficulty: string implements HasLabel
{
    case EASY = 'easy';

    case MEDIUM = 'medium';

    case HARD = 'hard';

    public function getLabel(): ?string
    {
        return __('procedures::enums/difficulty.'.$this->value);
    }
}
