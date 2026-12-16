<?php

namespace Systems365\Logistics\Exceptions;

use RuntimeException;

/**
 * A shipment or trip could not be made from an Inventory delivery (WP-17).
 */
class DeliveryLinkRefused extends RuntimeException
{
    public static function because(string $reason, array $replace = []): self
    {
        return new self(__('logistics::inventory-link.refusals.'.$reason, $replace));
    }
}
