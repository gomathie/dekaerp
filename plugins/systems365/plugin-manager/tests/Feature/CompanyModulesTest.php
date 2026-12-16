<?php

use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Systems365\PluginManager\CompanyContributions;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Services\PluginEntitlementService;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Filament\Resources\CompanyResource\Pages\CreateCompany;
use Systems365\Security\Filament\Resources\CompanyResource\Pages\EditCompany;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Security\Services\MultiCompanyAdminRoleProvisioner;
use Systems365\Support\Filament\Resources\CompanyResource\Support\CompanySchemaRegistry;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';

/**
 * Per-company plugin grants from the company side (user, 2026-10-23: editing a
 * company should show its plugins, the way a PILOT account shows its modules).
 *
 * The section is contributed into support's company form through
 * CompanySchemaRegistry - support is the base plugin and must not reference
 * Plugin Manager, which depends on it - and it writes the same `company_plugin`
 * rows as the Companies action on the Plugins page.
 *
 * What matters most here is who may write them: entitlement is an
 * installation-level decision, so a Company Admin must not be able to grant
 * their own company a plugin.
 *
 * CompanyContributions::register() is deliberately NOT called here. The service
 * provider already called it at boot, and the registry is static with no reset,
 * so registering again would contribute the section twice.
 */
beforeEach(function () {
    TestBootstrapHelper::ensureERPInstalled();
});

function companyModulesPlugin(string $name): Plugin
{
    return Plugin::updateOrCreate(
        ['name' => $name],
        ['is_installed' => true, 'is_active' => true],
    );
}

/**
 * @return array<int, int>
 */
function companyModulesGrants(Company $company): array
{
    return DB::table('company_plugin')
        ->where('company_id', $company->getKey())
        ->pluck('plugin_id')
        ->map(fn ($id): int => (int) $id)
        ->all();
}

/**
 * Declare `$child` as depending on `$parent` for the rest of the test.
 *
 * Dependencies are read from package registration, so a real pair would mean
 * installing two plugins (minutes each here); the service is mocked instead.
 */
function companyModulesDependency(string $child, string $parent): void
{
    $service = Mockery::mock(PluginEntitlementService::class)->makePartial();
    $service->shouldReceive('dependencyNamesFor')->andReturnUsing(
        fn (string $name): array => $name === $child ? [$parent] : [],
    );

    app()->instance(PluginEntitlementService::class, $service);
}

function companyModulesActAsSuperAdmin(array $permissions = []): void
{
    $user = FilamentHelper::actingAs($permissions);

    $role = null;

    foreach (Role::getSuperAdminRoleNames() as $name) {
        $role = Role::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

        if ($role) {
            break;
        }
    }

    expect($role)->not->toBeNull('no super-admin role exists, so this test would prove nothing');

    $user->assignRole($role);
    $user->unsetRelation('roles');

    Auth::guard('web')->setUser($user);
    Auth::guard('sanctum')->setUser($user);

    expect(auth()->user()?->isSuperAdmin())->toBeTrue();
}

function companyModulesActAsCompanyAdmin(): void
{
    $user = FilamentHelper::actingAs();

    $role = Role::query()->whereRaw('LOWER(name) = ?', [mb_strtolower(Role::COMPANY_ADMIN)])->first()
        ?? Role::create(['name' => Role::COMPANY_ADMIN, 'guard_name' => 'web']);

    $user->assignRole($role);
    $user->unsetRelation('roles');

    Auth::guard('web')->setUser($user);
    Auth::guard('sanctum')->setUser($user);

    expect(auth()->user()?->isCompanyAdmin())->toBeTrue()
        ->and(auth()->user()?->isSuperAdmin())->toBeFalse();
}

/**
 * The modules section among everything contributed to the slot.
 *
 * Found by heading, not by position: security contributes its "Administrator"
 * section to the same `main.after` slot, so the slot holds more than this one.
 * Exactly one match is still asserted, which keeps the duplicate-registration
 * guard in CompanyContributions::register() under test.
 *
 * @return array<int, Section>
 */
function companyModulesSections(): array
{
    $heading = __('plugin-manager::filament/contributions/company.modules.title');

    return array_values(array_filter(
        CompanySchemaRegistry::renderForm('main.after'),
        fn ($section): bool => $section instanceof Section && $section->getHeading() === $heading,
    ));
}

it('contributes a plugins section into the company form', function () {
    companyModulesActAsSuperAdmin();

    // If the contribution were not registered by the service provider, every
    // assertion below would be testing an empty slot.
    $sections = companyModulesSections();

    expect($sections)->toHaveCount(1)
        ->and($sections[0]->isVisible())->toBeTrue();
});

it('hides the section from a company admin', function () {
    companyModulesActAsCompanyAdmin();

    $sections = companyModulesSections();

    expect($sections)->toHaveCount(1)
        ->and($sections[0]->isVisible())->toBeFalse();
});

it('grants the chosen plugins to the company', function () {
    companyModulesActAsSuperAdmin();

    $company = Company::factory()->create();
    $a = companyModulesPlugin('test-plugin-a');
    $b = companyModulesPlugin('test-plugin-b');

    CompanyContributions::syncGrants($company, [$a->id, $b->id]);

    expect(companyModulesGrants($company))->toContain($a->id)
        ->and(companyModulesGrants($company))->toContain($b->id);
});

it('revokes a plugin that was unticked', function () {
    companyModulesActAsSuperAdmin();

    $company = Company::factory()->create();
    $a = companyModulesPlugin('test-plugin-a');
    $b = companyModulesPlugin('test-plugin-b');

    CompanyContributions::syncGrants($company, [$a->id, $b->id]);

    expect(companyModulesGrants($company))->toContain($b->id);

    CompanyContributions::syncGrants($company, [$a->id]);

    expect(companyModulesGrants($company))->toContain($a->id)
        ->and(companyModulesGrants($company))->not->toContain($b->id);
});

it('refuses to change grants for a company admin', function () {
    companyModulesActAsCompanyAdmin();

    $company = Company::factory()->create();
    $plugin = companyModulesPlugin('test-plugin-a');

    DB::table('company_plugin')
        ->where('company_id', $company->getKey())
        ->where('plugin_id', $plugin->id)
        ->delete();

    CompanyContributions::syncGrants($company, [$plugin->id]);

    expect(companyModulesGrants($company))->not->toContain($plugin->id);
});

it('flushes the access cache so a revoked grant is not served from memory', function () {
    companyModulesActAsSuperAdmin();

    $company = Company::factory()->create();
    companyModulesPlugin('test-plugin-a');

    CompanyContributions::syncGrants($company, [Plugin::where('name', 'test-plugin-a')->value('id')]);

    expect(PluginAccess::enabledFor('test-plugin-a', $company->getKey()))->toBeTrue();

    CompanyContributions::syncGrants($company, []);

    // Without the flush in syncGrants this still reads true: PluginAccess is a
    // scoped singleton holding the grants for the whole request.
    expect(PluginAccess::enabledFor('test-plugin-a', $company->getKey()))->toBeFalse();
});

it('refuses an untick a granted plugin depends on on the field, before the company saves', function () {
    companyModulesActAsSuperAdmin(['view_any_security_company', 'view_security_company', 'update_security_company']);

    $company = Company::factory()->create(['name' => 'Modules Before']);
    $child = companyModulesPlugin('test-plugin-child');
    $parent = companyModulesPlugin('test-plugin-parent');
    companyModulesDependency('test-plugin-child', 'test-plugin-parent');

    DB::table('company_plugin')->insertOrIgnore([
        ['company_id' => $company->getKey(), 'plugin_id' => $child->id],
        ['company_id' => $company->getKey(), 'plugin_id' => $parent->id],
    ]);
    PluginAccess::flush();

    Livewire::test(EditCompany::class, ['record' => $company->getRouteKey()])
        ->fillForm([
            'name'            => 'Modules After',
            'company_modules' => array_values(array_diff(companyModulesGrants($company), [$parent->id])),
        ])
        ->call('save')
        ->assertHasFormErrors(['company_modules']);

    // The refusal used to come from the write, after the company had saved:
    // the name changed while the modules did not, and no field showed why.
    expect($company->fresh()->name)->toBe('Modules Before')
        ->and(companyModulesGrants($company))->toContain($parent->id);
});

it('adds the dependencies of a plugin chosen on a new company instead of refusing', function () {
    companyModulesActAsSuperAdmin(['view_any_security_company', 'create_security_company']);

    $child = companyModulesPlugin('test-plugin-child');
    $parent = companyModulesPlugin('test-plugin-parent');
    companyModulesDependency('test-plugin-child', 'test-plugin-parent');

    $name = 'Modules New '.fake()->unique()->numerify('####');

    // The new company is provisioned with every installed plugin before the
    // form's choice is applied. Read as a sync against that, leaving the parent
    // unticked would be a revocation and the create would fail after the
    // company already existed.
    Livewire::test(CreateCompany::class)
        ->fillForm([
            'name'            => $name,
            'currency_id'     => Currency::query()->value('id'),
            'company_modules' => [$child->id],
            // Security's create page (served since 2026-11-11) creates the
            // company's administrator in the same step and refuses a company
            // with none.
            'administrator_email' => 'modules-admin-'.fake()->unique()->numerify('####').'@tenant.test',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $company = Company::query()->withoutGlobalScopes()->where('name', $name)->firstOrFail();

    expect(companyModulesGrants($company))->toContain($child->id)
        ->and(companyModulesGrants($company))->toContain($parent->id);
});

it('hides the modules section from a multi-company admin and leaves the grants unchanged', function () {
    $company = Company::factory()->create(['name' => 'Modules MCA']);
    $plugin = companyModulesPlugin('mca-cannot-grant');
    DB::table('company_plugin')->insert([
        'company_id' => $company->getKey(),
        'plugin_id'  => $plugin->getKey(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    PluginAccess::flush();
    $before = companyModulesGrants($company);

    $user = FilamentHelper::actingAs();
    Auth::shouldUse('web');
    $user->syncRoles([app(MultiCompanyAdminRoleProvisioner::class)->provision()->getKey()]);
    $user->unsetRelation('roles');
    $user->allowedCompanies()->sync([$company->getKey()]);
    Auth::guard('web')->setUser($user->fresh());
    Auth::guard('sanctum')->setUser($user);

    expect(auth()->user()?->isMultiCompanyAdmin())->toBeTrue()
        ->and(auth()->user()?->isSuperAdmin())->toBeFalse();

    $sections = companyModulesSections();

    expect($sections)->toHaveCount(1)
        ->and($sections[0]->isVisible())->toBeFalse();

    CompanyContributions::syncGrants($company, []);

    expect(companyModulesGrants($company))->toBe($before);
});

/**
 * U141: a module with its own per-company switch is off after the grant, and
 * the administrator saw only Configuration. The save notice names the newly
 * granted ones and says to switch them on; a module without a switch, or one
 * granted before, is not mentioned.
 */
it('names a newly granted module that must still be switched on', function () {
    config(['plugin-manager.switched_on_per_company' => ['u141_switched', 'u141_earlier']]);
    $switched = companyModulesPlugin('u141_switched');
    $plain = companyModulesPlugin('u141_plain');
    $earlier = companyModulesPlugin('u141_earlier');

    $reminder = CompanyContributions::switchOnReminder(
        [(int) $earlier->getKey()],
        [(int) $earlier->getKey(), (int) $switched->getKey(), (int) $plain->getKey()],
    );

    expect($reminder)->toContain('U141 Switched')
        ->and($reminder)->not->toContain('U141 Plain')
        ->and($reminder)->not->toContain('U141 Earlier')
        ->and(CompanyContributions::switchOnReminder([(int) $plain->getKey()], [(int) $plain->getKey()]))->toBeNull()
        ->and(CompanyContributions::switchOnReminder([], [(int) $plain->getKey()]))->toBeNull();
});
