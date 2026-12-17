<?php

namespace Systems365\WaterFactory\Exceptions;

use RuntimeException;

class WaterFactoryNotEnabledException extends RuntimeException
{
    public static function forCompany(?int $companyId): self
    {
        return new self(__('water-factory::exceptions.not-enabled', ['company' => $companyId ?? '-']));
    }
}
