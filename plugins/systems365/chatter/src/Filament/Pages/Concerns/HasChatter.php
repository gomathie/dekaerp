<?php

namespace Systems365\Chatter\Filament\Pages\Concerns;

use Systems365\Chatter\Filament\Widgets\ChatterWidget;

trait HasChatter
{
    protected function getFooterWidgets(): array
    {
        return [
            ChatterWidget::class,
        ];
    }
}
