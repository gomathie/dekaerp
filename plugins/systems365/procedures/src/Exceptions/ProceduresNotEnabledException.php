<?php

namespace Systems365\Procedure\Exceptions;

use RuntimeException;

class ProceduresNotEnabledException extends RuntimeException
{
    public static function forCompany(?int $companyId): self
    {
        return new self(__('procedures::procedures.exceptions.not-enabled', ['company' => $companyId ?? '-']));
    }
}
