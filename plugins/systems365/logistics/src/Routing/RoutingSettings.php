<?php

namespace Systems365\Logistics\Routing;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Systems365\Logistics\Enums\RoutingSource;
use Systems365\Logistics\Exceptions\RoutingRefused;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Support\Services\CompanyMailer;
use Systems365\Support\Services\PlatformIntegrations;

/**
 * Which routing provider a company uses, and the one rule for a map server
 * address (WP-18, D18).
 *
 * The provider is a name plus an options bag on the company's own settings
 * row (never the default-company fallback store). The OSRM address is the
 * company's own, else the platform's (LOGISTICS_OSRM_URL); with neither, the
 * company is on manual distances. Geoapify works the same way with an API
 * key (own, else LOGISTICS_GEOAPIFY_KEY); the company's own key is kept
 * encrypted inside routing_options and never sent back to the browser.
 */
class RoutingSettings
{
    /**
     * The public OSRM demo server: its usage policy forbids production
     * traffic (D18). Refused outside local and testing environments.
     */
    public const DEMO_HOSTS = ['router.project-osrm.org'];

    /**
     * DEKA's own Geoapify key on Settings › Integrations (owner, 2026-12-16).
     */
    public const GEOAPIFY_INTEGRATION = 'geoapify';

    public static function sourceFor(int $companyId): RoutingSource
    {
        $setting = CompanySetting::forCompany($companyId);

        if ($setting->routing_provider === RoutingSource::OSRM && static::osrmUrl($companyId) !== null) {
            return RoutingSource::OSRM;
        }

        if ($setting->routing_provider === RoutingSource::GEOAPIFY && static::geoapifyKey($companyId) !== null) {
            return RoutingSource::GEOAPIFY;
        }

        return RoutingSource::MANUAL;
    }

    public static function providerFor(int $companyId): RoutingProvider
    {
        return match (static::sourceFor($companyId)) {
            RoutingSource::OSRM     => new OsrmRoutingProvider((string) static::osrmUrl($companyId)),
            RoutingSource::GEOAPIFY => new GeoapifyRoutingProvider((string) static::geoapifyKey($companyId), static::geoapifyMode($companyId)),
            RoutingSource::MANUAL   => new ManualRoutingProvider,
        };
    }

    /**
     * The company's own Geoapify key, else the platform's, else null.
     */
    public static function geoapifyKey(int $companyId): ?string
    {
        $own = static::decryptKey(CompanySetting::forCompany($companyId)->routing_options['api_key'] ?? null);

        return $own ?? static::platformGeoapifyKey();
    }

    /**
     * DEKA's own key: the one a Super Admin saved on Settings › Integrations,
     * else LOGISTICS_GEOAPIFY_KEY. The saved key wins so it can be replaced
     * without a deploy; the environment stays as a fallback until it is
     * moved over.
     */
    public static function platformGeoapifyKey(): ?string
    {
        $key = PlatformIntegrations::secret(static::GEOAPIFY_INTEGRATION, 'api_key')
            ?? (string) config('logistics.routing.geoapify_key', '');

        return $key === '' ? null : $key;
    }

    /**
     * Where DEKA's key comes from, for the Integrations page: saved,
     * environment, or null for none.
     */
    public static function platformGeoapifySource(): ?string
    {
        if (PlatformIntegrations::secret(static::GEOAPIFY_INTEGRATION, 'api_key') !== null) {
            return 'saved';
        }

        return filled(config('logistics.routing.geoapify_key')) ? 'environment' : null;
    }

    public static function geoapifyMode(int $companyId): string
    {
        $mode = (string) (CompanySetting::forCompany($companyId)->routing_options['mode'] ?? '');

        return in_array($mode, GeoapifyRoutingProvider::MODES, true) ? $mode : 'drive';
    }

    /**
     * A stored key that no longer decrypts (APP_KEY rotated) counts as none,
     * so the company falls back to hand planning instead of failing a page.
     */
    public static function decryptKey(mixed $stored): ?string
    {
        if (! is_string($stored) || $stored === '') {
            return null;
        }

        try {
            $key = Crypt::decryptString($stored);
        } catch (DecryptException) {
            return null;
        }

        return $key === '' ? null : $key;
    }

    public static function osrmUrl(int $companyId): ?string
    {
        $own = CompanySetting::forCompany($companyId)->routing_options['base_url'] ?? null;

        $url = filled($own) ? (string) $own : (string) config('logistics.routing.osrm_url', '');

        return $url === '' ? null : rtrim($url, '/');
    }

    /**
     * Refuses an address the server must not call (SSRF): anything but
     * HTTPS, a host that resolves to a private, reserved or local address,
     * credentials in the address, and the public demo server in production.
     * Asked when the address is saved and again before every request,
     * because a name can point somewhere else by then.
     */
    public static function assertUsableUrl(string $url): void
    {
        $parts = parse_url($url);

        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || blank($parts['host'] ?? null)) {
            throw RoutingRefused::because('url-not-https');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw RoutingRefused::because('url-has-credentials');
        }

        $host = strtolower(trim((string) $parts['host'], '[]'));

        if (in_array($host, self::DEMO_HOSTS, true) && ! app()->environment(['local', 'testing'])) {
            throw RoutingRefused::because('url-demo-server');
        }

        if (! CompanyMailer::isPublicHost($host)) {
            throw RoutingRefused::because('url-not-public');
        }
    }
}
