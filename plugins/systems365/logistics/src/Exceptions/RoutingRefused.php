<?php

namespace Systems365\Logistics\Exceptions;

use RuntimeException;

/**
 * A stop could not be moved, or a route could not be planned (WP-18).
 *
 * Messages name the reason in the person's words and never carry the map
 * service's response: it may echo the server address or coordinates.
 */
class RoutingRefused extends RuntimeException
{
    public static function because(string $reason, array $replace = []): self
    {
        return new self(__('logistics::routing.refusals.'.$reason, $replace));
    }
}
