<?php

namespace Systems365\Fleet\Services\Telematics;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Systems365\Fleet\Contracts\TelematicsDriver;
use Systems365\Fleet\Exceptions\TelematicsException;
use Systems365\Fleet\Models\CompanySetting;

/**
 * What every GPS driver shares: the checked address, the HTTP client and the
 * session-token cache.
 *
 * Tokens (PILOT v3, ProTrack365, Wialon) are kept in the cache encrypted,
 * under a key made from the platform, the address and the account, never
 * the token itself. They are renewed by one request at a time under a lock:
 * ProTrack365 cancels the old token whenever a new one is made, so two
 * workers renewing at once would sign each other out (Fleet plan §5).
 */
abstract class HttpDriver implements TelematicsDriver
{
    protected const TIMEOUT_SECONDS = 20;

    protected const LOCK_SECONDS = 30;

    public function __construct(protected CompanySetting $settings) {}

    protected function baseUrl(): string
    {
        return TelematicsAddress::baseUrl($this->settings);
    }

    protected function http(): PendingRequest
    {
        return Http::timeout(static::TIMEOUT_SECONDS)->acceptJson();
    }

    /**
     * Runs one request and turns a network failure into a safe message: a
     * ConnectionException's text names the address and may carry the query
     * string, which holds a token or a signature on some platforms.
     */
    protected function send(Closure $request): Response
    {
        try {
            return $request();
        } catch (ConnectionException) {
            throw TelematicsException::because(TelematicsException::UNREACHABLE);
        }
    }

    /**
     * The cached token, or a new one from $signIn under the lock.
     *
     * @param  Closure(): array{0: string, 1: int}  $signIn  token and lifetime in seconds
     */
    protected function token(Closure $signIn): string
    {
        return $this->cachedToken() ?? $this->renewToken(null, $signIn);
    }

    /**
     * A new token, unless another worker already replaced the one that
     * failed ($stale) while this one waited for the lock: then that one is
     * used, and the account is signed in once, not twice.
     *
     * @param  Closure(): array{0: string, 1: int}  $signIn
     */
    protected function renewToken(?string $stale, Closure $signIn): string
    {
        return Cache::lock($this->tokenKey().':lock', static::LOCK_SECONDS)->block(static::LOCK_SECONDS, function () use ($stale, $signIn): string {
            $current = $this->cachedToken();

            if ($current !== null && $current !== $stale) {
                return $current;
            }

            [$token, $lifetime] = $signIn();

            // Renewed a minute early, so a token is not used as it expires.
            Cache::put($this->tokenKey(), Crypt::encryptString($token), max(60, $lifetime - 60));

            return $token;
        });
    }

    protected function cachedToken(): ?string
    {
        $stored = Cache::get($this->tokenKey());

        if (! is_string($stored)) {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            return null;
        }
    }

    public function forgetToken(): void
    {
        Cache::forget($this->tokenKey());
    }

    /**
     * Per platform, address and account; per company too, except where the
     * platform shares one token per account (ProTrack family, see there).
     */
    protected function tokenKey(): string
    {
        return 'fleet:gps-token:'.hash('sha256', implode('|', [
            $this->settings->telematics_provider?->value,
            $this->baseUrl(),
            (string) $this->settings->telematics_username,
            $this->sharesTokenAcrossCompanies() ? '' : (string) $this->settings->company_id,
        ]));
    }

    protected function sharesTokenAcrossCompanies(): bool
    {
        return false;
    }

    protected static function timestamp(mixed $value): ?CarbonInterface
    {
        if (is_numeric($value) && (int) $value > 0) {
            return CarbonImmutable::createFromTimestamp((int) $value);
        }

        if (is_string($value) && $value !== '') {
            try {
                return CarbonImmutable::parse($value);
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * A coordinate pair, or null for (0, 0): platforms send zeros for a
     * device that has not reported yet.
     *
     * @return array{0: float, 1: float}|null
     */
    protected static function coordinates(mixed $latitude, mixed $longitude): ?array
    {
        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        $lat = (float) $latitude;
        $lng = (float) $longitude;

        if (($lat === 0.0 && $lng === 0.0) || abs($lat) > 90 || abs($lng) > 180) {
            return null;
        }

        return [$lat, $lng];
    }

    protected static function text(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
