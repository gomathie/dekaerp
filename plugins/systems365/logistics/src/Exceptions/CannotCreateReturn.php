<?php

namespace Systems365\Logistics\Exceptions;

use RuntimeException;
use Systems365\Logistics\Models\Shipment;

/**
 * WP-24: why a return shipment cannot be made from this shipment.
 */
class CannotCreateReturn extends RuntimeException
{
    public static function wrongState(Shipment $shipment): self
    {
        return new self(__('logistics::exceptions.return-not-allowed', [
            'shipment' => $shipment->name,
            'state'    => $shipment->state->getLabel(),
        ]));
    }

    public static function alreadyReturned(Shipment $shipment, string $return): self
    {
        return new self(__('logistics::exceptions.return-exists', [
            'shipment' => $shipment->name,
            'return'   => $return,
        ]));
    }

    public static function isReturn(Shipment $shipment): self
    {
        return new self(__('logistics::exceptions.return-of-return', [
            'shipment' => $shipment->name,
        ]));
    }
}
