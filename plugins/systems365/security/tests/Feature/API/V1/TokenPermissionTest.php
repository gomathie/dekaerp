<?php

use Illuminate\Support\Facades\Auth;
use Spatie\Permission\PermissionRegistrar as SpatieRegistrar;
use Systems365\Security\Models\Permission;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Security\PermissionRegistrar;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/CompanyHelper.php';

/**
 * 2026-12-20, found in production: a token made "sanctum" the default guard,
 * so every permission was looked up under that guard. A real installation has
 * permissions and roles for "web" only, so the API refused everything with
 * 403, to a Super Admin too. The other API tests could not see it: their
 * helper creates every permission for both guards. This file must not.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();

    // As in production: nothing exists for the sanctum guard.
    Permission::query()->where('guard_name', 'sanctum')->delete();
    Role::query()->where('guard_name', 'sanctum')->delete();
});

function roleWithCurrencies(string $name): Role
{
    $permission = Permission::query()->firstOrCreate(['name' => 'view_any_support_currency', 'guard_name' => 'web']);
    $role = Role::query()->create(['name' => $name, 'guard_name' => 'web']);
    $role->permissions()->sync([$permission->id]);

    app(PermissionRegistrar::class)->forgetCachedPermissions();
    app(SpatieRegistrar::class)->forgetCachedPermissions();

    return $role;
}

it('lets a token do what the person\'s role allows', function (): void {
    $company = Company::factory()->create();
    $user = CompanyHelper::actingAsCompanyUser($company);
    $user->roles()->sync([roleWithCurrencies('Reads currencies')->id]);

    $this->withToken(SecurityHelper::appToken(User::query()->findOrFail($user->id)))
        ->getJson('/admin/api/v1/support/currencies')
        ->assertOk();

    expect(Auth::getDefaultDriver())->toBe('sanctum');
});

it('still refuses a token whose role does not allow it', function (): void {
    roleWithCurrencies('Held by nobody here');
    $user = CompanyHelper::actingAsCompanyUser(Company::factory()->create());
    $user->roles()->detach();
    $user->permissions()->detach();

    $this->withToken(SecurityHelper::appToken(User::query()->findOrFail($user->id)))
        ->getJson('/admin/api/v1/support/currencies')
        ->assertForbidden();
});

it('can be given a role by name in a request signed in with a token', function (): void {
    $role = roleWithCurrencies('Given over the API');
    $user = CompanyHelper::actingAsCompanyUser(Company::factory()->create());
    Auth::shouldUse('sanctum');

    expect($user->assignRole($role->name)->hasRole($role->name))->toBeTrue();
});
