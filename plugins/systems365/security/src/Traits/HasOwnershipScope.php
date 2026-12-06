<?php

namespace Systems365\Security\Traits;

use Illuminate\Database\Eloquent\Builder;
use Systems365\Security\Models\Scopes\OwnershipScope;
use Systems365\Security\Support\OwnerSource;

trait HasOwnershipScope
{
    public static function bootHasOwnershipScope(): void
    {
        if (static::ownershipScopeIsGlobal()) {
            static::addGlobalScope(new OwnershipScope);
        }
    }

    protected static function ownershipScopeIsGlobal(): bool
    {
        return true;
    }

    public function scopeOwnership(Builder $query): Builder
    {
        (new OwnershipScope)->apply($query, $this);

        return $query;
    }

    public function ownershipSources(): array
    {
        return [
            OwnerSource::column('creator_id'),
            OwnerSource::column('user_id'),
        ];
    }
}
