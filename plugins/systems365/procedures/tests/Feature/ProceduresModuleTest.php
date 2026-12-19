<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Support\Facades\DB;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Procedure\Exceptions\ProceduresNotEnabledException;
use Systems365\Procedure\Filament\Clusters\Procedures;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\ProcedureServiceProvider;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\Permission;
use Systems365\Security\Models\Role;
use Systems365\Security\Services\RoleTemplateProvisioner;
use Systems365\Support\Exceptions\CompanyMismatchException;
use Systems365\Support\Services\AppCapabilities;

require_once __DIR__.'/../Helpers/ProcedureHelper.php';

/**
 * Procedures skeleton (plan 12 Task 1, D-SOP-1, D-SOP-2, D-SOP-14).
 *
 * The module is the company's grant only. People need membership of the
 * company before any permission counts, because a global role is true for
 * every company id. Shield must generate the names ProceduresAccess checks,
 * and a folder always takes its space's company.
 */
beforeEach(function (): void {
    ProcedureHelper::install();
});

it('is off for a company without the grant', function (): void {
    $company = ProcedureHelper::company();

    expect(ProceduresAccess::enabledFor($company->id))->toBeTrue();

    $pluginId = DB::table('plugins')->where('name', 'procedures')->value('id');
    DB::table('company_plugin')->where('company_id', $company->id)->where('plugin_id', $pluginId)->delete();
    ProcedureHelper::flush();

    expect(ProceduresAccess::enabledFor($company->id))->toBeFalse()
        ->and(ProceduresAccess::enabledFor(null))->toBeFalse()
        ->and(fn () => ProceduresAccess::ensureEnabled($company->id))->toThrow(ProceduresNotEnabledException::class);

    // A member holding read is refused too: the plan decides first.
    $user = FilamentHelper::actingAsCompanyUser($company, [ProceduresAccess::READ_PERMISSION]);
    ProcedureHelper::flush();

    expect(ProceduresAccess::mayRead($user, $company->id))->toBeFalse();
});

it('lets a member with the read permission read, and refuses a non-member holding the same role', function (): void {
    $mine = ProcedureHelper::company();
    $theirs = ProcedureHelper::company();

    $role = Role::query()->create(['name' => 'Field installer '.uniqid(), 'guard_name' => 'web']);
    $role->givePermissionTo(Permission::findOrCreate(ProceduresAccess::READ_PERMISSION, 'web'));

    $user = FilamentHelper::actingAsCompanyUser($mine, []);
    ProcedureHelper::giveRole($user, $role);
    $user = $user->fresh();

    expect($user->getRoleNames()->all())->toContain($role->name)
        ->and(ProceduresAccess::mayRead($user, $mine->id))->toBeTrue()
        // The same global role, another company: membership decides.
        ->and(ProceduresAccess::mayRead($user, $theirs->id))->toBeFalse()
        // Read is not edit, publish or tracks.
        ->and(ProceduresAccess::mayEdit($user, $mine->id))->toBeFalse()
        ->and(ProceduresAccess::mayPublish($user, $mine->id))->toBeFalse()
        ->and(ProceduresAccess::mayManageTracks($user, $mine->id))->toBeFalse()
        ->and(ProceduresAccess::mayRead(null, $mine->id))->toBeFalse()
        ->and(ProceduresAccess::mayRead($user, null))->toBeFalse();

    // An archived user keeps their role row but reads nothing.
    $user->forceFill(['is_active' => false])->saveQuietly();
    ProcedureHelper::flush();

    expect(ProceduresAccess::mayRead($user->fresh(), $mine->id))->toBeFalse();
});

it('tells the mobile app who may read procedures, per company', function (): void {
    $mine = ProcedureHelper::company();
    $theirs = ProcedureHelper::company();

    $reader = FilamentHelper::actingAsCompanyUser($mine, [ProceduresAccess::READ_PERMISSION]);

    expect(AppCapabilities::forCompany($reader, $mine->id)['procedures'])->toBeTrue()
        ->and(AppCapabilities::forCompany($reader, $theirs->id)['procedures'])->toBeFalse();

    $other = FilamentHelper::actingAsCompanyUser($mine, []);

    expect(AppCapabilities::forCompany($other, $mine->id)['procedures'])->toBeFalse();
});

it('generates the permissions the screens check', function (): void {
    // Tests grant permissions by name, so they would pass even if Shield
    // generated other names; production would then be unopenable.
    FilamentHelper::bootAdminPanel();

    $resources = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => array_column($resource['permissions'] ?? [], 'key'))
        ->all();

    expect($resources)->toContain(ProceduresAccess::READ_PERMISSION)
        ->and($resources)->toContain('view_procedure_procedure')
        ->and($resources)->toContain(ProceduresAccess::EDIT_PERMISSION)
        ->and($resources)->toContain(ProceduresAccess::PUBLISH_PERMISSION)
        ->and($resources)->toContain(ProceduresAccess::MANAGE_TRACKS_PERMISSION)
        // D-SOP-14: a published procedure is archived, never force-deleted.
        ->and($resources)->not->toContain('force_delete_procedure_procedure');
});

it('gives every role template read and the Company Admin everything', function (): void {
    FilamentHelper::bootAdminPanel();
    $this->artisan('shield:generate', ['--all' => true, '--option' => 'permissions', '--panel' => 'admin'])->assertSuccessful();

    // Templates made before this plugin was installed hold nothing of it;
    // re-create them as a fresh installation would.
    Role::query()->whereIn('name', array_keys(RoleTemplateProvisioner::TEMPLATES))->get()->each->delete();
    $provisioner = app(RoleTemplateProvisioner::class);
    $provisioner->provision();

    foreach (array_keys(RoleTemplateProvisioner::TEMPLATES) as $template) {
        $names = Role::query()->where('name', $template)->firstOrFail()->permissions()->pluck('name')->all();

        expect($names)->toContain(ProceduresAccess::READ_PERMISSION)
            ->and($names)->toContain('view_procedure_procedure')
            ->and($names)->not->toContain(ProceduresAccess::EDIT_PERMISSION)
            ->and($names)->not->toContain(ProceduresAccess::PUBLISH_PERMISSION)
            ->and($names)->not->toContain(ProceduresAccess::MANAGE_TRACKS_PERMISSION);
    }

    // The administrators' business role holds every procedure permission.
    $business = Role::query()->create(['name' => 'Business Test '.uniqid(), 'guard_name' => 'web']);
    $provisioner->coverBusinessRole((int) $business->getKey());

    expect($business->fresh()->permissions()->pluck('name')->all())
        ->toContain(ProceduresAccess::READ_PERMISSION)
        ->toContain(ProceduresAccess::EDIT_PERMISSION)
        ->toContain(ProceduresAccess::PUBLISH_PERMISSION)
        ->toContain(ProceduresAccess::MANAGE_TRACKS_PERMISSION)
        ->toContain('delete_procedure_procedure');

    // A Company Admin of the company may do everything there, and nothing
    // in a company they are not a member of.
    $mine = ProcedureHelper::company();
    $theirs = ProcedureHelper::company();
    $admin = FilamentHelper::actingAsCompanyUser($mine, []);
    ProcedureHelper::giveRole($admin, Role::findOrCreate(Role::COMPANY_ADMIN, 'web'));

    expect(ProceduresAccess::mayEdit($admin, $mine->id))->toBeTrue()
        ->and(ProceduresAccess::mayPublish($admin, $mine->id))->toBeTrue()
        ->and(ProceduresAccess::mayManageTracks($admin, $mine->id))->toBeTrue()
        ->and(ProceduresAccess::mayRead($admin, $theirs->id))->toBeFalse();
});

it('gives existing roles read on the first install only, and leaves the Company Admin role alone', function (): void {
    $existing = Role::query()->create(['name' => 'Installer '.uniqid(), 'guard_name' => 'web']);
    $companyAdmin = Role::findOrCreate(Role::COMPANY_ADMIN, 'web');
    $companyAdminHeld = $companyAdmin->permissions()->pluck('name')->sort()->values()->all();

    // The first install: the plugin is not installed yet when the command
    // starts. Only the in-memory flag the hook reads is changed, so no
    // company grant is touched. isPluginInstalled() loads its cache once per
    // process; load it first so it does not reload over the patched entry.
    Package::isPluginInstalled('procedures');
    Package::$plugins = Plugin::all()->keyBy('name');
    $installed = Package::$plugins['procedures'];
    Package::$plugins['procedures'] = tap(clone $installed)->setAttribute('is_installed', false);

    try {
        ProcedureServiceProvider::rememberWhetherFirstInstall();
    } finally {
        Package::$plugins['procedures'] = $installed;
    }

    expect(ProcedureServiceProvider::grantReadOnFirstInstall())->toBeGreaterThan(0);
    ProcedureHelper::flush();

    $names = $existing->fresh()->permissions()->pluck('name')->all();

    expect($names)->toContain(ProceduresAccess::READ_PERMISSION)
        ->and($names)->toContain('view_procedure_procedure')
        ->and($names)->not->toContain(ProceduresAccess::EDIT_PERMISSION)
        ->and($companyAdmin->fresh()->permissions()->pluck('name')->sort()->values()->all())
        ->toBe($companyAdminHeld);

    // Someone removes read on the Roles screen; a later install (directly or
    // as another plugin's dependency) must not give it back.
    $existing->revokePermissionTo(ProceduresAccess::READ_PERMISSION);
    ProcedureHelper::flush();

    ProcedureServiceProvider::rememberWhetherFirstInstall();

    expect(ProcedureServiceProvider::grantReadOnFirstInstall())->toBe(0)
        ->and($existing->fresh()->permissions()->pluck('name')->all())
        ->not->toContain(ProceduresAccess::READ_PERMISSION);
});

/**
 * Inverted in Task 5 (plan 12). Until then this pinned "the cluster stays
 * closed while nothing inside it opens". The Library now opens to every
 * reader, so the cluster opens to a reader and stays closed to a member
 * without the read permission.
 */
it('opens the cluster to a reader now that the library opens, and keeps it closed to others', function (): void {
    $company = ProcedureHelper::company();
    ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);

    expect(ProceduresAccess::mayRead(auth()->user(), $company->id))->toBeTrue()
        ->and(Procedures::canAccess())->toBeTrue();

    ProcedureHelper::actingAsMember($company, []);

    expect(Procedures::canAccess())->toBeFalse();
});

it('files a folder under its space\'s company, whoever creates it', function (): void {
    $owner = ProcedureHelper::company();
    $other = ProcedureHelper::company();

    // A member of both, working in the other company right now.
    CompanyHelper::actingAsCompanyUser([$owner, $other], [], [$other->id]);

    // company_id is not fillable on a space: whoever files it sets it.
    $space = tap(new Space(['name' => 'Vehicle installs']))->forceFill(['company_id' => $owner->id]);
    $space->save();
    $folder = Folder::query()->create(['space_id' => $space->id, 'name' => 'Toyota']);
    $child = Folder::query()->create(['space_id' => $space->id, 'parent_id' => $folder->id, 'name' => 'Hilux']);

    // Nobody signed in (a queued import, the console).
    $queued = CompanyHelper::asNobody(fn (): Folder => Folder::query()->create(['space_id' => $space->id, 'name' => 'Nissan']));

    expect((int) $folder->company_id)->toBe($owner->id)
        ->and((int) $child->company_id)->toBe($owner->id)
        ->and((int) $queued->company_id)->toBe($owner->id);

    // A folder that claims another company than its space's is refused.
    $wrong = new Folder(['space_id' => $space->id, 'name' => 'Wrong']);
    $wrong->forceFill(['company_id' => $other->id]);

    expect(fn () => $wrong->save())->toThrow(CompanyMismatchException::class);
    expect(Folder::withoutGlobalScopes()->where('name', 'Wrong')->exists())->toBeFalse();
});
