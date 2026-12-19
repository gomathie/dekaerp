<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Space;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Security\PermissionRegistrar as ForkPermissionRegistrar;
use Systems365\Security\Services\TenantRoleResolver;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/SecurityHelper.php';

class ProcedureHelper
{
    public static function install(): void
    {
        TestBootstrapHelper::ensurePluginInstalled('procedures');

        PluginAccess::flush();
    }

    /**
     * A company created after the install, so it holds the Procedures grant
     * (a plugin is granted to every company, including new ones).
     */
    public static function company(array $overrides = []): Company
    {
        $company = CompanyHelper::company($overrides);

        PluginAccess::flush();

        return $company;
    }

    /**
     * A folder in its own new space of the company, made as nobody (an
     * installer would), so no acting user's company is involved.
     */
    public static function folder(Company $company, string $name = 'Toyota'): Folder
    {
        return CompanyHelper::asNobody(function () use ($company, $name): Folder {
            $space = Space::factory()->company($company)->create(['name' => 'Vehicle installs']);

            return Folder::query()->create(['space_id' => $space->id, 'name' => $name]);
        });
    }

    /**
     * A product of the company, or a shared one (company_id null). A shared
     * row is written by query: BelongsToCompany stamps a company on a null
     * value at create.
     */
    public static function product(Company $company, bool $shared = false): Product
    {
        $product = CompanyHelper::asNobody(fn (): Product => Product::factory()->create(['company_id' => $company->id]));

        if ($shared) {
            DB::table('products_products')->where('id', $product->id)->update(['company_id' => null]);
        }

        return $product;
    }

    /**
     * An active user who is a member of the company, not signed in.
     */
    public static function member(Company $company): User
    {
        $user = User::withoutEvents(fn (): User => User::factory()->create(['default_company_id' => $company->id]));
        $user->allowedCompanies()->sync([$company->id]);

        static::flush();

        return $user->fresh();
    }

    /**
     * A signed-in member of the given companies, on the panel's guard.
     *
     * @param  Company|int|array<int, Company|int>  $companies
     * @param  array<int, string>  $permissions
     */
    public static function actingAsMember(Company|int|array $companies, array $permissions = []): User
    {
        $user = FilamentHelper::actingAsCompanyUser($companies, $permissions);

        static::useWebGuard();
        static::flush();

        return $user;
    }

    /**
     * Give the user a role globally (no company): exactly the case where a
     * role alone answers true for every company id.
     */
    public static function giveRole(User $user, Role $role): void
    {
        $user->assignRole($role);
        $user->unsetRelation('roles')->unsetRelation('permissions');

        static::useWebGuard();
        static::flush();
    }

    /**
     * Why: SecurityHelper::authenticateWithPermissions() leaves Sanctum as the
     * default guard, and Spatie then looks a role's permission up as
     * findByName(..., 'sanctum'), which throws for roles that exist only on
     * the web guard. Real panel and Livewire requests run on web.
     */
    public static function useWebGuard(): void
    {
        Auth::shouldUse('web');
    }

    public static function flush(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        app(ForkPermissionRegistrar::class)->forgetCachedPermissions();
        app()->forgetInstance(TenantRoleResolver::class);
        PluginAccess::flush();
    }
}
