<?php

namespace Systems365\Support\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Systems365\Support\Contracts\SmsDriver;
use Systems365\Support\Enums\CompanySmsProviderType;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\CompanySmsProvider;
use Systems365\Support\Services\SmsDrivers\AfricasTalkingSmsDriver;
use Systems365\Support\Services\SmsDrivers\MnotifyBmsSmsDriver;
use Systems365\Support\Services\SmsDrivers\Msg91SmsDriver;
use Systems365\Support\Services\SmsDrivers\TwilioSmsDriver;
use Throwable;

/** Resolves SMS by the business record's company and safely contains transport failures. */
class CompanySms
{
    public const LANG = 'support::filament/company-mail-server';

    public static function provider(?int $companyId): ?CompanySmsProvider
    {
        if (! $companyId) {
            return null;
        }

        return CompanySmsProvider::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Send one message through the record company's active provider, or MSG91
     * when no company provider is active. Invalid legacy phone data and
     * provider failures return false so a payment or other business action
     * that triggered the notification is not rolled back.
     */
    public function send(?int $companyId, string $to, string $message): bool
    {
        try {
            $provider = static::provider($companyId);
        } catch (Throwable) {
            report(new RuntimeException('Company SMS settings could not be loaded.'));

            return false;
        }

        // A company's own provider needs E.164. DEKA's MSG91 keeps taking the
        // numbers as stored (e.g. "0244 123 456"), as it did before D16:
        // requiring "+" there silently stopped payment SMS to every customer
        // whose number has no country code (review 2026-11-30).
        if ($provider) {
            try {
                $number = static::normalizePhoneNumber($to);
            } catch (ValidationException) {
                return false;
            }
        } else {
            $number = (string) preg_replace('/[\s().-]/', '', trim($to));

            if (! preg_match('/^\+?\d{6,15}$/', $number)) {
                return false;
            }
        }

        $providerType = $provider ? CompanySmsProviderType::tryFrom($provider->provider) : null;

        if ($provider && ! $providerType) {
            $this->recordCompanyFailure($provider);

            return false;
        }

        try {
            $driver = $providerType ? $this->driver($providerType) : app(Msg91SmsDriver::class);
            $options = $provider?->options ?? [];
            $sent = $driver->send($options, $number, $message);
        } catch (Throwable) {
            $sent = false;
        }

        if ($sent) {
            return true;
        }

        if ($provider) {
            $this->recordCompanyFailure($provider);
        } else {
            // Keep the legacy MSG91 failure visible without recipient, body or response data.
            Log::warning('MSG91 SMS delivery failed.');
        }

        return false;
    }

    /**
     * Validate a public E.164 number and normalize common display separators.
     */
    public static function normalizePhoneNumber(string $phone): string
    {
        $normalized = preg_replace('/[\s().-]/', '', trim($phone));

        if (! is_string($normalized) || ! preg_match('/^\+[1-9]\d{7,14}$/', $normalized)) {
            throw ValidationException::withMessages(['test_phone' => __(self::LANG.'.sms.phone-invalid')]);
        }

        return $normalized;
    }

    public static function mayManage(mixed $actor): bool
    {
        return CompanyMailer::mayManage($actor);
    }

    /**
     * Test the candidate credentials before saving. Secrets stay blank in the
     * form, and blank secret fields retain values only for the same provider.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveAndTest(mixed $actor, Company $company, array $data): CompanySmsProvider
    {
        if (! static::mayManage($actor)) {
            throw ValidationException::withMessages(['provider' => __(self::LANG.'.sms.denied')]);
        }

        $data = Validator::make($data, [
            'provider'    => ['required', Rule::enum(CompanySmsProviderType::class)],
            'account_sid' => ['nullable', 'string', 'max:255'],
            'auth_token'  => ['nullable', 'string', 'max:255'],
            'api_key'     => ['nullable', 'string', 'max:255'],
            'username'    => ['nullable', 'string', 'max:255'],
            'sender_id'   => ['nullable', 'string', 'max:100'],
            'environment' => ['nullable', Rule::in(['live', 'sandbox'])],
            'test_phone'  => ['required', 'string', 'max:32'],
        ])->validate();

        $phone = static::normalizePhoneNumber($data['test_phone']);
        $providerType = CompanySmsProviderType::from($data['provider']);
        $existing = CompanySmsProvider::query()->where('company_id', $company->getKey())->first();
        $oldOptions = $existing?->provider === $providerType->value ? ($existing->options ?? []) : [];
        $options = $this->optionsFor($providerType, $data, $oldOptions);

        $required = match ($providerType) {
            CompanySmsProviderType::Twilio         => ['account_sid', 'auth_token', 'sender_id'],
            CompanySmsProviderType::AfricasTalking => ['api_key', 'username'],
            CompanySmsProviderType::MnotifyBms     => ['api_key', 'sender_id'],
        };

        foreach ($required as $key) {
            if (blank($options[$key] ?? null)) {
                throw ValidationException::withMessages([$key => __(self::LANG.'.sms.required')]);
            }
        }

        $key = 'company-sms-test:'.$actor->getKey().':'.$company->getKey();
        if (! RateLimiter::attempt($key, 3, fn (): bool => true, 60)) {
            throw ValidationException::withMessages(['test_phone' => __(self::LANG.'.sms.rate-limited')]);
        }

        try {
            $sent = $this->driver($providerType)->send($options, $phone, __(self::LANG.'.sms.test-body', ['company' => $company->name]));
        } catch (Throwable) {
            $sent = false;
        }

        if (! $sent) {
            // A failed test must leave both a prior active provider and an empty setup unchanged.
            throw ValidationException::withMessages(['test_phone' => __(self::LANG.'.sms.test-failed')]);
        }

        $provider = $existing ?? new CompanySmsProvider;
        $provider->forceFill([
            'company_id'     => $company->getKey(),
            'provider'       => $providerType->value,
            'options'        => $options,
            'is_active'      => true,
            'verified_at'    => now(),
            'last_failed_at' => null,
            'last_failure'   => null,
            'updated_by'     => $actor->getKey(),
        ])->save();

        return $provider;
    }

    public function turnOff(mixed $actor, Company $company): void
    {
        if (! static::mayManage($actor)) {
            throw ValidationException::withMessages(['provider' => __(self::LANG.'.sms.denied')]);
        }

        CompanySmsProvider::query()->where('company_id', $company->getKey())->update([
            'is_active'  => false,
            'updated_by' => $actor->getKey(),
            'updated_at' => now(),
        ]);
    }

    protected function driver(CompanySmsProviderType $provider): SmsDriver
    {
        return match ($provider) {
            CompanySmsProviderType::Twilio         => app(TwilioSmsDriver::class),
            CompanySmsProviderType::AfricasTalking => app(AfricasTalkingSmsDriver::class),
            CompanySmsProviderType::MnotifyBms     => app(MnotifyBmsSmsDriver::class),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $oldOptions
     * @return array<string, string>
     */
    protected function optionsFor(CompanySmsProviderType $provider, array $data, array $oldOptions): array
    {
        $keys = match ($provider) {
            CompanySmsProviderType::Twilio         => ['account_sid', 'auth_token', 'sender_id'],
            CompanySmsProviderType::AfricasTalking => ['api_key', 'username', 'sender_id', 'environment'],
            CompanySmsProviderType::MnotifyBms     => ['api_key', 'sender_id'],
        };

        $options = [];
        foreach ($keys as $key) {
            $value = $data[$key] ?? null;
            $options[$key] = filled($value) ? (string) $value : (string) ($oldOptions[$key] ?? '');
        }

        if ($provider === CompanySmsProviderType::AfricasTalking && blank($options['environment'])) {
            $options['environment'] = 'live';
        }

        return array_filter($options, fn (string $value): bool => $value !== '');
    }

    protected function recordCompanyFailure(CompanySmsProvider $provider): void
    {
        try {
            $provider->forceFill([
                'last_failed_at' => now(),
                'last_failure'   => 'delivery-failed',
            ])->save();
        } catch (Throwable) {
            // The notification must not interrupt the business action on failure-recording errors.
        }

        report(new RuntimeException('A company SMS provider failed to deliver a message.'));
    }
}
