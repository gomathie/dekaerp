<?php

namespace Systems365\Support\Support;

use Illuminate\Support\Facades\Storage;
use Systems365\Support\Services\CompanyContext;

/**
 * Files on the public disk under a record's own company prefix.
 *
 * With the tenant-s3 driver the disk adds `companies/<id>/` from the active
 * company, so a file must be read and written while the record's company is
 * active, not the actor's. Promoted from Logistics (2026-11-26, Expenses
 * receipts) so core plugins can share one rule; Logistics keeps its class
 * name as a subclass.
 */
class CompanyStorage
{
    /**
     * Company files never fetched by address (config/filesystems.php):
     * same driver and company prefix as 'public', outside what
     * /secure-storage serves. A module streams them through its own route.
     */
    public const PRIVATE_DISK = 'company-private';

    public static function url(int $companyId, string $path): string
    {
        if (config('filesystems.disks.public.driver') !== 'tenant-s3') {
            return Storage::disk('public')->url($path);
        }

        return route('secure-storage', ['path' => static::objectKey($companyId, $path)]);
    }

    public static function objectKey(int $companyId, string $path): string
    {
        $root = trim((string) config('filesystems.disks.public.root'), '/');

        return implode('/', array_filter([
            $root,
            'companies/'.$companyId,
            ltrim($path, '/'),
        ], fn (string $segment): bool => $segment !== ''));
    }

    /**
     * Run storage work under the owning tenant prefix, then restore the request context.
     */
    public static function run(int $companyId, callable $callback): mixed
    {
        $context = app(CompanyContext::class);
        $activeIds = $context->activeIds();
        $currentId = $context->currentId();
        $usesTenantDisk = config('filesystems.disks.public.driver') === 'tenant-s3';

        $context->setActive(array_values(array_unique([...$activeIds, $companyId])), $companyId);

        if ($usesTenantDisk) {
            static::forgetTenantDisks();
        }

        try {
            return $callback();
        } finally {
            if ($usesTenantDisk) {
                static::forgetTenantDisks();
            }

            $context->setActive($activeIds, $currentId);

            if ($usesTenantDisk) {
                static::forgetTenantDisks();
            }
        }
    }

    /**
     * Both tenant disks take their company prefix when resolved, so both
     * are resolved again for the company in context.
     */
    protected static function forgetTenantDisks(): void
    {
        Storage::forgetDisk(['public', self::PRIVATE_DISK]);
    }

    /**
     * Rules naming public-disk files that a module serves only through its
     * own route, keyed by module so a repeated boot replaces, never adds.
     *
     * @var array<string, callable(string): bool>
     */
    protected static array $ownRouteFiles = [];

    /**
     * Why (UF-049a, upstream #1948): files on the public disk are served by
     * /secure-storage to any member of the company. A module whose files must
     * only reach people who may view their record (chatter attachments)
     * registers here, and /secure-storage refuses those keys. Support never
     * names the module.
     *
     * @param  callable(string): bool  $isOwnFile  receives the path below the company prefix
     */
    public static function serveOnlyThroughOwnRoute(string $module, callable $isOwnFile): void
    {
        static::$ownRouteFiles[$module] = $isOwnFile;
    }

    public static function isServedOnlyThroughOwnRoute(string $relativePath): bool
    {
        foreach (static::$ownRouteFiles as $isOwnFile) {
            if ($isOwnFile($relativePath)) {
                return true;
            }
        }

        return false;
    }
}
