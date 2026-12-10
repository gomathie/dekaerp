<?php

namespace Systems365\Fleet\Exceptions;

use RuntimeException;

class FleetNotEnabledException extends RuntimeException
{
    public static function forCompany(?int $companyId): self
    {
        return new self(__('fleet::exceptions.not-enabled', ['company' => $companyId ?? '-']));
    }
}
