<?php

use Illuminate\Support\Facades\Mail;
use Systems365\Security\Filament\Resources\UserResource\Pages\CreateUser;
use Systems365\Security\Models\Invitation;
use Systems365\Security\Models\Permission;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Security\Services\CompanyAdministratorAccount;
use Systems365\Security\Services\CompanyAdministratorInviter;
use Systems365\Security\Services\CompanyAdminRoleProvisioner;
use Systems365\Security\Services\TenantRoleResolver;
use Systems365\Security\Settings\UserSettings;

require_once __DIR__.'/MultiCompanyAdminTest.php';

/**
 * A new company administrator gets the configured business role alongside
 * "Company Admin" (user, 2026-11-11). "Company Admin" alone only manages
 * users, so administrators signed in to an almost empty panel. A platform
 * role is never handed out this way, whatever the setting says.
 */
beforeEach(function (): void {
    app(CompanyAdminRoleProvisioner::class)->provision();

    settings(UserSettings::class)->enable_user_invitation = true;
    settings(UserSettings::class)->save();

    Mail::fake();
});

function businessRoleTestUseRole(?Role $role): void
{
    settings(UserSettings::class)->company_admin_business_role_id = $role?->getKey();
    settings(UserSettings::class)->save();
}

it('gives a new company administrator the business role in that company', function () {
    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);
    $company = multiCompanyAdminTestCompany();

    $business = Role::query()->create(['name' => 'Tenant Operations', 'guard_name' => 'web']);
    businessRoleTestUseRole($business);

    expect(app(CompanyAdministratorAccount::class)->setPassword($company, $superAdmin, 'ops.admin@business-role.test', 'Correct-horse-42'))
        ->toBe(CompanyAdministratorAccount::CREATED);

    $user = User::query()->where('email', 'ops.admin@business-role.test')->firstOrFail();
    $resolver = app(TenantRoleResolver::class);

    expect($user->isCompanyAdmin((int) $company->getKey()))->toBeTrue()
        ->and($resolver->userIdsWithRoleInCompany('Tenant Operations', (int) $company->getKey()))->toContain($user->getKey());
});

it('puts the business role on the administrator invitation', function () {
    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);
    $company = multiCompanyAdminTestCompany();

    $business = Role::query()->create(['name' => 'Tenant Operations', 'guard_name' => 'web']);
    businessRoleTestUseRole($business);

    expect(app(CompanyAdministratorInviter::class)->invite($company, $superAdmin, 'invited.admin@business-role.test'))
        ->toBe(CompanyAdministratorInviter::INVITED);

    $invitation = Invitation::query()->where('email', 'invited.admin@business-role.test')->firstOrFail();

    expect(array_map('intval', $invitation->role_ids))
        ->toBe([CompanyAdministratorInviter::companyAdminRoleId(), (int) $business->getKey()]);
});

it('never hands a client administrator a platform role as the business role', function () {
    $platform = Role::query()->create(['name' => 'Platform Operations', 'guard_name' => 'web']);
    $platform->givePermissionTo(Permission::findOrCreate('bypass_company_scope', 'web'));

    businessRoleTestUseRole($platform);
    expect(CompanyAdministratorInviter::administratorRoleIds())->toBe([CompanyAdministratorInviter::companyAdminRoleId()]);

    $superAdminRole = Role::query()->whereRaw('LOWER(name) = ?', ['admin'])->firstOrFail();
    businessRoleTestUseRole($superAdminRole);
    expect(CompanyAdministratorInviter::administratorRoleIds())->toBe([CompanyAdministratorInviter::companyAdminRoleId()]);
});

it('gives only Company Admin when no business role is configured', function () {
    businessRoleTestUseRole(null);

    expect(CompanyAdministratorInviter::administratorRoleIds())->toBe([CompanyAdministratorInviter::companyAdminRoleId()]);
});

/**
 * User, 2026-11-19: "Director" was created from the Users form with only
 * "Company Admin" and saw an almost empty panel. Picking Company Admin on
 * the form now adds the business role too.
 */
it('adds the business role on the user form when Company Admin is picked', function () {
    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $business = Role::query()->create(['name' => 'Tenant Operations', 'guard_name' => 'web']);
    businessRoleTestUseRole($business);

    [$companyAdminRoleId] = CompanyAdministratorInviter::administratorRoleIds();

    Livewire\Livewire::test(CreateUser::class)
        // set(), not fillForm(): picking a role in the browser fires the
        // field's update hook, and fill() does not.
        ->set('data.roles', [$companyAdminRoleId])
        ->assertSchemaStateSet(['roles' => [$companyAdminRoleId, $business->getKey()]]);
});
