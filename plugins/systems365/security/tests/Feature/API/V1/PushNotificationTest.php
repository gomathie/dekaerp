<?php

use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Systems365\Security\Models\User;
use Systems365\Security\Models\UserDevice;
use Systems365\Security\Services\PushNotifications;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\AppCapabilities;

require_once __DIR__.'/../../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/CompanyHelper.php';

/**
 * Phone alerts through FCM HTTP v1 (2026-12-31). No real network: every
 * Google call is faked. The message carries exactly {type, id}; only active
 * members of the record's company are told; a gone address is deleted; a
 * failure is reported without the address and never thrown.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();
    $this->company = CompanyHelper::asNobody(fn (): Company => Company::factory()->create());
});

function configurePush(): void
{
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $pem);

    config(['services.fcm.service_account' => json_encode([
        'type'         => 'service_account',
        'project_id'   => 'deka-test',
        'client_email' => 'push@deka-test.iam.gserviceaccount.com',
        'private_key'  => $pem,
        // Ignored on purpose: the sender only ever calls Google's own host.
        'token_uri'    => 'https://attacker.example/token',
    ])]);
}

function fakeGoogle(int $sendStatus = 200, array $sendBody = ['name' => 'projects/deka-test/messages/1']): void
{
    Http::fake([
        'https://oauth2.googleapis.com/token'                            => Http::response(['access_token' => 'oauth-token', 'expires_in' => 3600]),
        'https://fcm.googleapis.com/v1/projects/deka-test/messages:send' => Http::response($sendBody, $sendStatus),
        '*'                                                              => Http::response('unexpected host', 500),
    ]);
}

function devicePhone(User $user, Company $company, string $address = 'phone-address'): UserDevice
{
    return UserDevice::query()->create([
        'user_id'    => $user->id, 'company_id' => $company->id, 'platform' => 'android',
        'token_hash' => UserDevice::hashToken($address), 'token' => $address, 'last_seen_at' => now(),
    ]);
}

it('sends one FCM v1 message with data exactly type and id, after the commit', function (): void {
    configurePush();
    fakeGoogle();
    $user = CompanyHelper::actingAsCompanyUser($this->company);
    devicePhone($user, $this->company);

    DB::transaction(function () use ($user): void {
        app(PushNotifications::class)->send($this->company->id, [$user], 'payment', 42, 'accounts::push.payment-received.title', 'accounts::push.payment-received.body', ['invoice' => 'INV-260001']);

        Http::assertNothingSent();
    });

    Http::assertSent(fn (HttpRequest $request): bool => $request->url() === 'https://oauth2.googleapis.com/token');
    Http::assertNotSent(fn (HttpRequest $request): bool => str_contains($request->url(), 'attacker.example'));
    Http::assertSent(function (HttpRequest $request): bool {
        if (! str_contains($request->url(), 'messages:send')) {
            return false;
        }

        $message = $request->data()['message'];

        return $request->hasHeader('Authorization', 'Bearer oauth-token')
            && $message['token'] === 'phone-address'
            && $message['data'] === ['type' => 'payment', 'id' => '42']
            && $message['notification']['title'] === 'Payment received'
            && $message['notification']['body'] === 'Invoice INV-260001 has been paid.';
    });
});

it('tells only active members of the record company', function (): void {
    configurePush();
    fakeGoogle();
    $other = CompanyHelper::asNobody(fn (): Company => Company::factory()->create());
    $outsider = CompanyHelper::actingAsCompanyUser($other);
    devicePhone($outsider, $this->company, 'outsider-phone');
    $inactive = CompanyHelper::actingAsCompanyUser($this->company);
    devicePhone($inactive, $this->company, 'inactive-phone');
    $inactive->forceFill(['is_active' => false])->save();

    app(PushNotifications::class)->send($this->company->id, [$outsider, $inactive], 'trip', 7, 'logistics::push.trip-assigned.title', 'logistics::push.trip-assigned.body', ['trip' => 'T-1']);

    Http::assertNotSent(fn (HttpRequest $request): bool => str_contains($request->url(), 'messages:send'));
});

it('deletes a phone FCM calls unregistered, and one answering 404', function (int $status, array $body): void {
    configurePush();
    fakeGoogle($status, $body);
    $user = CompanyHelper::actingAsCompanyUser($this->company);
    devicePhone($user, $this->company);

    app(PushNotifications::class)->send($this->company->id, [$user], 'booking', 3, 'fleet::bookings.notices.approved.title', 'fleet::bookings.notices.approved.body');

    expect(UserDevice::query()->count())->toBe(0);
})->with([
    'unregistered' => [400, ['error' => ['status' => 'INVALID_ARGUMENT', 'details' => [['@type' => 'type.googleapis.com/google.firebase.fcm.v1.FcmError', 'errorCode' => 'UNREGISTERED']]]]],
    'not found'    => [404, ['error' => ['status' => 'NOT_FOUND']]],
]);

it('reports a failed send with ids and the class only, keeps the phone, and never throws', function (): void {
    Exceptions::fake();
    configurePush();
    fakeGoogle(500, ['error' => ['message' => 'phone-address leaked']]);
    $user = CompanyHelper::actingAsCompanyUser($this->company);
    $device = devicePhone($user, $this->company);

    app(PushNotifications::class)->send($this->company->id, [$user], 'approval', 9, 'purchases::push.order-waiting.title', 'purchases::push.order-waiting.body', ['order' => 'PO-1']);

    expect(UserDevice::query()->count())->toBe(1);
    Exceptions::assertReported(fn (RuntimeException $exception): bool => $exception->getMessage() === "Push [approval] to device {$device->id} for record 9 failed (RuntimeException).");
});

it('sends nothing and queues nothing while FCM is not configured', function (): void {
    config(['services.fcm.service_account' => null]);
    Http::fake();
    $user = CompanyHelper::actingAsCompanyUser($this->company);
    devicePhone($user, $this->company);

    app(PushNotifications::class)->send($this->company->id, [$user], 'payment', 1, 'accounts::push.payment-received.title', 'accounts::push.payment-received.body');

    Http::assertNothingSent();
});

it('refuses a push type the app does not know', function (): void {
    app(PushNotifications::class)->send($this->company->id, [], 'invoice', 1, 'a', 'b');
})->throws(InvalidArgumentException::class);

it('turns /me push on only when the server can send and this phone is registered here', function (): void {
    $user = CompanyHelper::actingAsCompanyUser($this->company);

    expect(AppCapabilities::allows($user, $this->company->id, 'push'))->toBeFalse();

    configurePush();
    expect(AppCapabilities::allows($user, $this->company->id, 'push'))->toBeFalse();

    devicePhone($user, $this->company);
    expect(AppCapabilities::allows($user, $this->company->id, 'push'))->toBeTrue()
        ->and($this->getJson(route('admin.api.v1.me'))->assertOk()->json('capabilities.'.$this->company->id.'.push'))->toBeTrue();

    config(['services.fcm.service_account' => null]);
    expect(AppCapabilities::allows($user, $this->company->id, 'push'))->toBeFalse();
});
