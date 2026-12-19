<?php

use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Systems365\Security\Enums\PermissionType;
use Systems365\Security\Models\Permission;
use Systems365\Security\Models\User;
use Systems365\Security\PermissionRegistrar as ForkPermissionRegistrar;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;

class SecurityHelper
{
    private const GUARDS = ['web', 'sanctum'];

    public static function disableUserEvents(): void
    {
        // no-op: User::withoutEvents() is used during user creation and
        // unsetting the dispatcher globally disables events for all models.
    }

    public static function restoreUserEvents(): void
    {
        // no-op: keep model events enabled for API behavior under test.
    }

    public static function authenticateWithPermissions(array $permissionNames, bool $bypassCompanyScope = false): User
    {
        $user = static::createUser();

        if ($user->default_company_id) {
            $user->allowedCompanies()->sync([$user->default_company_id]);

            session([CompanyContext::SESSION_KEY => [$user->default_company_id]]);
        }

        if ($bypassCompanyScope) {
            $permissionNames[] = 'bypass_company_scope';
        }

        if (! empty($permissionNames)) {
            static::ensurePermissionsExist($permissionNames);
            static::assignPermissionsToUser($user, $permissionNames);
        }

        Auth::guard('web')->login($user);
        Auth::guard('web')->setUser($user);
        Auth::guard('sanctum')->setUser($user);
        Auth::shouldUse('sanctum');
        Sanctum::actingAs($user, ['*']);

        app()->forgetInstance(CompanyContext::class);

        return $user;
    }

    /**
     * Sign in as the mobile app does: a real token, and nobody left in the
     * session. authenticateWithPermissions() logs in on the web guard too, and
     * Sanctum prefers that sign-in to the token unless it is gone.
     */
    public static function appToken(User $user, array $abilities = ['read', 'write']): string
    {
        $token = $user->createToken('app', $abilities)->plainTextToken;

        session()->forget(Auth::guard('web')->getName());
        Auth::forgetGuards();

        return $token;
    }

    public static function actingAsTagApiUser(
        array $permissionNames = [],
        bool $useGlobalResourcePermission = false
    ): User {
        $user = static::authenticateWithPermissions($permissionNames);

        if ($useGlobalResourcePermission) {
            $user->forceFill([
                'resource_permission' => PermissionType::GLOBAL,
            ])->saveQuietly();
        }

        return $user;
    }

    private static function createUser(): User
    {
        $companyId = Company::query()->value('id') ?? Company::factory()->create()->id;

        return User::withoutEvents(fn (): User => User::factory()->create([
            'default_company_id' => $companyId,
        ]));
    }

    /**
     * Give an already signed-in user (the seeded admin, say) permissions a
     * test needs, without depending on which plugins happened to generate
     * them in this run.
     */
    public static function grantPermissions(User $user, array $permissionNames): void
    {
        static::ensurePermissionsExist($permissionNames);
        static::assignPermissionsToUser($user, $permissionNames);
    }

    private static function ensurePermissionsExist(array $permissionNames): void
    {
        $records = collect($permissionNames)
            ->crossJoin(self::GUARDS)
            ->map(fn ($pair) => [
                'name'       => $pair[0],
                'guard_name' => $pair[1],
            ])
            ->all();

        Permission::query()->upsert(
            $records,
            uniqueBy: ['name', 'guard_name'],
            update: []  // no-op on conflict - just ensure rows exist
        );
    }

    private static function assignPermissionsToUser(User $user, array $permissionNames): void
    {
        static::flushPermissionCache();

        $permissions = Permission::query()
            ->whereIn('name', $permissionNames)
            ->whereIn('guard_name', self::GUARDS)
            ->get();

        $user->givePermissionTo($permissions);

        static::flushPermissionCache();
    }

    private static function flushPermissionCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Permission::getPermissions() reads from the fork's own registrar
        // (bound as a singleton in SecurityServiceProvider), which keeps its own
        // in-memory collection. Flushing only Spatie's leaves that stale, so a
        // permission row created after the first lookup is invisible to
        // findByName() and every can() against it returns false.
        app(ForkPermissionRegistrar::class)->forgetCachedPermissions();
    }
}
