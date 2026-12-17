<?php

use Spatie\Permission\PermissionRegistrar;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Security\PermissionRegistrar as ForkPermissionRegistrar;
use Systems365\Security\Services\TenantRoleResolver;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/SecurityHelper.php';

class ProcedureHelper
{
    public static function install(): void
    {
        TestBootstrapHelper::ensurePluginInstalled('procedures');

        PluginAccess::flush();
    }

    /**
     * A company created after the install, so it holds the Procedures grant
     * (a plugin is granted to every company, including new ones).
     */
    public static function company(array $overrides = []): Company
    {
        $company = CompanyHelper::company($overrides);

        PluginAccess::flush();

        return $company;
    }

    /**
     * Give the user a role globally (no company): exactly the case where a
     * role alone answers true for every company id.
     */
    public static function giveRole(User $user, Role $role): void
    {
        $user->assignRole($role);
        $user->unsetRelation('roles')->unsetRelation('permissions');

        static::flush();
    }

    public static function flush(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        app(ForkPermissionRegistrar::class)->forgetCachedPermissions();
        app()->forgetInstance(TenantRoleResolver::class);
        PluginAccess::flush();
    }
}
