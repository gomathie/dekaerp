<?php

namespace Systems365\Logistics\Exceptions;

use RuntimeException;
use Systems365\Logistics\Enums\ShipmentState;

class InvalidShipmentTransition extends RuntimeException
{
    public static function between(ShipmentState $from, ShipmentState $to): self
    {
        return new self(__('logistics::exceptions.invalid-transition', [
            'from' => $from->value,
            'to'   => $to->value,
        ]));
    }
}
