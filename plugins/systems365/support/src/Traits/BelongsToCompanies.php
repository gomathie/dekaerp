<?php

namespace Systems365\Support\Traits;

use Systems365\Support\Models\Scopes\CompaniesScope;

trait BelongsToCompanies
{
    public static function bootBelongsToCompanies(): void
    {
        static::addGlobalScope(new CompaniesScope);
    }

    public function companyScopeRelation(): string
    {
        return 'companies';
    }
}
