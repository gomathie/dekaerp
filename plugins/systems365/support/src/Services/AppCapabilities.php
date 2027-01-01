<?php

namespace Systems365\Support\Services;

use Closure;
use RuntimeException;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Systems365\Security\Models\User;
use Throwable;

/**
 * What the mobile app may show a person in one company (`GET /me`, mobile
 * plan MA-A3, 2026-12-18). Every flag is decided by the module that owns
 * the rule, through its existing policy, permission and module switch:
 * each module registers its own closure here, so support never names a
 * module and no screen rule is written a second time.
 *
 * Each closure runs inside `CompanyContext::runFor()` for that company, so
 * a plain `$user->can()` answers for that company only (TenantRoleResolver
 * reads the forced company), the same way the web answers it after a
 * company switch. Membership is the caller's job: `/me` only asks about
 * companies the person is a member of.
 *
 * A flag nobody registered is false: a module that is not installed offers
 * nothing. A closure that throws is reported (class name only, never the
 * message, which can carry a name) and read as false: fail closed, and one
 * broken module cannot take `/me` down for everyone.
 */
final class AppCapabilities
{
    /**
     * The flags the app reads, in the order they are returned (contract
     * agreed with the app, 2026-12-18). Every flag is always sent; one that
     * no module registered is false and hides that area in the app. `push`
     * is registered by Security (2026-12-31): the server can send (FCM
     * configured) and this person has a phone registered for the company.
     * `driver` is registered by Logistics
     * (DriverAccess, 2026-12-23): the person is an active driver of that
     * company through their own employee record. `approvals` is
     * true when any registered approval type passes.
     */
    public const FLAGS = [
        'owner_home',
        'approvals',
        'push',
        'driver',
        'accounting',
        'payments',
        'expenses',
        'inventory',
        'transfers',
        'stock_count',
        'manufacturing',
        'quality_check',
        'procedures',
        // Water factory gate flow (plan 13 GF-7, GF-11): a flag missing
        // from this list is never sent, even when its plugin registers it.
        'gate_collections_for_others',
        'day_close',
        'differences',
        // Gate duties (2026-12-22, app agent: the screens never showed on
        // the real server without them; names from plan 13 §8).
        'gate_sale',
        'gate_loading',
        'invoice_waiting',
        'gate_collections',
        'handover',
        'materials',
        'bagger_register',
        // Vehicle bookings on the phone (TRACE365, 2026-12-22), registered
        // by Fleet.
        'fleet_booking',
        'fleet_booking_review',
    ];

    /** Approval types; `approvals` is true when the person may decide any of them. */
    public const APPROVALS = [
        'vehicle_booking',
        'expense',
        'purchase_order',
    ];

    /**
     * Keyed by flag, so a second boot of a provider replaces its rule
     * instead of adding a second one (packageBooted() can run again).
     *
     * @var array<string, Closure(User, int): bool>
     */
    private static array $flags = [];

    /**
     * @var array<string, Closure(User, int): bool>
     */
    private static array $approvals = [];

    /**
     * @param  Closure(User, int): bool  $rule
     */
    public static function flag(string $key, Closure $rule): void
    {
        self::$flags[$key] = $rule;
    }

    /**
     * @param  Closure(User, int): bool  $rule
     */
    public static function approval(string $type, Closure $rule): void
    {
        self::$approvals[$type] = $rule;
    }

    /**
     * @return array<string, bool>
     */
    public static function forCompany(User $user, int $companyId): array
    {
        return app(CompanyContext::class)->runFor($companyId, function () use ($user, $companyId): array {
            $capabilities = [];

            foreach (self::FLAGS as $key) {
                $capabilities[$key] = $key === 'approvals'
                    ? self::anyApproval($user, $companyId)
                    : self::decide(self::$flags[$key] ?? null, $user, $companyId, $key);
            }

            return $capabilities;
        });
    }

    private static function anyApproval(User $user, int $companyId): bool
    {
        foreach (self::APPROVALS as $type) {
            if (self::decide(self::$approvals[$type] ?? null, $user, $companyId, 'approval:'.$type)) {
                return true;
            }
        }

        return false;
    }

    /** One approval type for one person, the same answer `/me` gives. */
    public static function mayApprove(User $user, int $companyId, string $type): bool
    {
        return app(CompanyContext::class)->runFor(
            $companyId,
            fn (): bool => self::decide(self::$approvals[$type] ?? null, $user, $companyId, 'approval:'.$type),
        );
    }

    /** One flag for one person, the same answer `/me` gives (push recipients). */
    public static function allows(User $user, int $companyId, string $key): bool
    {
        return app(CompanyContext::class)->runFor(
            $companyId,
            fn (): bool => $key === 'approvals'
                ? self::anyApproval($user, $companyId)
                : self::decide(self::$flags[$key] ?? null, $user, $companyId, $key),
        );
    }

    public static function forget(string $key): void
    {
        unset(self::$flags[$key]);
    }

    public static function flush(): void
    {
        self::$flags = [];
        self::$approvals = [];
    }

    private static function decide(?Closure $rule, User $user, int $companyId, string $key): bool
    {
        if ($rule === null) {
            return false;
        }

        try {
            return (bool) $rule($user, $companyId);
        } catch (PermissionDoesNotExist) {
            // Not generated yet (permissions sync pending): denied, not an
            // error, as Fleet's VehicleBookingService::holds() reads it.
            return false;
        } catch (Throwable $exception) {
            report(new RuntimeException("App capability [{$key}] failed (".class_basename($exception).').'));

            return false;
        }
    }
}
