<?php

namespace Systems365\Logistics\Routing;

use Systems365\Logistics\Enums\RoutingSource;
use Systems365\Logistics\Exceptions\RoutingRefused;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Support\Services\CompanyMailer;

/**
 * Which routing provider a company uses, and the one rule for a map server
 * address (WP-18, D18).
 *
 * The provider is a name plus an options bag on the company's own settings
 * row (never the default-company fallback store). The OSRM address is the
 * company's own, else the platform's (LOGISTICS_OSRM_URL); with neither, the
 * company is on manual distances.
 */
class RoutingSettings
{
    /**
     * The public OSRM demo server: its usage policy forbids production
     * traffic (D18). Refused outside local and testing environments.
     */
    public const DEMO_HOSTS = ['router.project-osrm.org'];

    public static function sourceFor(int $companyId): RoutingSource
    {
        $setting = CompanySetting::forCompany($companyId);

        if ($setting->routing_provider === RoutingSource::OSRM && static::osrmUrl($companyId) !== null) {
            return RoutingSource::OSRM;
        }

        return RoutingSource::MANUAL;
    }

    public static function providerFor(int $companyId): RoutingProvider
    {
        return match (static::sourceFor($companyId)) {
            RoutingSource::OSRM   => new OsrmRoutingProvider((string) static::osrmUrl($companyId)),
            RoutingSource::MANUAL => new ManualRoutingProvider,
        };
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
