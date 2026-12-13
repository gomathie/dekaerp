<?php

use App\Http\Middleware\EnforceApiTokenAbilities;
use App\Http\Middleware\SetLocale;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Livewire\Exceptions\LivewireReleaseTokenMismatchException;
use Livewire\Features\SupportFileUploads\MissingFileUploadsTraitException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Sentry\Laravel\Integration;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Systems365\Account\Exceptions\MissingJournalException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            SetLocale::class,
        ]);

        // Applied to every plugin's routes/api.php - see
        // Systems365\PluginManager\PackageServiceProvider. Aliased rather than
        // referenced by class so the plugin loader stays decoupled from app/.
        $middleware->alias([
            'api.abilities' => EnforceApiTokenAbilities::class,
        ]);

        $trustedProxies = array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))));

        if (! empty($trustedProxies)) {
            $middleware->trustProxies(at: $trustedProxies);
        }
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Reports exceptions to Sentry, including the ones the application
        // reports() on purpose. Inert until SENTRY_LARAVEL_DSN is set, which is
        // why the test suite blanks it in phpunit.xml: a developer's .env holds
        // the real DSN, so without that line every `php artisan test` run sent
        // test-only failures to the production project (Sentry issues 155782383
        // and 149361620). Reporting is separate from the render() callbacks
        // below - those still shape the client response.
        Integration::handles($exceptions);

        // Livewire refuses a request that tries to write a #[Locked] property,
        // and anyone can send one - including on the login page, before
        // authenticating. Left alone it answers 500 and reports, so a single
        // probe becomes a Sentry issue (151536596) and can be repeated without
        // limit. It is a bad request, not a server fault: answer 400 and do not
        // report it.
        $exceptions->dontReport([CannotUpdateLockedPropertyException::class]);

        $exceptions->render(function (CannotUpdateLockedPropertyException $e) {
            return response()->json(['message' => 'This update is not allowed.'], 400);
        });

        // The same kind of probe: a `_startUpload` call sent to a component
        // that takes no files (DEKAERP-2P, Filament's notifications pop-up,
        // present on every page including the login page). No DEKA screen
        // sends it; Livewire refuses it before anything is stored. Answer 400
        // and do not report it (user, 2026-12-13: "not us, a probe").
        $exceptions->dontReport([MissingFileUploadsTraitException::class]);

        $exceptions->render(function (MissingFileUploadsTraitException $e) {
            return response()->json(['message' => 'This update is not allowed.'], 400);
        });

        // A page left open across a deploy is refused by Livewire with 419
        // (release token, DEKAERP-25). The header tells the page's own script
        // (support::app-update) that this 419 means "DEKA was updated", so it
        // shows a reload notice instead of "This page has expired". An expired
        // session or CSRF token is also 419 and carries no header, so it keeps
        // Livewire's dialog. Not reported: HttpExceptions are not.
        $exceptions->render(function (LivewireReleaseTokenMismatchException $e) {
            return response()->json(['message' => 'DEKA was updated. Reload the page.'], 419, ['X-Deka-Updated' => '1']);
        });

        $exceptions->render(function (MissingJournalException $e, $request) {
            if ($request->is('api/*', 'admin/api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 422);
            }

            Notification::make()
                ->title(__('accounts::system.move.no-journal-found-title'))
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();

            return back();
        });

        $exceptions->render(function (ValidationException $e, $request) {
            if ($request->is('api/*', 'admin/api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors'  => $e->errors(),
                ], 422);
            }
        });

        $exceptions->render(function (AuthenticationException $e, $request) {
            if ($request->is('api/*', 'admin/api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                ], 401);
            }
        });

        $exceptions->render(function (AuthorizationException $e, $request) {
            if ($request->is('api/*', 'admin/api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'This action is unauthorized.',
                ], 403);
            }
        });

        $exceptions->render(function (AccessDeniedHttpException $e, $request) {
            if ($request->is('api/*', 'admin/api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'This action is unauthorized.',
                ], 403);
            }
        });

        // A signed-in user who opens an admin page they or their company may
        // not use (a module the company is not entitled to, a missing
        // permission, a link that only answers POST) lands on the dashboard
        // with a notice instead of a bare 403/405 page (user, 2026-11-20).
        // Access is still refused: this only changes where the refusal is
        // shown. Never for the dashboard itself, or a refused dashboard would
        // redirect to itself forever, and never for API or Livewire calls.
        // Widened 2026-12-03 (user): a 404 under /admin too. Notifications
        // keep the link to their record, so "View" on a record deleted since,
        // or in another company, showed a bare 404 with no way back. The
        // notice names neither case, so it tells nothing about another
        // company's records.
        $sendHome = function ($request, string $notice = 'support::exceptions.page-not-available') {
            if (! $request->isMethod('GET') || $request->expectsJson() || ! $request->is('admin', 'admin/*') || $request->is('admin/api/*')) {
                return null;
            }

            if (! auth('web')->check()) {
                return null;
            }

            $home = url('admin');

            if (rtrim($request->url(), '/') === rtrim($home, '/')) {
                return null;
            }

            Notification::make()
                ->title(__($notice))
                ->warning()
                ->send();

            // A plain RedirectResponse, never redirect(): a Filament page that
            // refuses in mount() leaves Livewire's own redirector bound (its
            // dehydrate never runs), whose to() returns itself rather than a
            // response, and the typed panel middleware then 500s on it.
            return new RedirectResponse($home);
        };

        $exceptions->render(function (AuthorizationException $e, $request) use ($sendHome) {
            return $sendHome($request);
        });

        $exceptions->render(function (HttpExceptionInterface $e, $request) use ($sendHome) {
            return match ($e->getStatusCode()) {
                403, 405 => $sendHome($request),
                404      => $sendHome($request, 'support::exceptions.record-not-available'),
                default  => null,
            };
        });

        $exceptions->render(function (ModelNotFoundException $e, $request) {
            if ($request->is('api/*', 'admin/api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Resource not found.',
                ], 404);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, $request) {
            if ($request->is('api/*', 'admin/api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'The requested resource was not found.',
                ], 404);
            }
        });

        $exceptions->render(function (Throwable $e, $request) {
            if ($request->is('api/*', 'admin/api/*') || $request->expectsJson()) {
                $statusCode = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;

                if ($statusCode === 500) {
                    return response()->json([
                        'message' => app()->environment('production')
                            ? 'Server error occurred.'
                            : $e->getMessage(),
                        'exception' => app()->environment('production') ? null : get_class($e),
                        'file'      => app()->environment('production') ? null : $e->getFile(),
                        'line'      => app()->environment('production') ? null : $e->getLine(),
                    ], 500);
                }
            }
        });
    })->create();
