<?php

namespace Systems365\Inventory\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MaterialRequestState: string implements HasColor, HasLabel
{
    case DRAFT = 'draft';

    case SUBMITTED = 'submitted';

    case FULFILLED = 'fulfilled';

    case REFUSED = 'refused';

    case CANCELLED = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::DRAFT     => __('inventories::enums/material-request-state.draft'),
            self::SUBMITTED => __('inventories::enums/material-request-state.submitted'),
            self::FULFILLED => __('inventories::enums/material-request-state.fulfilled'),
            self::REFUSED   => __('inventories::enums/material-request-state.refused'),
            self::CANCELLED => __('inventories::enums/material-request-state.cancelled'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::DRAFT     => 'gray',
            self::SUBMITTED => 'warning',
            self::FULFILLED => 'success',
            self::REFUSED   => 'danger',
            self::CANCELLED => 'danger',
        };
    }
}
