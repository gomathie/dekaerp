<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Systems365\Security\Filament\Pages\Auth\Login;
use Systems365\Security\Models\User;
use Systems365\Support\Services\Usernames;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';

/**
 * Sign in with email or username (user, 2026-11-19): optional, unique across
 * the installation, not case-sensitive, never containing "@", and a wrong
 * username fails exactly like a wrong password.
 */
beforeEach(function (): void {
    FilamentHelper::bootAdminPanel();
    Auth::forgetGuards();

    $this->user = User::factory()->create([
        'email'    => 'bennet@trace.test',
        'username' => 'Bennet',
        'password' => Hash::make('Correct-horse-42'),
    ]);
});

it('signs in with a username in any letter case', function () {
    Livewire::test(Login::class)
        ->fillForm(['email' => 'BENNET', 'password' => 'Correct-horse-42'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    expect(Auth::guard('web')->id())->toBe($this->user->getKey());
});

it('still signs in with the email', function () {
    Livewire::test(Login::class)
        ->fillForm(['email' => 'bennet@trace.test', 'password' => 'Correct-horse-42'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    expect(Auth::guard('web')->id())->toBe($this->user->getKey());
});

it('fails an unknown username with the same message as a wrong password', function () {
    $unknown = Livewire::test(Login::class)
        ->fillForm(['email' => 'nobody', 'password' => 'Correct-horse-42'])
        ->call('authenticate')
        ->errors()->get('data.email');

    $wrongPassword = Livewire::test(Login::class)
        ->fillForm(['email' => 'bennet', 'password' => 'wrong-password'])
        ->call('authenticate')
        ->errors()->get('data.email');

    expect($unknown)->not->toBeEmpty()
        ->and($unknown)->toBe($wrongPassword)
        ->and(Auth::guard('web')->check())->toBeFalse();
});

it('refuses a username already taken in another letter case, or one with @', function () {
    $taken = Validator::make(['username' => 'bennet'], ['username' => Usernames::rules()]);
    $own = Validator::make(['username' => 'BENNET'], ['username' => Usernames::rules($this->user->getKey())]);
    $withAt = Validator::make(['username' => 'ben@net'], ['username' => Usernames::rules()]);

    expect($taken->fails())->toBeTrue()
        ->and($own->fails())->toBeFalse()
        ->and($withAt->fails())->toBeTrue();
});

/**
 * The API sign-in takes the same "login" (mobile app, user 2026-12-18), and
 * keeps "email" for existing integrations.
 */
it('issues an API token for a username or an email sent as login, and still for email', function () {
    $byUsername = $this->postJson('/admin/api/v1/login', ['login' => 'BENNET', 'password' => 'Correct-horse-42']);
    $byLoginEmail = $this->postJson('/admin/api/v1/login', ['login' => 'bennet@trace.test', 'password' => 'Correct-horse-42']);
    $byEmail = $this->postJson('/admin/api/v1/login', ['email' => 'bennet@trace.test', 'password' => 'Correct-horse-42']);

    $byUsername->assertOk()->assertJsonPath('user.id', $this->user->getKey())->assertJsonStructure(['token']);
    $byLoginEmail->assertOk()->assertJsonPath('user.id', $this->user->getKey());
    $byEmail->assertOk()->assertJsonPath('user.id', $this->user->getKey());
});

it('refuses an unknown username on the API with the same message as a wrong password', function () {
    $unknown = $this->postJson('/admin/api/v1/login', ['login' => 'nobody', 'password' => 'Correct-horse-42']);
    $wrongPassword = $this->postJson('/admin/api/v1/login', ['login' => 'bennet', 'password' => 'wrong-password']);

    $unknown->assertUnprocessable()->assertJsonPath('errors.login.0', 'The provided credentials are incorrect.');
    $wrongPassword->assertUnprocessable()->assertJsonPath('errors.login.0', 'The provided credentials are incorrect.');
});

it('refuses an API sign-in with neither login nor email, or for an inactive user', function () {
    $this->postJson('/admin/api/v1/login', ['password' => 'Correct-horse-42'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['login', 'email']);

    $this->user->forceFill(['is_active' => false])->save();

    $this->postJson('/admin/api/v1/login', ['login' => 'bennet', 'password' => 'Correct-horse-42'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.login.0', 'The provided credentials are incorrect.');
});
