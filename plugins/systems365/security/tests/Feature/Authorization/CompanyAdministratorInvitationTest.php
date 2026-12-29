<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Systems365\Project\Filament\Pages\Dashboard;
use Systems365\Security\Livewire\AcceptInvitation;
use Systems365\Security\Mail\UserInvitationMail;
use Systems365\Security\Models\Invitation;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Security\Services\CompanyAdministratorInviter;
use Systems365\Security\Services\CompanyAdminRoleProvisioner;
use Systems365\Security\Services\UserInvitationService;
use Systems365\Security\Settings\UserSettings;

require_once __DIR__.'/MultiCompanyAdminTest.php';

/**
 * A new company should arrive with its own administrator invited, so a tenant
 * can sign in and manage their own people instead of DEKA staff creating every
 * user by hand (user, 2026-10-21).
 *
 * Asserted against CompanyAdministratorInviter, which is where the decision
 * lives. Driving it through the create page instead would mean filling the
 * whole inherited company form, and would still prove nothing extra: the page
 * only turns the reason returned here into a notification.
 */
beforeEach(function (): void {
    app(CompanyAdminRoleProvisioner::class)->provision();

    settings(UserSettings::class)->enable_user_invitation = true;
    settings(UserSettings::class)->save();

    Mail::fake();
});

it('invites the company email as Company Admin of that company', function () {
    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $company = multiCompanyAdminTestCompany();
    $company->forceFill(['email' => 'admin@tenant-one.test'])->save();

    $reason = app(CompanyAdministratorInviter::class)->invite($company, $superAdmin);

    $invitation = Invitation::query()->where('email', 'admin@tenant-one.test')->firstOrFail();

    // The invitation must carry the new company and the Company Admin role, or
    // accepting it produces someone who cannot administer anybody.
    expect($reason)->toBe(CompanyAdministratorInviter::INVITED)
        ->and((int) $invitation->default_company_id)->toBe((int) $company->getKey())
        ->and(array_map('intval', $invitation->company_ids))->toBe([(int) $company->getKey()])
        ->and(array_map('intval', $invitation->role_ids))->toBe([CompanyAdministratorInviter::companyAdminRoleId()]);

    Mail::assertSent(UserInvitationMail::class);
});

it('never puts a password in the invitation email', function () {
    // The whole reason this is an invitation and not a created user.
    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $company = multiCompanyAdminTestCompany();
    $company->forceFill(['email' => 'admin@tenant-nopass.test'])->save();

    app(CompanyAdministratorInviter::class)->invite($company, $superAdmin);

    $invitation = Invitation::query()->where('email', 'admin@tenant-nopass.test')->firstOrFail();

    // No user exists yet, so there is no password anywhere to leak.
    expect(User::query()->where('email', 'admin@tenant-nopass.test')->exists())->toBeFalse()
        ->and($invitation->getAttributes())->not->toHaveKey('password');
});

it('reports a missing company email instead of inviting nobody silently', function () {
    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $company = multiCompanyAdminTestCompany();
    // Explicit, not trusted from the factory: a factory that filled email would
    // make this test assert the opposite of its name and still pass.
    $company->forceFill(['email' => null])->save();

    $reason = app(CompanyAdministratorInviter::class)->invite($company, $superAdmin);

    expect($reason)->toBe(CompanyAdministratorInviter::MISSING_EMAIL)
        ->and(Invitation::query()->where('default_company_id', $company->getKey())->exists())->toBeFalse();

    Mail::assertNotSent(UserInvitationMail::class);
});

it('reports a failure rather than throwing when the email already belongs to a user', function () {
    // The company is already saved when this runs, so a duplicate address must
    // not surface as a crash on the create page.
    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $company = multiCompanyAdminTestCompany();
    $company->forceFill(['email' => $superAdmin->email])->save();

    $reason = app(CompanyAdministratorInviter::class)->invite($company, $superAdmin);

    expect($reason)->toBe(CompanyAdministratorInviter::INVITE_FAILED)
        ->and(Invitation::query()->where('default_company_id', $company->getKey())->exists())->toBeFalse();
});

it('keeps a pending invitation recoverable after mail dispatch', function () {
    // The reason this matters: before acceptUrl() existed on the model, the
    // link lived only inside the email. A failed send left the invitation in
    // the database but unreachable, so the tenant could never be onboarded.
    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $company = multiCompanyAdminTestCompany();
    $company->forceFill(['email' => 'admin@tenant-nomail.test'])->save();

    $reason = app(CompanyAdministratorInviter::class)->invite($company, $superAdmin);

    $invitation = Invitation::query()->where('email', 'admin@tenant-nomail.test')->firstOrFail();

    expect($reason)->toBe(CompanyAdministratorInviter::INVITED)
        // The row survives, so the link can still be handed over.
        ->and($invitation->acceptUrl())->toContain('signature=')
        ->and($invitation->acceptUrl())->toContain('expires=');

    Mail::assertSent(UserInvitationMail::class);
});

it('does nothing when invitations are switched off', function () {
    settings(UserSettings::class)->enable_user_invitation = false;
    settings(UserSettings::class)->save();

    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $company = multiCompanyAdminTestCompany();
    $company->forceFill(['email' => 'admin@tenant-off.test'])->save();

    $reason = app(CompanyAdministratorInviter::class)->invite($company, $superAdmin);

    expect($reason)->toBe(CompanyAdministratorInviter::DISABLED)
        ->and(Invitation::query()->where('email', 'admin@tenant-off.test')->exists())->toBeFalse();

    Mail::assertNotSent(UserInvitationMail::class);
});

it('grants the administrator their own company only, and no way to escalate', function () {
    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $company = multiCompanyAdminTestCompany();
    $other = multiCompanyAdminTestCompany();

    $invitation = app(UserInvitationService::class)->create(
        $superAdmin,
        'owner@tenant-two.test',
        (int) $company->getKey(),
        [CompanyAdministratorInviter::companyAdminRoleId()],
    );

    $user = app(UserInvitationService::class)->accept($invitation, 'Tenant Owner', 'correct-horse-battery');

    $allowed = $user->allowedCompanies()->pluck('companies.id')->map(fn ($id): int => (int) $id)->all();

    $granted = Role::query()
        ->whereRaw('LOWER(name) = ?', [mb_strtolower(Role::COMPANY_ADMIN)])
        ->firstOrFail()
        ->permissions()
        ->pluck('name')
        ->all();

    expect($allowed)->toBe([(int) $company->getKey()])
        ->and($allowed)->not->toContain((int) $other->getKey())
        // A tenant role is held *in a company* since SAAS-01, so the assertion
        // follows the permission rather than the storage: `hasRole()` reads
        // model_has_roles, which is now the platform-role store only.
        ->and($user->isCompanyAdmin((int) $company->getKey()))->toBeTrue()
        ->and($user->hasPermissionInCompany('create_security_user', (int) $company->getKey()))->toBeTrue()
        ->and($granted)->toContain('create_security_user')
        // Asserted against the provisioned set, so widening the role fails here:
        // no bulk or permanent deletion of people, and no handing out roles.
        ->and($granted)->not->toContain('delete_any_security_user')
        ->and($granted)->not->toContain('force_delete_security_user')
        ->and($granted)->not->toContain('create_security_role')
        ->and($granted)->not->toContain('update_security_role');
});

/**
 * The administrator is usually a person, not the company's shared mailbox
 * (user, 2026-10-23). The company form now collects an address of its own
 * through CompanyAdminContributions, and the company's address stays the
 * default so every existing caller behaves as before.
 */
it('invites an administrator address of its own in preference to the company email', function () {
    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $company = multiCompanyAdminTestCompany();
    $company->forceFill(['email' => 'accounts@tenant-two.test'])->save();

    $reason = app(CompanyAdministratorInviter::class)
        ->invite($company, $superAdmin, 'ama.mensah@tenant-two.test');

    expect($reason)->toBe(CompanyAdministratorInviter::INVITED);

    $invitation = Invitation::query()->where('email', 'ama.mensah@tenant-two.test')->firstOrFail();

    expect((int) $invitation->default_company_id)->toBe((int) $company->getKey())
        ->and(array_map('intval', $invitation->role_ids))->toBe([CompanyAdministratorInviter::companyAdminRoleId()]);

    // The company's own mailbox must not also be invited.
    expect(Invitation::query()->where('email', 'accounts@tenant-two.test')->exists())->toBeFalse();
});

it('falls back to the company email when no administrator address is given', function () {
    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $company = multiCompanyAdminTestCompany();
    $company->forceFill(['email' => 'fallback@tenant-three.test'])->save();

    // Blank, not absent: the create page passes null for an empty field, and a
    // blank string must not be treated as a deliberate address.
    $reason = app(CompanyAdministratorInviter::class)->invite($company, $superAdmin, null);

    expect($reason)->toBe(CompanyAdministratorInviter::INVITED)
        ->and(Invitation::query()->where('email', 'fallback@tenant-three.test')->exists())->toBeTrue();
});

it('reports a missing address when neither the administrator nor the company has one', function () {
    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $company = multiCompanyAdminTestCompany();
    $company->forceFill(['email' => null])->save();

    expect(app(CompanyAdministratorInviter::class)->invite($company, $superAdmin, '   '))
        ->toBe(CompanyAdministratorInviter::MISSING_EMAIL);
});

it('keeps a new user signed in and sends them to the dashboard after they choose a password', function () {
    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $company = multiCompanyAdminTestCompany();
    $invitation = app(UserInvitationService::class)->create(
        $superAdmin,
        'owner@tenant-stay.test',
        (int) $company->getKey(),
        [CompanyAdministratorInviter::companyAdminRoleId()],
    );

    Livewire::test(AcceptInvitation::class, ['invitation' => $invitation->getKey()])
        ->fillForm([
            'name'                 => 'Tenant Owner',
            'password'             => 'correct-horse-battery',
            'passwordConfirmation' => 'correct-horse-battery',
        ])
        ->call('create')
        ->assertRedirect(Dashboard::getUrl());

    $user = User::query()->where('email', 'owner@tenant-stay.test')->firstOrFail();

    expect(Auth::guard('web')->check())->toBeTrue()
        ->and((int) Auth::guard('web')->id())->toBe((int) $user->getKey());
});

it('refuses to switch an open invitation page to another pending invitation', function () {
    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $company = multiCompanyAdminTestCompany();
    $roleIds = [CompanyAdministratorInviter::companyAdminRoleId()];
    $mine = app(UserInvitationService::class)->create($superAdmin, 'mine@tenant-lock.test', (int) $company->getKey(), $roleIds);
    $theirs = app(UserInvitationService::class)->create($superAdmin, 'theirs@tenant-lock.test', (int) $company->getKey(), $roleIds);

    Auth::guard('web')->logout();

    expect(fn () => Livewire::test(AcceptInvitation::class, ['invitation' => $mine->getKey()])
        ->set('invitation', $theirs->getKey()))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    expect(User::query()->where('email', 'theirs@tenant-lock.test')->exists())->toBeFalse()
        ->and($theirs->refresh()->isPending())->toBeTrue();
});
