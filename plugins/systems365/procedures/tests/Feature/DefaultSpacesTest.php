<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Systems365\PluginManager\Services\PluginEntitlementService;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\Services\DefaultSpaces;

require_once __DIR__.'/../Helpers/ProcedureHelper.php';

/**
 * Default library spaces (user, 2026-12-24): every company with Procedures
 * starts with Company rules, Legal and agreements, Letters, and Guides and
 * procedures. Given once per company: a space the company deleted stays
 * deleted, and a space already there under the same name is kept.
 */
beforeEach(function (): void {
    ProcedureHelper::install();
});

function defaultSpaceNames(int $companyId): array
{
    return Space::withoutGlobalScopes()->where('company_id', $companyId)->orderBy('sort')->orderBy('id')->pluck('name')->all();
}

function forgetDefaultSpaces(int $companyId): void
{
    Space::withoutGlobalScopes()->where('company_id', $companyId)->delete();
    DB::table('procedures_company_settings')->where('company_id', $companyId)->delete();
}

it('gives a company the four spaces when Procedures is granted', function (): void {
    $company = ProcedureHelper::company();
    forgetDefaultSpaces($company->id);

    Event::dispatch(PluginEntitlementService::GRANTS_CHANGED_EVENT, [$company->id]);

    expect(defaultSpaceNames($company->id))->toBe(['Company rules', 'Legal and agreements', 'Letters', 'Guides and procedures']);

    foreach (Space::withoutGlobalScopes()->where('company_id', $company->id)->get() as $space) {
        expect(array_key_exists($space->icon, SpaceResource::ICONS))->toBeTrue();
    }
});

it('gives a new company its spaces when it is created', function (): void {
    $company = ProcedureHelper::company();

    expect(defaultSpaceNames($company->id))->toHaveCount(4);
});

it('adds nothing when run twice', function (): void {
    $company = ProcedureHelper::company();
    forgetDefaultSpaces($company->id);

    expect(app(DefaultSpaces::class)->ensureFor($company->id))->toBe(4)
        ->and(app(DefaultSpaces::class)->ensureFor($company->id))->toBe(0)
        ->and(defaultSpaceNames($company->id))->toHaveCount(4);
});

it('does not give back a default space the company deleted', function (): void {
    $company = ProcedureHelper::company();
    forgetDefaultSpaces($company->id);
    app(DefaultSpaces::class)->ensureFor($company->id);

    Space::withoutGlobalScopes()->where('company_id', $company->id)->where('name', 'Letters')->delete();
    Event::dispatch(PluginEntitlementService::GRANTS_CHANGED_EVENT, [$company->id]);

    expect(defaultSpaceNames($company->id))->not->toContain('Letters')->toHaveCount(3);
});

it('keeps a space the company already has under the same name in any case', function (): void {
    $company = ProcedureHelper::company();
    forgetDefaultSpaces($company->id);

    $own = Space::factory()->company($company)->create(['name' => 'company RULES', 'icon' => 'heroicon-o-folder', 'sort' => 9]);

    expect(app(DefaultSpaces::class)->ensureFor($company->id))->toBe(3);

    $own->refresh();

    expect($own->name)->toBe('company RULES')
        ->and($own->sort)->toBe(9)
        ->and(defaultSpaceNames($company->id))->toHaveCount(4);
});

it('leaves another company alone', function (): void {
    $mine = ProcedureHelper::company();
    $theirs = ProcedureHelper::company();
    forgetDefaultSpaces($mine->id);
    forgetDefaultSpaces($theirs->id);

    app(DefaultSpaces::class)->ensureFor($mine->id);

    expect(defaultSpaceNames($mine->id))->toHaveCount(4)
        ->and(defaultSpaceNames($theirs->id))->toBe([]);
});

it('gives nothing to a company without Procedures', function (): void {
    $company = ProcedureHelper::company();
    forgetDefaultSpaces($company->id);

    $pluginId = DB::table('plugins')->where('name', 'procedures')->value('id');
    DB::table('company_plugin')->where('company_id', $company->id)->where('plugin_id', $pluginId)->delete();
    ProcedureHelper::flush();

    expect(app(DefaultSpaces::class)->ensureFor($company->id))->toBe(0)
        ->and(defaultSpaceNames($company->id))->toBe([]);
});

it('backfills companies with Procedures and skips one that refuses the write', function (): void {
    $readOnly = ProcedureHelper::company();
    $writable = ProcedureHelper::company();
    forgetDefaultSpaces($readOnly->id);
    forgetDefaultSpaces($writable->id);

    // Stands in for platform-billing's read-only guard, which throws the
    // same ValidationException from a saving hook.
    Space::saving(function (Space $space) use ($readOnly): void {
        if ((int) $space->company_id === $readOnly->id) {
            throw ValidationException::withMessages(['company_id' => 'read-only']);
        }
    });

    $migration = require __DIR__.'/../../database/migrations/2026_12_24_000002_provision_default_procedure_spaces.php';
    $migration->up();
    $migration->up();

    expect(defaultSpaceNames($readOnly->id))->toBe([])
        ->and(DB::table('procedures_company_settings')->where('company_id', $readOnly->id)->exists())->toBeFalse()
        ->and(defaultSpaceNames($writable->id))->toHaveCount(4);
});
