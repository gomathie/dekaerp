<?php

namespace Systems365\Security\Services;

use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Systems365\Security\Models\Permission;
use Systems365\Security\Models\Role;
use Systems365\Security\PermissionRegistrar as ForkPermissionRegistrar;

class MultiCompanyAdminRoleProvisioner
{
    public const BASE_PERMISSIONS = [
        'view_any_security_user',
        'view_security_user',
        'create_security_user',
        'update_security_user',
        'delete_security_user',
        'delete_any_security_user',
        'view_any_security_company',
        'view_security_company',
    ];

    public function provision(): Role
    {
        return DB::transaction(function (): Role {
            $role = Role::query()
                ->where('guard_name', 'web')
                ->whereRaw('LOWER(name) = ?', [mb_strtolower(Role::MULTI_COMPANY_ADMIN)])
                ->first();

            $role ??= Role::query()->create([
                'name'       => Role::MULTI_COMPANY_ADMIN,
                'guard_name' => 'web',
                'is_default' => false,
            ]);

            $permissions = collect(self::BASE_PERMISSIONS)
                ->map(fn (string $name): Permission => Permission::query()->firstOrCreate([
                    'name'       => $name,
                    'guard_name' => 'web',
                ]));

            // This protected role must keep its narrow baseline even after permission regeneration.
            $role->permissions()->sync($permissions->map->getKey()->all());

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            // Permission::getPermissions() reads from the fork's registrar, which
            // holds its own in-memory collection; without this the permissions
            // just created above stay invisible to findByName() for the rest of
            // the request, and checks against them return false.
            app(ForkPermissionRegistrar::class)->forgetCachedPermissions();

            return $role->refresh();
        });
    }
}
