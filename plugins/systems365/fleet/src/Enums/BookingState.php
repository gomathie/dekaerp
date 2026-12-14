<?php

namespace Systems365\Fleet\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Where a vehicle booking stands (Fleet plan §4, B2). Only
 * VehicleBookingService moves a booking from one state to another.
 */
enum BookingState: string implements HasColor, HasLabel
{
    case REQUESTED = 'requested';

    case APPROVED = 'approved';

    case IN_USE = 'in_use';

    case RETURNED = 'returned';

    case REFUSED = 'refused';

    case CANCELLED = 'cancelled';

    case NO_SHOW = 'no_show';

    /**
     * States in which the booking holds the vehicle: an approved or running
     * booking makes the vehicle busy for its period. A request does not.
     *
     * @return list<string>
     */
    public static function holdingVehicle(): array
    {
        return [self::APPROVED->value, self::IN_USE->value];
    }

    public function isFinished(): bool
    {
        return in_array($this, [self::RETURNED, self::REFUSED, self::CANCELLED, self::NO_SHOW], true);
    }

    public function getLabel(): string
    {
        return __('fleet::enums/booking-state.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::REQUESTED              => 'warning',
            self::APPROVED               => 'info',
            self::IN_USE                 => 'primary',
            self::RETURNED               => 'success',
            self::REFUSED, self::NO_SHOW => 'danger',
            self::CANCELLED              => 'gray',
        };
    }
}
