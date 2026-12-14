<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Systems365\Security\Mail\UserInvitationMail;
use Systems365\Security\Models\Invitation;
use Systems365\Security\Models\User;
use Systems365\Security\Services\CompanyAdministratorInviter;
use Systems365\Security\Services\CompanyAdminRoleProvisioner;
use Systems365\Security\Services\UserInvitationService;
use Systems365\Security\Settings\UserSettings;
use Systems365\Support\Models\Company;

require_once __DIR__.'/MultiCompanyAdminTest.php';

/**
 * U145 and U146 (owner's phone, 2026-12-14): the invitation email was always
 * in English, date included, and its fallback showed the whole signed
 * address over five lines. The person inviting now chooses the language
 * (`InvitationLanguage`), the email, its date and the sign-up page follow it,
 * and the fallback is a short link text.
 */
beforeEach(function (): void {
    app(CompanyAdminRoleProvisioner::class)->provision();

    settings(UserSettings::class)->enable_user_invitation = true;
    settings(UserSettings::class)->save();

    Mail::fake();
});

function invitationLanguageInvite(Company $company, string $email, ?string $language): Invitation
{
    return app(UserInvitationService::class)->create(
        multiCompanyAdminTestSuperAdmin(),
        $email,
        (int) $company->getKey(),
        [CompanyAdministratorInviter::companyAdminRoleId()],
        $language,
    );
}

it('writes the invitation email in the chosen language, with its date and a short link (U145, U146)', function () {
    $superAdmin = multiCompanyAdminTestSuperAdmin();
    $superAdmin->forceFill(['language' => 'en'])->save();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $invitation = invitationLanguageInvite(multiCompanyAdminTestCompany('Kinshasa Eau'), 'gerant@kinshasa.test', 'fr');
    $mail = new UserInvitationMail($invitation);
    $html = $mail->render();
    $url = $invitation->acceptUrl();

    expect($invitation->language)->toBe('fr')
        ->and($mail->locale)->toBe('fr')
        ->and($html)->toContain('Créer un compte')
        ->and($html)->toContain(e(now()->addDays(Invitation::ACCEPT_WINDOW_DAYS)->locale('fr')->isoFormat('LL')))
        ->and($html)->toContain('Ouvrir votre invitation')
        // The signed address is the link's target, never its visible text.
        ->and($html)->not->toContain('>'.e($url).'<')
        // The sign-up page opens in French, and the language is signed with
        // the rest of the address, so it cannot be swapped.
        ->and($url)->toContain('lang=fr')
        ->and(URL::hasValidSignature(Request::create($url)))->toBeTrue()
        ->and(URL::hasValidSignature(Request::create(str_replace('lang=fr', 'lang=en', $url))))->toBeFalse();

    // The sender's own language is unchanged after rendering.
    expect(app()->getLocale())->toBe('en');
});

it('refuses an unsupported language and starts on the language the company already uses (U145)', function () {
    $superAdmin = multiCompanyAdminTestSuperAdmin();
    $superAdmin->forceFill(['language' => 'en'])->save();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $company = multiCompanyAdminTestCompany();
    $member = User::factory()->create(['is_active' => true, 'language' => 'pt_BR']);
    $member->allowedCompanies()->attach($company->getKey());

    expect(invitationLanguageInvite($company, 'one@tenant-lang.test', 'xx')->language)->toBe('pt_BR')
        ->and(invitationLanguageInvite($company, 'two@tenant-lang.test', null)->language)->toBe('pt_BR');

    // No other member yet: the inviter's own language.
    $superAdmin->forceFill(['language' => 'fr'])->save();

    expect(invitationLanguageInvite(multiCompanyAdminTestCompany(), 'three@tenant-lang.test', null)->language)->toBe('fr');
});

it('starts the new account in the invitation language, and sends earlier invitations as before (U145)', function () {
    $superAdmin = multiCompanyAdminTestSuperAdmin();
    multiCompanyAdminTestAuthenticate($superAdmin, []);

    $company = multiCompanyAdminTestCompany();
    $invitation = invitationLanguageInvite($company, 'mwalimu@tenant-sw.test', 'sw');

    $user = app(UserInvitationService::class)->accept($invitation, 'Mwalimu', 'correct-horse-battery');

    expect($user->language)->toBe('sw');

    // Sent before languages were stored: the application default, as then.
    $earlier = invitationLanguageInvite($company, 'earlier@tenant-sw.test', 'fr');
    $earlier->forceFill(['language' => null])->save();

    expect((new UserInvitationMail($earlier->fresh()))->locale)->toBe(config('app.locale'))
        ->and($earlier->fresh()->acceptUrl())->not->toContain('lang=');
});
