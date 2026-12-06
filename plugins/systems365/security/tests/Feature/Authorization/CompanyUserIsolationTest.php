<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\PermissionRegistrar;
use Systems365\Security\Enums\PermissionType;
use Systems365\Security\Filament\Resources\UserResource;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Security\Policies\UserPolicy;
use Systems365\Security\Services\CompanyAdminRoleProvisioner;
use Systems365\Security\Services\MultiCompanyAdminRoleProvisioner;
use Systems365\Security\Services\MultiCompanyAdminService;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;

require_once __DIR__.'/MultiCompanyAdminTest.php';

/**
 * The Users list and UserPolicy must not cross the company boundary.
 *
 * Until 2026-09-24 they did. `scopeManageableUsers()` company-scoped its query
 * for Multi-Company Admins only; every other actor got `ownership()` alone, and
 * `ownership()` places no restriction at all on a user whose resource permission
 * is `global`. A customer's administrator therefore listed, opened and edited
 * every user in the installation, including other tenants'.
 *
 * These tests use a plain role - not Multi-Company Admin, not super admin -
 * because that is the actor that was exposed. See
 * docs/completed/company-admin-role-plan.md.
 */
beforeEach(function (): void {
    Auth::forgetGuards();
    session()->forget(CompanyContext::SESSION_KEY);
    app()->forgetInstance(CompanyContext::class);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    app(MultiCompanyAdminRoleProvisioner::class)->provision();
    URL::resolveMissingNamedRoutesUsing(fn (): string => '#');
});

/**
 * @return array<int, int>
 */
function visibleUserIds(): array
{
    return UserResource::getEloquentQuery()->pluck('id')->map(fn ($id): int => (int) $id)->all();
}

it('does not show another company’s users to a global company admin', function () {
    $mine = multiCompanyAdminTestCompany('Mine');
    $theirs = multiCompanyAdminTestCompany('Theirs');

    // The exact shape from the report: a custom role, one company, and a
    // resource permission of "global" - which is what removes every ownership
    // restriction.
    $actor = multiCompanyAdminTestUser($mine, null, [
        'resource_permission' => PermissionType::GLOBAL,
    ]);

    $colleague = multiCompanyAdminTestUser($mine);
    $stranger = multiCompanyAdminTestUser($theirs);

    multiCompanyAdminTestGrantPermissions($actor, ['view_any_security_user', 'view_security_user']);
    multiCompanyAdminTestAuthenticate($actor, [$mine->getKey()]);

    $visible = visibleUserIds();

    expect($visible)->toContain($colleague->getKey())
        ->and($visible)->toContain($actor->getKey())
        ->and($visible)->not->toContain($stranger->getKey());
});

it('refuses to open another company’s user by policy, not only in the list', function () {
    $mine = multiCompanyAdminTestCompany('Mine');
    $theirs = multiCompanyAdminTestCompany('Theirs');

    $actor = multiCompanyAdminTestUser($mine, null, [
        'resource_permission' => PermissionType::GLOBAL,
    ]);

    $stranger = multiCompanyAdminTestUser($theirs);

    multiCompanyAdminTestGrantPermissions($actor, [
        'view_any_security_user',
        'view_security_user',
        'update_security_user',
        'delete_security_user',
    ]);
    multiCompanyAdminTestAuthenticate($actor, [$mine->getKey()]);

    $policy = app(UserPolicy::class);

    // A record hidden from the list must not be reachable by its URL either.
    expect($policy->view($actor, $stranger))->toBeFalse()
        ->and($policy->update($actor, $stranger))->toBeFalse()
        ->and($policy->delete($actor, $stranger))->toBeFalse();
});

it('still lets a company admin manage their own company’s users', function () {
    $mine = multiCompanyAdminTestCompany('Mine');

    $actor = multiCompanyAdminTestUser($mine, null, [
        'resource_permission' => PermissionType::GLOBAL,
    ]);

    $colleague = multiCompanyAdminTestUser($mine);

    multiCompanyAdminTestGrantPermissions($actor, [
        'view_any_security_user',
        'view_security_user',
        'update_security_user',
    ]);
    multiCompanyAdminTestAuthenticate($actor, [$mine->getKey()]);

    $policy = app(UserPolicy::class);

    // The point of the fix is not to lock them out of their own company.
    expect($policy->view($actor, $colleague))->toBeTrue()
        ->and($policy->update($actor, $colleague))->toBeTrue();
});

it('sees users of every company it holds, and none beyond', function () {
    $first = multiCompanyAdminTestCompany('First');
    $second = multiCompanyAdminTestCompany('Second');
    $outside = multiCompanyAdminTestCompany('Outside');

    $actor = multiCompanyAdminTestUser([$first, $second], null, [
        'resource_permission' => PermissionType::GLOBAL,
    ]);

    $inFirst = multiCompanyAdminTestUser($first);
    $inSecond = multiCompanyAdminTestUser($second);
    $inOutside = multiCompanyAdminTestUser($outside);

    multiCompanyAdminTestGrantPermissions($actor, ['view_any_security_user']);
    multiCompanyAdminTestAuthenticate($actor, [$first->getKey(), $second->getKey()]);

    $visible = visibleUserIds();

    expect($visible)->toContain($inFirst->getKey())
        ->and($visible)->toContain($inSecond->getKey())
        ->and($visible)->not->toContain($inOutside->getKey());
});

it('hides a user who also belongs to a company the actor does not hold', function () {
    $mine = multiCompanyAdminTestCompany('Mine');
    $theirs = multiCompanyAdminTestCompany('Theirs');

    $actor = multiCompanyAdminTestUser($mine, null, [
        'resource_permission' => PermissionType::GLOBAL,
    ]);

    // Shared with another tenant: listing them would put that tenant's name on
    // the row, which is the leak in miniature.
    $shared = multiCompanyAdminTestUser([$mine, $theirs]);

    multiCompanyAdminTestGrantPermissions($actor, ['view_any_security_user', 'view_security_user']);
    multiCompanyAdminTestAuthenticate($actor, [$mine->getKey()]);

    expect(visibleUserIds())->not->toContain($shared->getKey())
        ->and(app(UserPolicy::class)->view($actor, $shared))->toBeFalse();
});

it('applies the company boundary whatever the resource permission', function () {
    $mine = multiCompanyAdminTestCompany('Mine');
    $theirs = multiCompanyAdminTestCompany('Theirs');

    $actor = multiCompanyAdminTestUser($mine, null, [
        'resource_permission' => PermissionType::INDIVIDUAL,
    ]);

    $stranger = multiCompanyAdminTestUser($theirs);

    multiCompanyAdminTestGrantPermissions($actor, ['view_any_security_user']);
    multiCompanyAdminTestAuthenticate($actor, [$mine->getKey()]);

    // The company filter stands on its own: it does not depend on the resource
    // permission to hold the boundary.
    //
    // What this test deliberately does NOT assert is that `individual` also
    // hides a same-company colleague. It does in the browser, but it cannot be
    // shown here: OwnershipScope::apply() returns early on
    // app()->runningInConsole(), and `artisan test` is the console. Unlike
    // AllowedCompanyScope, which exempts tests with `&& ! runningUnitTests()`,
    // OwnershipScope has no such exemption, so ownership() is inert under Pest
    // and every ownership rule in this application is untested. Recorded in
    // docs/completed/company-admin-role-plan.md; not changed here, because switching it on
    // would alter the visible data of every existing test at once.
    expect(visibleUserIds())->not->toContain($stranger->getKey());
});

it('still shows a user their own row when they hold no company', function () {
    $mine = multiCompanyAdminTestCompany('Mine');

    $actor = multiCompanyAdminTestUser($mine, null, [
        'resource_permission' => PermissionType::GLOBAL,
    ]);

    // Companies removed after the fact - a broken state, but they should not
    // vanish from their own Users page over it.
    $actor->allowedCompanies()->sync([]);

    multiCompanyAdminTestGrantPermissions($actor, ['view_any_security_user']);
    multiCompanyAdminTestAuthenticate($actor, [$mine->getKey()]);

    expect(visibleUserIds())->toBe([$actor->getKey()]);
});

it('leaves the super admin seeing everyone', function () {
    $mine = multiCompanyAdminTestCompany('Mine');
    $theirs = multiCompanyAdminTestCompany('Theirs');

    $stranger = multiCompanyAdminTestUser($theirs);
    $colleague = multiCompanyAdminTestUser($mine);

    $superAdmin = multiCompanyAdminTestSuperAdmin();

    multiCompanyAdminTestAuthenticate($superAdmin, [$mine->getKey(), $theirs->getKey()]);

    $visible = visibleUserIds();

    expect($visible)->toContain($stranger->getKey())
        ->and($visible)->toContain($colleague->getKey());
});

it('leaves a multi-company admin scoped to its assigned companies', function () {
    $first = multiCompanyAdminTestCompany('First');
    $outside = multiCompanyAdminTestCompany('Outside');

    $administrator = multiCompanyAdminTestAdministrator($first);

    $inFirst = multiCompanyAdminTestUser($first);
    $inOutside = multiCompanyAdminTestUser($outside);

    multiCompanyAdminTestAuthenticate($administrator, [$first->getKey()]);

    $visible = visibleUserIds();

    // Unchanged by this fix: the branch that was already correct.
    expect($visible)->toContain($inFirst->getKey())
        ->and($visible)->not->toContain($inOutside->getKey())
        ->and($visible)->not->toContain($administrator->getKey());
});

/**
 * The provisioned Company Admin role (4b).
 *
 * The role itself is ordinary - its whole containment comes from the company
 * scoping above plus the two rules that apply to every non-super actor. These
 * tests are about the boundaries, not the happy path.
 */
it('provisions a Company Admin role that cannot touch roles or permissions', function () {
    $role = app(CompanyAdminRoleProvisioner::class)->provision();

    $granted = $role->permissions->pluck('name');

    expect($granted)->toContain('view_any_security_user')
        ->and($granted)->toContain('create_security_user')
        // Handing out roles is how an administrator escalates, and this role
        // goes to people outside DEKA ERP.
        ->and($granted)->not->toContain('view_any_role')
        ->and($granted)->not->toContain('update_role')
        ->and($granted)->not->toContain('create_role')
        // Bulk and permanent deletion of user records stay with staff.
        ->and($granted)->not->toContain('delete_any_security_user')
        ->and($granted)->not->toContain('force_delete_security_user')
        ->and($granted)->not->toContain('bypass_company_scope');
});

it('provisions the Company Admin role idempotently', function () {
    $first = app(CompanyAdminRoleProvisioner::class)->provision();
    $second = app(CompanyAdminRoleProvisioner::class)->provision();

    expect($second->getKey())->toBe($first->getKey())
        ->and(Role::query()->whereRaw('LOWER(name) = ?', [mb_strtolower(Role::COMPANY_ADMIN)])->count())->toBe(1);
});

it('keeps a Company Admin inside their own company', function () {
    $role = app(CompanyAdminRoleProvisioner::class)->provision();

    $mine = multiCompanyAdminTestCompany('Mine');
    $theirs = multiCompanyAdminTestCompany('Theirs');

    // Global, as CreateUser sets for this role: ownership on User matches
    // creator_id and id, so anything narrower would hide the colleagues who
    // were already there.
    $actor = multiCompanyAdminTestUser($mine, $role, [
        'resource_permission' => PermissionType::GLOBAL,
    ]);

    $colleague = multiCompanyAdminTestUser($mine);
    $stranger = multiCompanyAdminTestUser($theirs);

    multiCompanyAdminTestAuthenticate($actor, [$mine->getKey()]);

    $visible = visibleUserIds();

    expect($visible)->toContain($colleague->getKey())
        ->and($visible)->not->toContain($stranger->getKey())
        ->and(app(UserPolicy::class)->view($actor, $colleague))->toBeTrue()
        ->and(app(UserPolicy::class)->view($actor, $stranger))->toBeFalse();
});

it('does not let a Company Admin reach another company’s companies', function () {
    $role = app(CompanyAdminRoleProvisioner::class)->provision();

    $mine = multiCompanyAdminTestCompany('Mine');
    $theirs = multiCompanyAdminTestCompany('Theirs');

    $actor = multiCompanyAdminTestUser($mine, $role, [
        'resource_permission' => PermissionType::GLOBAL,
    ]);

    multiCompanyAdminTestAuthenticate($actor, [$mine->getKey()]);

    $assignable = app(MultiCompanyAdminService::class)
        ->scopeAssignableCompanies(Company::query(), $actor)
        ->pluck('id')
        ->all();

    // They cannot hand a user a company they do not hold themselves, so they
    // cannot grow their own reach by creating someone.
    expect($assignable)->toBe([$mine->getKey()])
        ->and($assignable)->not->toContain($theirs->getKey());
});

it('does not let a Company Admin assign a role beyond their own permissions', function () {
    $role = app(CompanyAdminRoleProvisioner::class)->provision();

    $mine = multiCompanyAdminTestCompany('Mine');

    $actor = multiCompanyAdminTestUser($mine, $role, [
        'resource_permission' => PermissionType::GLOBAL,
    ]);

    // A role holding something the Company Admin does not.
    $powerful = multiCompanyAdminTestRole(['update_role', 'view_any_role'], 'Powerful Role');

    multiCompanyAdminTestAuthenticate($actor, [$mine->getKey()]);

    $assignable = app(MultiCompanyAdminService::class)
        ->scopeAssignableRoles(Role::query(), $actor)
        ->pluck('id')
        ->all();

    expect($assignable)->not->toContain($powerful->getKey());
});
