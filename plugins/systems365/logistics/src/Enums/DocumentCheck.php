<?php

namespace Systems365\Logistics\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * What dispatch does with an expired vehicle or driver document (WP-14,
 * D17): warn by default, refuse when the company chooses to. No "off": an
 * expired insurance is always at least said.
 */
enum DocumentCheck: string implements HasLabel
{
    case WARN = 'warn';

    case BLOCK = 'block';

    public function getLabel(): string
    {
        return __('logistics::vehicle-costs.document-check.'.$this->value);
    }
}
