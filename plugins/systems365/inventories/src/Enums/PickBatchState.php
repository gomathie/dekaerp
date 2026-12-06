<?php

namespace Systems365\Inventory\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PickBatchState: string implements HasColor, HasLabel
{
    case DRAFT = 'draft';

    case IN_PROGRESS = 'in_progress';

    case DONE = 'done';

    case CANCELLED = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::DRAFT       => __('inventories::enums/pick-batch-state.draft'),
            self::IN_PROGRESS => __('inventories::enums/pick-batch-state.in_progress'),
            self::DONE        => __('inventories::enums/pick-batch-state.done'),
            self::CANCELLED   => __('inventories::enums/pick-batch-state.cancelled'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::DRAFT       => 'gray',
            self::IN_PROGRESS => 'warning',
            self::DONE        => 'success',
            self::CANCELLED   => 'danger',
        };
    }
}
