<?php

use Filament\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Security\Models\User;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';

/*
 * Password-reset links are built from APP_URL, never from the request's host
 * (upstream #1980, UF-045c): a forged Host or X-Forwarded-Host header would
 * otherwise mail a valid reset token to the attacker's site.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function passwordResetLinkUser(): User
{
    return User::withoutEvents(fn (): User => User::factory()->create(['is_active' => true]));
}

it('sends a signed reset link on the configured public address', function (string $appUrl, string $publicUrl): void {
    Notification::fake();
    URL::forceScheme('https');
    config(['app.url' => $appUrl]);

    $user = passwordResetLinkUser();

    Livewire::test(RequestPasswordReset::class)
        ->fillForm(['email' => $user->email])
        ->call('request')
        ->assertHasNoFormErrors();

    Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($publicUrl): bool {
        expect($notification->url)->toStartWith($publicUrl.'/admin/password-reset/reset?');

        return URL::hasValidSignature(Request::create($notification->url));
    });
})->with([
    'https address'          => ['https://erp.example.com/', 'https://erp.example.com'],
    'http address is forced' => ['http://erp.example.com', 'https://erp.example.com'],
]);

it('keeps the reset link off a forged request host', function (): void {
    Notification::fake();
    config(['app.url' => 'https://erp.example.com']);
    URL::forceRootUrl('https://attacker.tld');

    $user = passwordResetLinkUser();

    Livewire::test(RequestPasswordReset::class)
        ->fillForm(['email' => $user->email])
        ->call('request');

    Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification): bool {
        expect($notification->url)->toContain('://erp.example.com/admin/password-reset/reset?')
            ->and($notification->url)->not->toContain('attacker.tld');

        return true;
    });

    URL::forceRootUrl(null);
});

it('refuses to send a reset link when APP_URL is not an absolute address', function (?string $appUrl): void {
    Notification::fake();
    config(['app.url' => $appUrl]);

    $user = passwordResetLinkUser();

    expect(fn () => Livewire::test(RequestPasswordReset::class)
        ->fillForm(['email' => $user->email])
        ->call('request'))
        ->toThrow(RuntimeException::class, 'APP_URL must be an absolute http(s) URL');

    Notification::assertNothingSent();
})->with([
    'blank'          => [''],
    'without scheme' => ['erp.example.com'],
    'other scheme'   => ['ftp://erp.example.com'],
]);
