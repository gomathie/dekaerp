<?php

namespace Systems365\Support\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Systems365\Support\Models\PlatformIntegration;

/**
 * Every rule for DEKA-wide integration secrets (Settings › Integrations,
 * owner 2026-12-16).
 *
 * Only an active Super Admin manages them, checked here and not only on the
 * page: Gate::before lets a Super Admin skip policies, and a Livewire call
 * can be forged, so the service is the boundary. A Multi-Company Admin is
 * refused: these keys serve every client company.
 *
 * Secrets are stored encrypted with APP_KEY and read back only by code
 * (secret()), never by a screen. A secret that no longer decrypts (APP_KEY
 * rotated) reads as none, so callers fall back instead of failing a page.
 * The module that owns a service tests the key before calling save().
 */
class PlatformIntegrations
{
    public static function mayManage(?Authenticatable $user): bool
    {
        return $user !== null
            && (bool) ($user->is_active ?? false)
            && method_exists($user, 'isSuperAdmin')
            && $user->isSuperAdmin();
    }

    public static function secret(string $name, string $field): ?string
    {
        $stored = PlatformIntegration::query()->where('name', $name)->value('secrets');

        if (! is_string($stored) || $stored === '') {
            return null;
        }

        try {
            $secrets = json_decode(Crypt::decryptString($stored), true);
        } catch (DecryptException) {
            return null;
        }

        $value = is_array($secrets) ? ($secrets[$field] ?? null) : null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    public static function find(string $name): ?PlatformIntegration
    {
        return PlatformIntegration::query()->where('name', $name)->first();
    }

    /**
     * @param  array<string, string>  $secrets
     * @param  array<string, mixed>  $options
     */
    public static function save(string $name, array $secrets, array $options, ?Authenticatable $actor): PlatformIntegration
    {
        static::assertMayManage($actor);

        $integration = static::find($name) ?? (new PlatformIntegration)->forceFill(['name' => $name]);

        $integration->forceFill([
            'secrets'       => Crypt::encryptString((string) json_encode($secrets)),
            'options'       => $options,
            'tested_at'     => now(),
            'updated_by_id' => $actor->getAuthIdentifier(),
        ])->save();

        return $integration;
    }

    public static function forget(string $name, ?Authenticatable $actor): void
    {
        static::assertMayManage($actor);

        PlatformIntegration::query()->where('name', $name)->delete();
    }

    protected static function assertMayManage(?Authenticatable $actor): void
    {
        if (! static::mayManage($actor)) {
            throw ValidationException::withMessages([
                'integration' => __('support::filament/clusters/integrations.errors.not-allowed'),
            ]);
        }
    }
}
