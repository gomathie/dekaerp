<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Support\Exceptions\CrossCompanyException;
use Systems365\WaterFactory\Enums\BaggerPayBasis;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\BaggerResource\Pages\ManageBaggers;
use Systems365\WaterFactory\Models\Bagger;

require_once __DIR__.'/../Helpers/WaterFactoryHelper.php';

/**
 * The factory's baggers (plan 13 GF-2, D-GF-2, D-GF-6).
 *
 * The admin adds and removes them; removing keeps the row for past register
 * lines. A per-bag bagger needs a rate, a fixed-pay one keeps none. Another
 * company's baggers are neither listed nor writable.
 */
beforeEach(function (): void {
    WaterFactoryHelper::install();
});

const BAGGER_PERMISSIONS = [
    'view_any_water_factory_bagger', 'view_water_factory_bagger', 'create_water_factory_bagger',
    'update_water_factory_bagger', 'delete_water_factory_bagger', 'restore_water_factory_bagger',
];

it('generates the bagger permission names the policy asks for', function (): void {
    FilamentHelper::bootAdminPanel();

    $keys = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => array_column($resource['permissions'] ?? [], 'key'))
        ->all();

    foreach (BAGGER_PERMISSIONS as $permission) {
        expect($keys)->toContain($permission);
    }

    expect($keys)->not->toContain('force_delete_water_factory_bagger');
});

it('adds, edits and removes a bagger from the list page', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    FilamentHelper::actingAsCompanyUser($company, BAGGER_PERMISSIONS);

    Livewire::test(ManageBaggers::class)
        ->assertOk()
        ->callAction('create', ['name' => 'Kofi Mensah', 'pay_basis' => 'per_bag', 'rate_per_bag' => '0.05'])
        ->assertHasNoActionErrors();

    $kofi = Bagger::query()->where('name', 'Kofi Mensah')->sole();

    expect($kofi->company_id)->toBe($company->id)
        ->and($kofi->pay_basis)->toBe(BaggerPayBasis::PER_BAG)
        ->and((float) $kofi->rate_per_bag)->toBe(0.05);

    Livewire::test(ManageBaggers::class)
        ->callTableAction('delete', $kofi);

    // Removed, not gone: past register lines keep their bagger.
    expect(Bagger::query()->find($kofi->id))->toBeNull()
        ->and(Bagger::withTrashed()->find($kofi->id))->not->toBeNull();

    Livewire::test(ManageBaggers::class)
        ->callTableAction('restore', $kofi);

    expect(Bagger::query()->find($kofi->id))->not->toBeNull();
});

it('refuses a per-bag bagger without a rate and drops the rate of a fixed-pay one', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    FilamentHelper::actingAsCompanyUser($company, BAGGER_PERMISSIONS);

    expect(fn () => Bagger::query()->create(['name' => 'Isaac', 'pay_basis' => 'per_bag', 'company_id' => $company->id]))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.bagger-needs-rate'));

    $isaac = Bagger::query()->create(['name' => 'Isaac', 'pay_basis' => 'fixed', 'rate_per_bag' => 0.1, 'company_id' => $company->id]);

    expect($isaac->rate_per_bag)->toBeNull();
});

it('shows only the company\'s own baggers and refuses one for another company', function (): void {
    $mine = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $theirs = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    FilamentHelper::actingAsCompanyUser($theirs, BAGGER_PERMISSIONS);
    $other = Bagger::query()->create(['name' => 'Ama of the other factory', 'company_id' => $theirs->id]);

    FilamentHelper::actingAsCompanyUser($mine, BAGGER_PERMISSIONS);

    Livewire::test(ManageBaggers::class)
        ->assertCanNotSeeTableRecords([$other]);

    expect(fn () => Bagger::query()->create(['name' => 'Smuggled', 'company_id' => $theirs->id]))
        ->toThrow(CrossCompanyException::class);
});

it('refuses the list to someone without the bagger permission or with the factory off', function (): void {
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());

    FilamentHelper::actingAsCompanyUser($company, []);

    Livewire::test(ManageBaggers::class)->assertForbidden();

    FilamentHelper::actingAsCompanyUser($company, BAGGER_PERMISSIONS);
    WaterFactoryHelper::disable($company);

    Livewire::test(ManageBaggers::class)->assertForbidden();
});
