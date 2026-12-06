<?php

namespace Systems365\Inventory\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StockCountState: string implements HasColor, HasLabel
{
    case DRAFT = 'draft';

    case IN_PROGRESS = 'in_progress';

    case SUBMITTED = 'submitted';

    case APPLIED = 'applied';

    case CANCELLED = 'cancelled';

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $state): array => [$state->value => $state->getLabel()])
            ->all();
    }

    public function getLabel(): string
    {
        return __('inventories::enums/stock-count-state.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::DRAFT       => 'gray',
            self::IN_PROGRESS => 'info',
            self::SUBMITTED   => 'warning',
            self::APPLIED     => 'success',
            self::CANCELLED   => 'danger',
        };
    }

    /**
     * Counts can still be entered: lines are open to the counter.
     */
    public function isCounting(): bool
    {
        return $this === self::DRAFT || $this === self::IN_PROGRESS;
    }
}
