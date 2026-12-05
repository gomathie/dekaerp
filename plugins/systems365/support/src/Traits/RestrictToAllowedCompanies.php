<?php

namespace Systems365\Support\Traits;

use Systems365\Support\Models\Scopes\AllowedCompanyScope;

trait RestrictToAllowedCompanies
{
    public static function bootRestrictToAllowedCompanies(): void
    {
        static::addGlobalScope(new AllowedCompanyScope);
    }
}
