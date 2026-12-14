<?php

namespace Systems365\Fleet\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Why a vehicle is booked (VB3). The reason text is always required as well,
 * so "Other" still says what for.
 */
enum BookingPurpose: string implements HasLabel
{
    case CLIENT_VISIT = 'client_visit';

    case DELIVERY = 'delivery';

    case BANK = 'bank';

    case AIRPORT = 'airport';

    case TRAINING = 'training';

    case OTHER = 'other';

    public function getLabel(): string
    {
        return __('fleet::enums/booking-purpose.'.$this->value);
    }
}
