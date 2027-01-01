<?php

namespace App\Providers;

use Illuminate\Auth\Events\Authenticated;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use RuntimeException;
use Sentry\Event as SentryEvent;
use Sentry\EventHint;
use Sentry\SentrySdk;
use Sentry\State\Scope;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Throwable;

use function Sentry\configureScope;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Authenticatable::class, User::class);

        // Every record key in this application is an integer id. Without this
        // pattern an address like /admin/invoices/overview reached PostgreSQL as
        // `id = 'overview'` on a bigint column and answered 500 (Sentry
        // DEKAERP-15) instead of 404. Set in register(), not boot(): the router
        // copies global patterns onto a route when the route is added, and the
        // panel routes are added while providers boot. If a resource ever uses
        // a non-numeric key (slug, UUID), widen this pattern rather than drop it.
        $this->app->booting(function (): void {
            Route::pattern('record', '[0-9]+');
        });
    }

    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        // Password-reset links take the configured APP_URL, never the request's
        // host (upstream #1980, UF-045c). A request sent with a forged Host or
        // X-Forwarded-Host header would otherwise mail a victim a reset link to
        // the attacker's site, carrying a valid token. Other links keep the
        // request's host, so cloud.dekaerp.com and any other domain keep working.
        URL::formatHostUsing(static function (string $root, ?RoutingRoute $route): string {
            if (! $route?->named('filament.*.auth.password-reset.reset')) {
                return $root;
            }

            $appUrl = rtrim((string) config('app.url'), '/');

            if (! in_array(parse_url($appUrl, PHP_URL_SCHEME), ['http', 'https'], true) || blank(parse_url($appUrl, PHP_URL_HOST))) {
                throw new RuntimeException('APP_URL must be an absolute http(s) URL to generate password reset links.');
            }

            return URL::formatRoot(URL::formatScheme(), $appUrl);
        });

        RateLimiter::for('login', function (Request $request) {
            // Keyed on what was typed, login or email: keyed on email alone, a
            // client sending only "login" shared one budget per address.
            return Limit::perMinute(5)->by(strtolower((string) ($request->input('login') ?? $request->input('email'))).'|'.$request->ip());
        });

        // Every plugin's routes/api.php is registered under this limiter - see
        // Systems365\PluginManager\PackageServiceProvider. Keyed on the Sanctum
        // token id so one client's integration cannot spend another's budget,
        // falling back to IP for the unauthenticated login route. Laravel does
        // not define an "api" limiter by default and nothing here defined one,
        // so until now "throttle:api" would have thrown rather than throttled.
        RateLimiter::for('api', function (Request $request) {
            $token = $request->user()?->currentAccessToken();

            return Limit::perMinute((int) config('api.rate_limit', 120))
                ->by($token?->id ? 'token:'.$token->id : 'ip:'.$request->ip());
        });

        $this->tagSentryWithTenantContext();

        $this->redactStopLinkTokensFromSentry();

        $this->refreshTenantDiskOnLogin();

        // A deploy must ask open pages to reload (Sentry DEKAERP-25,
        // 2026-12-05). Livewire compares this token on every request and
        // answers 419 "This page has expired" when it differs. Pinned to 'a',
        // a tab opened before a release kept posting outdated component data
        // and failed with PublicPropertyNotFoundException. The app version
        // changes with every release.
        config(['livewire.release_token' => (string) config('app.version')]);

        // No notification hook here (UF-042, 2026-12-12). Upstream moved
        // 'filament.notifications' to 'filament.claimed_notifications' on a
        // redirect, the key Filament up to 5.11 read after it. Filament 5.12
        // keeps notifications in a mailbox addressed by
        // 'filament.notifications.mailbox' and publishes them before a
        // redirect itself; pulling 'filament.notifications' deleted that
        // address, and every notification sent before a redirect was lost.
    }

    /**
     * Attach the tenant context to Sentry events.
     *
     * Data in this application is company-scoped across 87 models, so "which
     * company was this?" is the first question on any report. Without the tag
     * a stack trace cannot be tied to the records that produced it.
     *
     * Bound to Authenticated rather than resolved at report time: the scope is
     * populated during the normal request, so nothing has to touch the session
     * or database while an exception is already being handled.
     */
    /**
     * Discard the cached "public" disk once a user is authenticated.
     *
     * The tenant-s3 driver computes its object-key prefix when the disk is
     * resolved, and FilesystemManager caches the resolved disk for the rest of
     * the request. Something always resolves it before authentication runs -
     * guava/filament-icon-picker creates its icon directory during panel boot -
     * so the disk gets cached with the no-company "_system" prefix, and every
     * upload and every ->url() for the rest of that request inherits it.
     *
     * Forgetting it here forces one re-resolve after the user is known, this
     * time under companies/{id}. Cheap: the disk is rebuilt at most once per
     * request, and only when it had already been built too early.
     */
    protected function refreshTenantDiskOnLogin(): void
    {
        if (config('filesystems.disks.public.driver') !== 'tenant-s3') {
            return;
        }

        Event::listen(Authenticated::class, function (): void {
            Storage::forgetDisk('public');
        });
    }

    /**
     * Keep POD capture tokens out of Sentry.
     *
     * The token is the credential for a stop link (Logistics WP-5b) and it
     * travels in the URL path. `send_default_pii` governs cookies, the client IP
     * and the request body - not the URL - so any exception on that route would
     * send a live, usable token to a third party, where it sits in an issue for
     * as long as Sentry retains it.
     *
     * Registered after every provider has booted, because the Sentry client does
     * not exist until its own provider has run, and chained onto whatever
     * callback is already set rather than replacing it.
     */
    protected function redactStopLinkTokensFromSentry(): void
    {
        $this->app->booted(function (): void {
            $client = SentrySdk::getCurrentHub()->getClient();

            if (! $client) {
                return;
            }

            $options = $client->getOptions();
            $previous = $options->getBeforeSendCallback();

            $options->setBeforeSendCallback(function (SentryEvent $event, ?EventHint $hint = null) use ($previous): ?SentryEvent {
                $request = $event->getRequest();

                foreach (['url', 'query_string'] as $key) {
                    if (is_string($request[$key] ?? null)) {
                        $request[$key] = static::withoutStopLinkToken($request[$key]);
                    }
                }

                $event->setRequest($request);

                // The transaction is normally the route pattern, so it carries
                // no token - cleaned anyway, because it is set from the real
                // path in some code paths.
                if (is_string($transaction = $event->getTransaction())) {
                    $event->setTransaction(static::withoutStopLinkToken($transaction));
                }

                return $previous($event, $hint);
            });
        });
    }

    protected static function withoutStopLinkToken(string $value): string
    {
        return (string) preg_replace(
            '#(logistics/pod/)[A-Za-z0-9]{16,128}#',
            '$1[redacted]',
            $value,
        );
    }

    protected function tagSentryWithTenantContext(): void
    {
        Event::listen(Authenticated::class, function (Authenticated $event): void {
            if (! app()->bound('sentry')) {
                return;
            }

            try {
                $context = app(CompanyContext::class);

                configureScope(function (Scope $scope) use ($event, $context): void {
                    // Identifier only. Request payloads here carry customer,
                    // partner and invoice data, so no email or name is sent.
                    $scope->setUser(['id' => $event->user->getAuthIdentifier()]);

                    $scope->setTag('company.current', (string) ($context->currentId() ?? 'none'));
                    $scope->setTag('company.active_count', (string) count($context->activeIds()));
                    $scope->setTag('company.bypassed', $context->bypassed() ? 'true' : 'false');
                });
            } catch (Throwable) {
                // Tagging is diagnostic. It must never fail a request, and must
                // never replace the error it was meant to describe.
            }
        });
    }
}
