<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Systems365\Security\Enums\PermissionType;
use Systems365\Security\Filament\Resources\UserResource\Pages\ListUsers;
use Systems365\Security\Mail\UserInvitationMail;
use Systems365\Security\Models\Invitation;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Security\Services\CompanyAdministratorInviter;
use Systems365\Security\Services\CompanyAdminRoleProvisioner;
use Systems365\Security\Services\CompanyUserCreator;
use Systems365\Security\Services\RoleTemplateProvisioner;
use Systems365\Security\Services\SeatCapacityService;
use Systems365\Security\Services\TenantRoleAssigner;
use Systems365\Security\Services\TenantRoleResolver;
use Systems365\Security\Services\UserInvitationService;
use Systems365\Security\Settings\UserSettings;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();
    Auth::forgetGuards();
    Auth::shouldUse('web');
    session()->forget(CompanyContext::SESSION_KEY);
    app()->forgetInstance(CompanyContext::class);
    app(CompanyAdminRoleProvisioner::class)->provision();
    app(RoleTemplateProvisioner::class)->provision();
    settings(UserSettings::class)->enable_user_invitation = true;
    settings(UserSettings::class)->save();
    Mail::fake();
    URL::resolveMissingNamedRoutesUsing(fn (): string => '#');
    $this->company = Company::factory()->create([
        'creator_id' => User::query()->where('email', 'admin@example.com')->value('id'),
        'is_active'  => true, 'seat_limit' => 5,
    ]);
    $this->business = Role::query()->where('name', 'Sales Manager')->firstOrFail();
    $adminRole = Role::query()->where('name', Role::COMPANY_ADMIN)->firstOrFail();
    $this->actor = User::withoutEvents(fn (): User => User::factory()->create([
        'default_company_id' => $this->company->id, 'is_active' => true,
        'is_default'         => false, 'resource_permission' => PermissionType::GLOBAL,
    ]));
    $this->actor->allowedCompanies()->sync([$this->company->id]);
    app(TenantRoleAssigner::class)->sync($this->actor, [$adminRole->id, $this->business->id], [$this->company->id]);
    Auth::guard('web')->login($this->actor);
    session([CompanyContext::SESSION_KEY => [$this->company->id]]);
    app()->forgetInstance(CompanyContext::class);
});

afterEach(function (): void {
    Auth::forgetGuards();
    session()->forget(CompanyContext::SESSION_KEY);
    app()->forgetInstance(CompanyContext::class);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

function shortUserData(string $mode = 'password'): array
{
    return ['mode' => $mode, 'name' => 'Synthetic colleague', 'email' => 'colleague@quick-add.test',
        'roles'    => test()->business->id, 'password' => 'Synthetic-pass-123', 'password_confirmation' => 'Synthetic-pass-123'];
}

it('adds a colleague through the short modal with safe account and company defaults', function (): void {
    Livewire::test(ListUsers::class)->assertActionVisible('addCompanyUser')
        ->callAction('addCompanyUser', data: shortUserData())
        ->assertHasNoActionErrors()->assertNotified(__(CompanyUserCreator::LANG.'.created'));
    $user = User::query()->where('email', 'colleague@quick-add.test')->firstOrFail();
    expect($user->default_company_id)->toBe($this->company->id)
        ->and($user->is_active)->toBeTrue()->and($user->must_change_password)->toBeTrue()
        ->and($user->resource_permission)->toBe(PermissionType::GLOBAL)
        ->and(Hash::check('Synthetic-pass-123', $user->password))->toBeTrue()
        ->and(app(TenantRoleResolver::class)->hasRoleInCompany($user, 'Sales Manager', $this->company->id))->toBeTrue()
        ->and($user->roles()->whereKey($this->business->id)->exists())->toBeFalse();
    // Scoped to this flow: a mixed-suite run installs plugins whose own after-commit mail lands in the same fake.
    Mail::assertNotSent(UserInvitationMail::class);
    expect(Mail::sent(Mailable::class, fn ($mail): bool => $mail->hasTo('colleague@quick-add.test')))->toBeEmpty();
});

it('creates an invitation through the modal and accepts it through the existing service', function (): void {
    Livewire::test(ListUsers::class)
        ->callAction('addCompanyUser', data: ['mode' => 'invite', 'email' => 'colleague@quick-add.test', 'roles' => $this->business->id])
        ->assertHasNoActionErrors()->assertNotified(__(CompanyUserCreator::LANG.'.invited'));
    $invitation = Invitation::query()->where('email', 'colleague@quick-add.test')->firstOrFail();
    expect((int) $invitation->default_company_id)->toBe($this->company->id)
        ->and(array_map('intval', $invitation->role_ids))->toBe([$this->business->id])
        ->and(app(SeatCapacityService::class)->usedSeats($this->company))->toBe(2);
    Mail::assertSent(UserInvitationMail::class, fn (UserInvitationMail $mail): bool => $mail->hasTo('colleague@quick-add.test'));
    Mail::assertSent(UserInvitationMail::class, 1);
    $user = app(UserInvitationService::class)->accept($invitation, 'Invited colleague', 'Synthetic-pass-123');
    expect($user->default_company_id)->toBe($this->company->id)
        ->and(app(TenantRoleResolver::class)->hasRoleInCompany($user, 'Sales Manager', $this->company->id))->toBeTrue();
});

it('enforces the existing seat limit for either sign-in setup before writing', function (string $mode): void {
    $this->company->forceFill(['seat_limit' => 1])->save();
    try {
        app(CompanyUserCreator::class)->add(shortUserData($mode));
        $this->fail('A full company must refuse another seat.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('seats');
    }
    expect(User::query()->where('email', 'colleague@quick-add.test')->exists())->toBeFalse()
        ->and(Invitation::query()->where('email', 'colleague@quick-add.test')->exists())->toBeFalse();
})->with(['invite', 'password']);

it('shows a seat refusal in the short modal without creating a user', function (): void {
    $this->company->forceFill(['seat_limit' => 1])->save();
    Livewire::test(ListUsers::class)->callAction('addCompanyUser', data: shortUserData())
        ->assertHasActionErrors()->assertNotified();
    expect(User::query()->where('email', 'colleague@quick-add.test')->exists())->toBeFalse();
});

it('ignores forged company and account flags and keeps the current company', function (): void {
    $other = Company::factory()->create(['is_active' => true, 'creator_id' => User::query()->where('email', 'admin@example.com')->value('id')]);
    $user = app(CompanyUserCreator::class)->add([...shortUserData(), 'company_id' => $other->id,
        'default_company_id'                                                      => $other->id, 'allowed_companies' => [$other->id], 'is_active' => false, 'must_change_password' => false]);
    expect($user->default_company_id)->toBe($this->company->id)
        ->and($user->allowedCompanies()->pluck('companies.id')->map(intval(...))->all())->toBe([$this->company->id])
        ->and($user->is_active)->toBeTrue()->and($user->must_change_password)->toBeTrue();
});

it('refuses a forged platform role rather than extending the template shortcut', function (): void {
    $role = Role::query()->whereRaw('LOWER(name) = ?', ['admin'])->firstOrFail();
    expect(fn () => app(CompanyUserCreator::class)->add([...shortUserData(), 'roles' => $role->id]))
        ->toThrow(ValidationException::class);
    expect(User::query()->where('email', 'colleague@quick-add.test')->exists())->toBeFalse();
});

it('refuses another company even through a direct service call', function (): void {
    $other = Company::factory()->create(['is_active' => true, 'creator_id' => User::query()->where('email', 'admin@example.com')->value('id')]);
    expect(fn () => app(CompanyContext::class)->runFor($other->id, fn () => app(CompanyUserCreator::class)->add(shortUserData())))
        ->toThrow(ValidationException::class, __(CompanyUserCreator::LANG.'.denied'));
    expect(User::query()->where('email', 'colleague@quick-add.test')->exists())->toBeFalse();
});

it('keeps the shortcut unavailable to ordinary users even with a create permission', function (): void {
    app(TenantRoleAssigner::class)->sync($this->actor, [$this->business->id], [$this->company->id]);
    $this->actor->givePermissionTo(['view_any_security_user', 'create_security_user']);
    expect(CompanyUserCreator::available())->toBeFalse();
    Livewire::test(ListUsers::class)->assertActionHidden('addCompanyUser');
    expect(fn () => app(CompanyUserCreator::class)->add(shortUserData()))->toThrow(ValidationException::class);
});

it('refuses an inactive actor before creating any account', function (): void {
    $this->actor->forceFill(['is_active' => false])->saveQuietly();
    expect(fn () => app(CompanyUserCreator::class)->add(shortUserData()))
        ->toThrow(ValidationException::class, __(CompanyUserCreator::LANG.'.denied'));
});

it('honours the invitation switch even when the mode is forged', function (): void {
    settings(UserSettings::class)->enable_user_invitation = false;
    settings(UserSettings::class)->save();
    expect(fn () => app(CompanyUserCreator::class)->add(['mode' => 'invite', 'email' => 'colleague@quick-add.test', 'roles' => $this->business->id]))
        ->toThrow(ValidationException::class, __(CompanyUserCreator::LANG.'.invitations-disabled'));
    expect(Invitation::query()->where('email', 'colleague@quick-add.test')->exists())->toBeFalse();
});

it('does not create a password account alongside a pending invitation', function (): void {
    app(CompanyUserCreator::class)->add(['mode' => 'invite', 'email' => 'colleague@quick-add.test', 'roles' => $this->business->id]);
    expect(fn () => app(CompanyUserCreator::class)->add(shortUserData()))
        ->toThrow(ValidationException::class, __(CompanyUserCreator::LANG.'.pending'));
    expect(User::query()->where('email', 'colleague@quick-add.test')->exists())->toBeFalse();
});

it('has the short user flow text in every Security locale', function (): void {
    foreach (['ar', 'en', 'es', 'fr', 'pt_BR', 'ru', 'sw'] as $locale) {
        foreach (['title', 'mode', 'invite', 'password', 'invite-help', 'password-help', 'role', 'invited', 'created', 'advanced', 'denied', 'invitations-disabled', 'pending'] as $key) {
            expect(Lang::hasForLocale(CompanyUserCreator::LANG.'.'.$key, $locale))->toBeTrue();
        }
    }
});

it('rechecks assignable templates after the modal was opened', function (): void {
    expect(CompanyUserCreator::roleOptions())->toHaveKey($this->business->id);
    $adminRole = Role::query()->where('name', Role::COMPANY_ADMIN)->firstOrFail();
    app(TenantRoleAssigner::class)->sync($this->actor, [$adminRole->id], [$this->company->id]);
    expect(fn () => app(CompanyUserCreator::class)->add(shortUserData()))->toThrow(ValidationException::class);
    expect(User::query()->where('email', 'colleague@quick-add.test')->exists())->toBeFalse();
});

it('does not expose shared invitation delivery to an unrelated company administrator', function (): void {
    $other = Company::factory()->create(['is_active' => true, 'creator_id' => User::query()->where('email', 'admin@example.com')->value('id')]);
    expect($this->actor->allowedCompanies()->whereKey($other->id)->exists())->toBeFalse();
    $invitation = Invitation::query()->create([
        'email'              => 'other@quick-add.test', 'inviter_id' => $this->actor->id,
        'default_company_id' => $other->id, 'company_ids' => [$other->id],
        'role_ids'           => [$this->business->id], 'expires_at' => now()->addDays(7),
    ]);
    expect(fn () => app(CompanyAdministratorInviter::class)->sendAfterCommit($invitation, $this->actor))
        ->toThrow(AuthorizationException::class);
    Mail::assertNotSent(UserInvitationMail::class);
});

/**
 * U137: the role used to start on "Standard Employee", which was easy to
 * leave unchanged. It starts empty and must be chosen.
 */
it('starts the short modal with no role and requires one', function (): void {
    Livewire::test(ListUsers::class)
        ->mountAction('addCompanyUser')
        ->assertActionDataSet(['roles' => null])
        ->callMountedAction()
        ->assertHasActionErrors(['roles' => 'required']);

    expect(User::query()->where('email', 'colleague@quick-add.test')->exists())->toBeFalse();
});
