<?php

namespace Systems365\Fleet\Services\Telematics;

use Systems365\Fleet\Enums\TelematicsProvider;
use Systems365\Fleet\Exceptions\TelematicsException;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Support\Services\CompanyMailer;

/**
 * Where a company's GPS calls go, the one rule (Fleet plan §5, Security).
 *
 * The settings form would otherwise be a way to make DEKA call an address of
 * an attacker's choosing (server-side request forgery), with a company's
 * credentials attached. So:
 *  - Wialon, ProTrack365 and iTrackCare have a fixed address; nothing typed
 *    is used.
 *  - PILOT v3 takes the host of the link the company signs in with, and only
 *    one of PILOT's own servers (owner, 2026-12-14).
 *  - PILOT v2 keeps the server typed before T1, so existing companies keep
 *    working; it is checked for a public host when saved (DNS) and for a
 *    literal private address on every call.
 *  - HTTPS always, except plain HTTP for the ProTrack family when the
 *    company switched it on knowingly (TQ5).
 */
class TelematicsAddress
{
    /**
     * PILOT's servers (owner, 2026-12-14): the two domains and their
     * blade., ksa., global. and boooch. (sandbox) hosts.
     */
    public const PILOT_DOMAINS = ['pilot-gps.africa', 'pilot-gps.com'];

    public const PILOT_SUBDOMAINS = ['blade', 'ksa', 'global', 'boooch'];

    /**
     * The scheme and host every call of this company's driver goes to, e.g.
     * "https://pilot-gps.africa". Refused before any request is made.
     *
     * @throws TelematicsException
     */
    public static function baseUrl(CompanySetting $settings): string
    {
        $provider = $settings->telematics_provider;

        if (! $provider instanceof TelematicsProvider) {
            throw TelematicsException::because(TelematicsException::NOT_CONFIGURED);
        }

        if ($fixed = $provider->fixedHost()) {
            $scheme = $provider->mayUsePlainHttp() && static::allowsPlainHttp($settings) ? 'http' : 'https';

            return $scheme.'://'.$fixed;
        }

        $parts = parse_url(trim((string) $settings->telematics_server));
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if ($scheme !== 'https' || $host === '' || isset($parts['user']) || isset($parts['pass']) || ! static::isAllowedLiteral($host)) {
            throw TelematicsException::because(TelematicsException::ADDRESS_REFUSED);
        }

        if (static::pilotVersion($settings) === 'v3' && ! static::isPilotHost($host)) {
            throw TelematicsException::because(TelematicsException::ADDRESS_REFUSED);
        }

        $port = isset($parts['port']) ? ':'.(int) $parts['port'] : '';

        // v3 is the host of the sign-in link; v2 keeps the path typed before
        // T1 (it was used as typed), letters and slashes only.
        $path = static::pilotVersion($settings) === 'v2' ? rtrim((string) ($parts['path'] ?? ''), '/') : '';

        if (! preg_match('#^[A-Za-z0-9/._-]*$#', $path)) {
            throw TelematicsException::because(TelematicsException::ADDRESS_REFUSED);
        }

        return 'https://'.$host.$port.$path;
    }

    /**
     * The check made when the settings are saved: the per-call rules, plus a
     * DNS look-up for the one address a company types freely (PILOT v2), so
     * a public-looking name that points inside our network is refused too.
     *
     * @throws TelematicsException
     */
    public static function assertSafeToSave(CompanySetting $settings): void
    {
        $base = static::baseUrl($settings);

        if ($settings->telematics_provider === TelematicsProvider::PILOT && static::pilotVersion($settings) === 'v2'
            && ! CompanyMailer::isPublicHost((string) parse_url($base, PHP_URL_HOST))) {
            throw TelematicsException::because(TelematicsException::ADDRESS_REFUSED);
        }
    }

    public static function pilotVersion(CompanySetting $settings): string
    {
        // A missing value is v2, so every company set up before T2 keeps
        // working exactly as it did (TQ8: v2 stays the default).
        return ($settings->telematics_options['api_version'] ?? 'v2') === 'v3' ? 'v3' : 'v2';
    }

    public static function allowsPlainHttp(CompanySetting $settings): bool
    {
        return (bool) ($settings->telematics_options['allow_http'] ?? false);
    }

    public static function isPilotHost(string $host): bool
    {
        foreach (static::PILOT_DOMAINS as $domain) {
            if ($host === $domain) {
                return true;
            }

            foreach (static::PILOT_SUBDOMAINS as $sub) {
                if ($host === $sub.'.'.$domain) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * No DNS here (every call): refuse what is private on its face.
     */
    protected static function isAllowedLiteral(string $host): bool
    {
        $host = trim($host, '[]');

        if (in_array($host, ['localhost', 'localhost.localdomain'], true) || str_ends_with($host, '.localhost') || str_ends_with($host, '.internal') || str_ends_with($host, '.local')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return (bool) filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }

        // Only letters, digits, dots and dashes: no tricks with other forms
        // of an address (decimal or octal IPs are digits and dots, and
        // filter_var above has already refused those it reads as private).
        return (bool) preg_match('/^[a-z0-9.-]+$/', $host) && ! preg_match('/^[0-9.]+$/', $host);
    }
}
