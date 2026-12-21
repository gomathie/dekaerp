<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Systems365\Security\Models\User;
use Systems365\Security\Models\UserDevice;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/CompanyHelper.php';

/**
 * The phone registry of the mobile app (2026-12-19). It stores an address
 * and sends nothing.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();
    $this->company = CompanyHelper::asNobody(fn (): Company => Company::factory()->create());
});

/**
 * @return array{0: User, 1: string}
 */
function phoneUser(array $abilities = ['read', 'write'], ?Company $company = null): array
{
    $user = CompanyHelper::actingAsCompanyUser($company ?? test()->company);
    $token = SecurityHelper::appToken($user, $abilities);

    return [$user, $token];
}

function registerPhone(string $token, string $address = 'phone-address', ?Company $company = null, string $platform = 'android'): TestResponse
{
    auth()->forgetGuards();

    return test()->withToken($token)
        ->withHeaders(['X-Company-Id' => (string) ($company ?? test()->company)->id])
        ->postJson(route('admin.api.v1.me.devices.store'), ['platform' => $platform, 'token' => $address]);
}

it('registers a phone once and never shows or stores its address in clear', function (): void {
    [$user, $token] = phoneUser();

    $id = registerPhone($token)->assertCreated()->assertExactJson(['data' => ['id' => UserDevice::query()->value('id')]])->json('data.id');
    registerPhone($token)->assertOk()->assertJsonPath('data.id', $id);

    $row = DB::table('security_user_devices')->sole();

    expect((int) $row->user_id)->toBe($user->id)
        ->and((int) $row->company_id)->toBe($this->company->id)
        ->and($row->token)->not->toContain('phone-address')
        ->and(UserDevice::query()->sole()->token)->toBe('phone-address')
        ->and(UserDevice::query()->sole()->toArray())->not->toHaveKey('token');
});

it('moves a phone to the person who signs in on it', function (): void {
    [, $first] = phoneUser();
    registerPhone($first)->assertCreated();

    [$second, $token] = phoneUser();
    registerPhone($token)->assertCreated();

    expect((int) UserDevice::query()->sole()->user_id)->toBe($second->id);
});

it('removes the phone when the person signs out or is deactivated', function (): void {
    [, $token] = phoneUser();
    registerPhone($token)->assertCreated();

    auth()->forgetGuards();
    $this->withToken($token)->postJson('/admin/api/v1/logout')->assertOk();
    expect(UserDevice::query()->count())->toBe(0);

    [$user, $token] = phoneUser();
    registerPhone($token)->assertCreated();
    CompanyHelper::asNobody(fn () => $user->fresh()->update(['is_active' => false]));
    expect(UserDevice::query()->count())->toBe(0);
});

it('removes only a phone of one\'s own', function (): void {
    [, $owner] = phoneUser();
    $id = registerPhone($owner)->json('data.id');

    [, $other] = phoneUser();
    $this->withToken($other)->deleteJson(route('admin.api.v1.me.devices.destroy', $id))->assertNotFound();

    auth()->forgetGuards();
    $this->withToken($owner)->deleteJson(route('admin.api.v1.me.devices.destroy', $id))->assertNoContent();
    expect(UserDevice::query()->count())->toBe(0);
});

it('refuses a company one is not a member of, a read-only token and an unknown platform', function (): void {
    $other = CompanyHelper::asNobody(fn (): Company => Company::factory()->create());
    [, $token] = phoneUser();

    registerPhone($token, company: $other)->assertForbidden();
    registerPhone($token, platform: 'fridge')->assertStatus(422)->assertJsonValidationErrors('platform');

    [, $reader] = phoneUser(['read']);
    registerPhone($reader)->assertForbidden();

    expect(UserDevice::query()->count())->toBe(0);
});

it('lets a read-only token sign itself out', function (): void {
    [$user, $reader] = phoneUser(['read']);

    auth()->forgetGuards();

    test()->withToken($reader)
        ->withHeaders(['X-Company-Id' => (string) test()->company->id])
        ->postJson(route('admin.api.v1.logout'))
        ->assertOk();

    expect($user->tokens()->count())->toBe(0);
});
