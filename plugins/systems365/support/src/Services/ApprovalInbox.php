<?php

namespace Systems365\Support\Services;

use Systems365\Security\Models\User;
use Systems365\Support\Contracts\ApprovalType;

/**
 * The approval types of the mobile app, each registered by its module
 * (2026-12-19). Who may use a type is the rule the module already gave
 * AppCapabilities for `GET /me`, asked again here: the routes belong to no
 * module, so nothing else checks the company's module switch for them.
 */
final class ApprovalInbox
{
    /**
     * Keyed by type, so a second boot of a provider replaces its entry.
     *
     * @var array<string, class-string<ApprovalType>>
     */
    private static array $types = [];

    /**
     * @param  class-string<ApprovalType>  $handler
     */
    public static function register(string $type, string $handler): void
    {
        self::$types[$type] = $handler;
    }

    public static function find(string $type): ?ApprovalType
    {
        return isset(self::$types[$type]) ? app(self::$types[$type]) : null;
    }

    public static function allows(User $user, int $companyId, string $type): bool
    {
        return isset(self::$types[$type]) && AppCapabilities::mayApprove($user, $companyId, $type);
    }

    /**
     * @return array<string, ApprovalType>
     */
    public static function for(User $user, int $companyId): array
    {
        return collect(self::$types)
            ->filter(fn (string $handler, string $type): bool => self::allows($user, $companyId, $type))
            ->map(fn (string $handler): ApprovalType => app($handler))
            ->all();
    }

    public static function forget(string $type): void
    {
        unset(self::$types[$type]);
    }
}
