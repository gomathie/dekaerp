<?php

namespace Systems365\Logistics\Exceptions;

use RuntimeException;

/**
 * No rate card prices this shipment. The message says which condition
 * failed, so the dispatcher can fix the card or type the price by hand.
 */
class NoRateFound extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $replace
     */
    public static function because(string $reason, array $replace = []): self
    {
        return new self(__('logistics::rates.errors.'.$reason, $replace));
    }
}
