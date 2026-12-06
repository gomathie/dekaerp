<?php

namespace Systems365\Security\Models;

use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Permission as BasePermission;
use Systems365\Security\PermissionRegistrar;

class Permission extends BasePermission
{
    /**
     * Get the current cached permissions.
     */
    protected static function getPermissions(array $params = [], bool $onlyOne = false): Collection
    {
        return app(PermissionRegistrar::class)
            ->setPermissionClass(static::class)
            ->getPermissions($params, $onlyOne);
    }
}
