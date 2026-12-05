<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\CompanySmsProviderType;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\CompanySmsProvider;
use Systems365\Support\Services\CompanySms;

require_once __DIR__.'/../../Helpers/SecurityHelper.php';
require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();
    Http::preventStrayRequests();

    $this->company = Company::factory()->create(['is_active' => true]);
    $this->superAdmin = User::query()->where('email', 'admin@example.com')->firstOrFail();
});

function makeActiveCompanySmsProvider(Company $company, CompanySmsProviderType $provider, array $options): CompanySmsProvider
{
    $record = new CompanySmsProvider;
    $record->forceFill([
        'company_id'  => $company->getKey(),
        'provider'    => $provider->value,
        'options'     => $options,
        'is_active'   => true,
        'verified_at' => now(),
    ])->save();

    return $record;
}

function companySmsTestData(array $overrides = []): array
{
    return [
        'provider'    => 'twilio',
        'account_sid' => 'AC'.str_repeat('a', 32),
        'auth_token'  => 'Synthetic-twilio-token',
        'sender_id'   => '+12025550100',
        'test_phone'  => '+260 97 000 0000',
        ...$overrides,
    ];
}

it('keeps MSG91 as the default SMS provider and preserves its request contract', function () {
    config([
        'services.msg91.auth_key'  => 'Synthetic-msg91-key',
        'services.msg91.sender_id' => 'AUREUS',
        'services.msg91.route'     => '4',
    ]);
    Http::fake(['https://api.msg91.com/*' => Http::response('accepted', 200)]);

    expect(app(CompanySms::class)->send($this->company->id, '+260 97 000 0000', 'Payment received'))->toBeTrue();

    Http::assertSent(fn ($request): bool => $request->method() === 'GET'
        && $request->url() === 'https://api.msg91.com/api/sendhttp.php?authkey=Synthetic-msg91-key&mobiles=260970000000&message=Payment%20received&sender=AUREUS&route=4');
});

it('sends Twilio SMS using Basic Auth and the record company provider', function () {
    $sid = 'AC'.str_repeat('b', 32);
    makeActiveCompanySmsProvider($this->company, CompanySmsProviderType::Twilio, [
        'account_sid' => $sid,
        'auth_token'  => 'Synthetic-twilio-token',
        'sender_id'   => '+12025550100',
    ]);
    Http::fake(['https://api.twilio.com/*' => Http::response(['sid' => 'SM-test'], 201)]);

    expect(app(CompanySms::class)->send($this->company->id, '+260970000000', 'Invoice paid'))->toBeTrue();

    Http::assertSent(fn ($request): bool => str_starts_with($request->url(), "https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json")
        && $request->hasHeader('Authorization', 'Basic '.base64_encode($sid.':Synthetic-twilio-token'))
        && $request->data() === ['To' => '+260970000000', 'From' => '+12025550100', 'Body' => 'Invoice paid']);
});

it('sends Africa\'s Talking SMS to the selected sandbox using its documented fields', function () {
    makeActiveCompanySmsProvider($this->company, CompanySmsProviderType::AfricasTalking, [
        'api_key'     => 'Synthetic-at-key',
        'username'    => 'sandbox',
        'sender_id'   => 'DEKA',
        'environment' => 'sandbox',
    ]);
    Http::fake(['https://api.sandbox.africastalking.com/*' => Http::response(['SMSMessageData' => ['Recipients' => []]], 201)]);

    expect(app(CompanySms::class)->send($this->company->id, '+260970000000', 'Invoice paid'))->toBeTrue();

    Http::assertSent(fn ($request): bool => $request->url() === 'https://api.sandbox.africastalking.com/version1/messaging'
        && $request->hasHeader('apiKey', 'Synthetic-at-key')
        && $request->data() === ['username' => 'sandbox', 'to' => '+260970000000', 'message' => 'Invoice paid', 'from' => 'DEKA']);
});

it('sends mNotify BMS SMS with its API key and sender ID', function () {
    makeActiveCompanySmsProvider($this->company, CompanySmsProviderType::MnotifyBms, [
        'api_key'   => 'Synthetic-mnotify-key',
        'sender_id' => 'DEKA',
    ]);
    Http::fake(['https://api.mnotify.com/*' => Http::response(['status' => 'success', 'code' => '2000', 'summary' => ['international_dropped' => 0]], 200)]);

    expect(app(CompanySms::class)->send($this->company->id, '+260970000000', 'Invoice paid'))->toBeTrue();

    Http::assertSent(fn ($request): bool => $request->url() === 'https://api.mnotify.com/api/sms/quick?key=Synthetic-mnotify-key'
        && $request->data() === ['recipient' => ['260970000000'], 'sender' => 'DEKA', 'message' => 'Invoice paid']);
});

it('records a company provider failure without calling MSG91 or exposing response data', function () {
    $provider = makeActiveCompanySmsProvider($this->company, CompanySmsProviderType::Twilio, [
        'account_sid' => 'AC'.str_repeat('c', 32),
        'auth_token'  => 'Synthetic-secret-token',
        'sender_id'   => '+12025550100',
    ]);
    Http::fake([
        'https://api.twilio.com/*' => Http::response(['error' => 'Synthetic-secret-token'], 401),
        'https://api.msg91.com/*'  => Http::response('must not be called', 200),
    ]);

    expect(app(CompanySms::class)->send($this->company->id, '+260970000000', 'Sensitive text'))->toBeFalse();

    $provider->refresh();
    expect($provider->last_failed_at)->not->toBeNull()
        ->and($provider->last_failure)->toBe('delivery-failed')
        ->and($provider->is_active)->toBeTrue();
    Http::assertNotSent(fn ($request): bool => str_contains($request->url(), 'api.msg91.com'));
});

it('encrypts provider options and omits them from model arrays', function () {
    $provider = makeActiveCompanySmsProvider($this->company, CompanySmsProviderType::Twilio, [
        'account_sid' => 'AC'.str_repeat('d', 32),
        'auth_token'  => 'Synthetic-secret-token',
        'sender_id'   => '+12025550100',
    ]);
    $stored = DB::table('support_company_sms_providers')->where('id', $provider->id)->value('options');

    expect($stored)->not->toContain('Synthetic-secret-token')
        ->and($provider->refresh()->options['auth_token'])->toBe('Synthetic-secret-token')
        ->and($provider->toArray())->not->toHaveKey('options');
});

it('allows only an active Super Admin to save, test or turn off a company SMS provider', function () {
    $clerk = SecurityHelper::authenticateWithPermissions(['view_any_support_company']);
    $data = companySmsTestData();

    expect(fn () => app(CompanySms::class)->saveAndTest($clerk, $this->company, $data))
        ->toThrow(ValidationException::class, __(CompanySms::LANG.'.sms.denied'))
        ->and(fn () => app(CompanySms::class)->turnOff($clerk, $this->company))
        ->toThrow(ValidationException::class, __(CompanySms::LANG.'.sms.denied'));

    $this->superAdmin->forceFill(['is_active' => false])->saveQuietly();
    expect(fn () => app(CompanySms::class)->saveAndTest($this->superAdmin, $this->company, $data))
        ->toThrow(ValidationException::class, __(CompanySms::LANG.'.sms.denied'));
    Http::assertNothingSent();
    expect(CompanySmsProvider::query()->count())->toBe(0);
});

it('leaves existing SMS settings unchanged when a provider test fails', function () {
    $provider = makeActiveCompanySmsProvider($this->company, CompanySmsProviderType::Twilio, [
        'account_sid' => 'AC'.str_repeat('e', 32),
        'auth_token'  => 'Synthetic-old-token',
        'sender_id'   => '+12025550100',
    ]);
    Http::fake(['https://api.twilio.com/*' => Http::response([], 401)]);
    $data = companySmsTestData(['sender_id' => '+12025550101']);

    expect(fn () => app(CompanySms::class)->saveAndTest($this->superAdmin, $this->company, $data))
        ->toThrow(ValidationException::class, __(CompanySms::LANG.'.sms.test-failed'));

    expect($provider->refresh()->options['sender_id'])->toBe('+12025550100')
        ->and($provider->last_failed_at)->toBeNull()
        ->and(CompanySmsProvider::query()->count())->toBe(1);
});

it('refuses non-E.164 numbers on a company provider with a clear message and sends nothing', function () {
    Http::fake();
    makeActiveCompanySmsProvider($this->company, CompanySmsProviderType::MnotifyBms, ['api_key' => 'Synthetic-key', 'sender_id' => 'CLIENT']);

    expect(fn () => CompanySms::normalizePhoneNumber('0970000000'))
        ->toThrow(ValidationException::class, __(CompanySms::LANG.'.sms.phone-invalid'))
        ->and(app(CompanySms::class)->send($this->company->id, '0970000000', 'test'))->toBeFalse();

    Http::assertNothingSent();
});

it('keeps sending numbers without a country code through MSG91, as before', function () {
    // Customer numbers are often stored as "0244 123 456"; MSG91 took them
    // before D16 and must keep taking them (review 2026-11-30).
    config(['services.msg91.auth_key' => 'Synthetic-msg91-key', 'services.msg91.sender_id' => 'AUREUS', 'services.msg91.route' => '4']);
    Http::fake(['https://api.msg91.com/*' => Http::response('accepted', 200)]);

    expect(app(CompanySms::class)->send($this->company->id, '0244 123 456', 'Payment received'))->toBeTrue()
        ->and(app(CompanySms::class)->send($this->company->id, 'not a number', 'Payment received'))->toBeFalse();

    Http::assertSent(fn ($request): bool => str_contains($request->url(), 'mobiles=0244123456'));
    Http::assertSentCount(1);
});

it('limits SMS provider test messages per Super Admin and company', function () {
    Http::fake(['https://api.twilio.com/*' => Http::response(['sid' => 'SM-test'], 201)]);
    $key = 'company-sms-test:'.$this->superAdmin->getKey().':'.$this->company->getKey();
    RateLimiter::clear($key);
    $service = app(CompanySms::class);

    $service->saveAndTest($this->superAdmin, $this->company, companySmsTestData());
    $service->saveAndTest($this->superAdmin, $this->company, companySmsTestData());
    $service->saveAndTest($this->superAdmin, $this->company, companySmsTestData());

    expect(fn () => $service->saveAndTest($this->superAdmin, $this->company, companySmsTestData()))
        ->toThrow(ValidationException::class, __(CompanySms::LANG.'.sms.rate-limited'));
});

it('provides every new email and SMS dialog string in all supported locales', function () {
    $keys = [
        'choose-section', 'email.section', 'email.manage', 'sms.section', 'sms.manage', 'sms.provider',
        'sms.providers.twilio', 'sms.providers.africas_talking', 'sms.providers.mnotify_bms', 'sms.account-sid',
        'sms.auth-token', 'sms.api-key', 'sms.sender-id', 'sms.username', 'sms.environment', 'sms.environment-live',
        'sms.environment-sandbox', 'sms.secret-help', 'sms.test-phone', 'sms.phone-help', 'sms.phone-invalid',
        'sms.required', 'sms.denied', 'sms.rate-limited', 'sms.test-body', 'sms.test-failed', 'sms.saved',
        'sms.turned-off', 'sms.turn-off', 'sms.turn-off-help', 'sms.state.none', 'sms.state.active', 'sms.state.inactive',
    ];

    foreach (['ar', 'en', 'es', 'fr', 'pt_BR', 'ru', 'sw'] as $locale) {
        foreach ($keys as $key) {
            expect(Lang::hasForLocale(CompanySms::LANG.'.'.$key, $locale))->toBeTrue("{$locale}: {$key}");
        }
    }
});
