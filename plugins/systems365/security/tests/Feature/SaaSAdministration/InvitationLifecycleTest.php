<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Security\Filament\Resources\UserResource\Pages\ListUsers;
use Systems365\Security\Mail\UserInvitationMail;
use Systems365\Security\Models\Invitation;
use Systems365\Security\Models\User;
use Systems365\Security\Services\CompanyAdministratorInviter;
use Systems365\Security\Services\CompanyAdminRoleProvisioner;
use Systems365\Security\Services\SeatCapacityService;
use Systems365\Security\Services\UserInvitationService;
use Systems365\Security\Settings\UserSettings;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';

/**
 * SAAS-07: an invitation that can be sent again, and only while it is pending.
 *
 * The gap: when the first mail failed, the only route to the customer was
 * revoke-and-re-invite, which threw the row away. Renegotiating the window is
 * deliberate - re-sending a link that expires in ten minutes looks like it
 * worked and then fails for the recipient.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();

    Auth::forgetGuards();
    app(CompanyAdminRoleProvisioner::class)->provision();

    settings(UserSettings::class)->enable_user_invitation = true;
    settings(UserSettings::class)->save();

    Mail::fake();
});

afterEach(function (): void {
    Auth::forgetGuards();
});

function lifecycleInvitation(Company $company, array $attributes = []): Invitation
{
    return Invitation::query()->create([
        'email'              => fake()->unique()->safeEmail(),
        'default_company_id' => $company->getKey(),
        'company_ids'        => [$company->getKey()],
        'role_ids'           => [],
        'expires_at'         => now()->addHour(),
        ...$attributes,
    ]);
}

function lifecycleAdministrator(): User
{
    return User::query()->where('email', 'admin@example.com')->firstOrFail();
}

it('renews a pending invitation and extends its window', function () {
    $company = Company::factory()->create(['is_active' => true, 'seat_limit' => null]);
    $actor = lifecycleAdministrator();

    $invitation = lifecycleInvitation($company);

    $before = $invitation->expires_at->copy();

    $renewed = app(UserInvitationService::class)->renew($invitation, $actor);

    expect($renewed->expires_at->greaterThan($before))->toBeTrue()
        ->and($renewed->expires_at->isAfter(now()->addDays(Invitation::ACCEPT_WINDOW_DAYS)->subMinute()))->toBeTrue()
        ->and(Invitation::query()->count())->toBe(1);
});

it('refuses to renew an accepted or revoked invitation', function () {
    $company = Company::factory()->create(['is_active' => true, 'seat_limit' => null]);
    $actor = lifecycleAdministrator();

    $accepted = lifecycleInvitation($company, ['accepted_at' => now()]);
    $revoked = lifecycleInvitation($company, ['revoked_at' => now()]);

    $service = app(UserInvitationService::class);

    expect(fn () => $service->renew($accepted, $actor))->toThrow(ValidationException::class);
    expect(fn () => $service->renew($revoked, $actor))->toThrow(ValidationException::class);
});

it('resends a pending invitation and reports the outcome instead of throwing', function () {
    $company = Company::factory()->create(['is_active' => true, 'seat_limit' => null]);
    $actor = lifecycleAdministrator();

    $invitation = lifecycleInvitation($company);

    $reason = app(CompanyAdministratorInviter::class)->resend($invitation, $actor);

    expect($reason)->toBe(CompanyAdministratorInviter::INVITED);

    // `hasTo()` rather than the invitation property: the mailable keeps it
    // private, and asserting on the recipient is the part that matters here.
    Mail::assertSent(UserInvitationMail::class, fn (UserInvitationMail $mail): bool => $mail->hasTo($invitation->email));
});

it('reports a resend of an invitation that is no longer pending as a failure', function () {
    $company = Company::factory()->create(['is_active' => true, 'seat_limit' => null]);
    $actor = lifecycleAdministrator();

    $revoked = lifecycleInvitation($company, ['revoked_at' => now()]);

    $reason = app(CompanyAdministratorInviter::class)->resend($revoked, $actor);

    expect($reason)->toBe(CompanyAdministratorInviter::INVITE_FAILED);

    Mail::assertNothingSent();
});

it('refuses a tenant attempt to renew or revoke another company invitation', function () {
    $company = Company::factory()->create(['is_active' => true, 'seat_limit' => 1]);
    $invitation = lifecycleInvitation($company);
    $tenant = FilamentHelper::actingAs();
    $service = app(UserInvitationService::class);

    expect(fn () => $service->renew($invitation, $tenant))
        ->toThrow(AuthorizationException::class, 'You may not manage invitations for this company.')
        ->and(fn () => $service->revoke($invitation, $tenant))
        ->toThrow(AuthorizationException::class, 'You may not manage invitations for this company.')
        ->and($invitation->fresh()->isPending())->toBeTrue();
});

it('resends and revokes a pending invitation from the users page without stacking a seat', function () {
    $company = Company::factory()->create(['is_active' => true, 'seat_limit' => 1]);
    $invitation = lifecycleInvitation($company);
    $actor = lifecycleAdministrator();

    Auth::shouldUse('web');
    Auth::guard('web')->login($actor);
    FilamentHelper::bootAdminPanel();

    $capacity = app(SeatCapacityService::class);
    expect($capacity->usedSeats($company))->toBe(1);

    Livewire::test(ListUsers::class)
        ->callAction('resendInvitation', data: ['invitation_id' => $invitation->id])
        ->assertHasNoActionErrors();

    expect($capacity->usedSeats($company))->toBe(1)
        ->and(Invitation::query()->whereKey($invitation->id)->pending()->exists())->toBeTrue();
    Mail::assertSent(UserInvitationMail::class);

    Livewire::test(ListUsers::class)
        ->callAction('revokeInvitation', data: ['invitation_id' => $invitation->id])
        ->assertHasNoActionErrors();

    expect($capacity->usedSeats($company))->toBe(0)
        ->and($capacity->remainingSeats($company))->toBe(1)
        ->and($invitation->fresh()->isRevoked())->toBeTrue();
});

it('revokes a deleted company\'s pending invitations so their link stops working', function () {
    $deleted = Company::factory()->create(['is_active' => true, 'seat_limit' => null]);
    $kept = Company::factory()->create(['is_active' => true, 'seat_limit' => null]);

    $onlyDeleted = lifecycleInvitation($deleted);
    $alsoKept = lifecycleInvitation($deleted, ['company_ids' => [$deleted->getKey(), $kept->getKey()]]);
    $elsewhere = lifecycleInvitation($kept);

    $this->get($onlyDeleted->acceptUrl())->assertOk();

    $deleted->delete();

    expect($onlyDeleted->fresh()->isRevoked())->toBeTrue()
        ->and($alsoKept->fresh()->isRevoked())->toBeFalse()
        ->and($elsewhere->fresh()->isRevoked())->toBeFalse()
        ->and(Invitation::query()->whereKey($onlyDeleted->getKey())->exists())->toBeTrue();

    $this->get($onlyDeleted->fresh()->acceptUrl())->assertNotFound();
});

it('revokes invitations left behind by companies deleted before the rule existed', function () {
    $company = Company::factory()->create(['is_active' => true, 'seat_limit' => null]);
    $invitation = lifecycleInvitation($company);

    Company::query()->withoutGlobalScopes()->whereKey($company->getKey())->update(['deleted_at' => now()]);

    expect($invitation->fresh()->isRevoked())->toBeFalse();

    (require __DIR__.'/../../../database/migrations/2026_12_11_000001_revoke_invitations_of_deleted_companies.php')->up();

    expect($invitation->fresh()->isRevoked())->toBeTrue()
        ->and(Invitation::revokeForDeletedCompanies())->toBe(0);
});

/**
 * U138: Resend and Revoke on the users page showed with nothing pending,
 * which reads as "something is waiting". They show only while an
 * invitation this administrator may act on is pending.
 */
it('shows resend and revoke on the users page only while an invitation is pending', function () {
    $company = Company::factory()->create(['is_active' => true]);
    $actor = lifecycleAdministrator();

    Auth::shouldUse('web');
    Auth::guard('web')->login($actor);
    FilamentHelper::bootAdminPanel();

    Invitation::query()->pending()->get()->each(fn (Invitation $pending) => $pending->forceFill(['revoked_at' => now()])->save());

    Livewire::test(ListUsers::class)
        ->assertActionHidden('resendInvitation')
        ->assertActionHidden('revokeInvitation');

    lifecycleInvitation($company);

    Livewire::test(ListUsers::class)
        ->assertActionVisible('resendInvitation')
        ->assertActionVisible('revokeInvitation');
});
