<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Pages\ViewShift;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\RelationManagers\BaggerLinesRelationManager;
use Systems365\WaterFactory\Models\Bagger;
use Systems365\WaterFactory\Models\BaggerLine;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Services\BaggerRegister;
use Systems365\WaterFactory\Services\FlowSetup;
use Systems365\WaterFactory\Services\MaterialCheck;
use Systems365\WaterFactory\Services\ShiftService;

require_once __DIR__.'/../Helpers/WaterFactoryHelper.php';

/**
 * The bagger register and the shift submit from it (plan 13 GF-4,
 * scenarios 1 and 2; workflow §4).
 *
 * finished = given - unused returned; the shift's good bags are the sum of
 * its lines and bags used are finished + waste. Exchanges are information
 * only, so a spoiled bag is never counted twice. Submit books production
 * once, through plan 11's ShiftService; with the material check on it uses
 * the film and bags from the Production floor.
 */
beforeEach(function (): void {
    WaterFactoryHelper::install();
});

const REGISTER_PERMISSIONS = [
    'view_any_water_factory_shift', 'view_water_factory_shift', 'update_water_factory_shift',
    'submit_water_factory_shift', 'issue_materials_water_factory_shift',
];

/**
 * @param  array<string, bool>  $parts
 * @return array<string, mixed>
 */
function registerFactory(array $parts = ['bagger_register' => true]): array
{
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_manage_settings']);
    app(FlowSetup::class)->apply($company, $parts);

    FilamentHelper::actingAsCompanyUser($company, REGISTER_PERMISSIONS);

    $ready['kofi'] = Bagger::query()->create(['name' => 'Kofi', 'company_id' => $company->id]);
    $ready['ama'] = Bagger::query()->create(['name' => 'Ama', 'company_id' => $company->id]);
    $ready['shift'] = WaterFactoryHelper::draftShift($company, $ready, ['good_bags' => 0, 'labels_used' => 0]);

    return $ready;
}

it('counts 450 finished when a bagger given 500 returns 50 unused', function (): void {
    $ready = registerFactory();

    $line = app(BaggerRegister::class)->saveLine($ready['shift'], $ready['kofi']->id, 500, 50);

    expect($line->finished)->toBe(450)
        ->and((float) $ready['shift']->refresh()->good_bags)->toBe(450.0);
});

it('keeps finished at 450 when 5 spoiled bags are exchanged, and uses 455 bags', function (): void {
    $ready = registerFactory();
    $register = app(BaggerRegister::class);

    $register->saveLine($ready['shift'], $ready['kofi']->id, 500, 50, 5);

    expect($register->exchangesExceedWaste($ready['shift']->refresh()))->toBeTrue();

    $shift = $register->setWaste($ready['shift'], 5);

    expect((float) $shift->good_bags)->toBe(450.0)
        ->and((float) $shift->packing_used)->toBe(455.0)
        ->and($register->exchangesExceedWaste($shift))->toBeFalse();
});

it('sums every bagger and gives the same result when a line is saved again', function (): void {
    $ready = registerFactory();
    $register = app(BaggerRegister::class);

    $register->saveLine($ready['shift'], $ready['kofi']->id, 500, 50);
    $register->saveLine($ready['shift'], $ready['ama']->id, 300, 0);
    $register->saveLine($ready['shift'], $ready['ama']->id, 300, 0);

    expect(BaggerLine::query()->count())->toBe(2)
        ->and((float) $ready['shift']->refresh()->good_bags)->toBe(750.0);

    $register->removeLine($ready['shift'], $ready['ama']->id);

    expect((float) $ready['shift']->refresh()->good_bags)->toBe(450.0);
});

it('refuses impossible counts, a removed or foreign bagger, and a submitted shift', function (): void {
    $ready = registerFactory();
    $register = app(BaggerRegister::class);

    expect(fn () => $register->saveLine($ready['shift'], $ready['kofi']->id, 100, 120))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.unused-above-assigned'));
    expect(fn () => $register->saveLine($ready['shift'], $ready['kofi']->id, '10.5', 0))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.whole-bags'));
    expect(fn () => $register->saveLine($ready['shift'], $ready['kofi']->id, 0, 0))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.whole-bags'));

    $ready['ama']->delete();

    expect(fn () => $register->saveLine($ready['shift'], $ready['ama']->id, 10, 0))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.other-company'));

    $other = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    // Inserted directly: the model itself refuses a row in a company the user is not in.
    $strangerId = DB::table('water_factory_baggers')->insertGetId([
        'name' => 'Stranger', 'company_id' => $other->id, 'pay_basis' => 'fixed', 'created_at' => now(), 'updated_at' => now(),
    ]);

    expect(fn () => $register->saveLine($ready['shift'], $strangerId, 10, 0))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.other-company'));

    $ready['shift']->forceFill(['state' => ShiftState::SUBMITTED])->save();

    expect(fn () => $register->saveLine($ready['shift'], $ready['kofi']->id, 10, 0))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.shift-not-draft'));

    expect(BaggerLine::query()->count())->toBe(0);
});

it('refuses the register to a user without the shift update right and where the register is off', function (): void {
    $ready = registerFactory();

    FilamentHelper::actingAsCompanyUser($ready['company'], ['view_water_factory_shift']);

    expect(fn () => app(BaggerRegister::class)->saveLine($ready['shift'], $ready['kofi']->id, 10, 0))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-allowed'));

    $standard = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $plain = WaterFactoryHelper::factory($standard);
    $shift = WaterFactoryHelper::draftShift($standard, $plain);
    $bagger = Bagger::query()->create(['name' => 'Yaw', 'company_id' => $standard->id]);
    FilamentHelper::actingAsCompanyUser($standard, REGISTER_PERMISSIONS);

    expect(fn () => app(BaggerRegister::class)->saveLine($shift, $bagger->id, 10, 0))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.part-off'));
});

it('submits the register total and uses the film and bags from the production floor', function (): void {
    $ready = registerFactory(['bagger_register' => true, 'material_check' => true]);
    $floor = (int) CompanySetting::forCompany($ready['company']->id)->production_floor_location_id;
    $store = (int) $ready['warehouse']->lot_stock_location_id;
    $shift = $ready['shift'];

    app(MaterialCheck::class)->issue($shift, [
        ['product_id' => $ready['packing']->id, 'quantity' => 50],
        ['product_id' => $ready['film']->id, 'lot_id' => $ready['filmLot']->id],
    ], 'issue-floor');

    $register = app(BaggerRegister::class);
    $register->saveLine($shift, $ready['kofi']->id, 30, 2);
    $register->saveLine($shift, $ready['ama']->id, 15, 0);
    $register->setWaste($shift, 3);

    // A typed total is ignored: the register decides.
    $shift->refresh()->forceFill(['good_bags' => 999])->save();

    $submitted = app(ShiftService::class)->submit($shift->refresh(), 'submit-register');

    $onHand = fn (int $productId, int $locationId): float => (float) ProductQuantity::withoutGlobalScopes()
        ->where('product_id', $productId)
        ->where('location_id', $locationId)
        ->sum('quantity');

    expect($submitted->state)->toBe(ShiftState::SUBMITTED)
        ->and((float) $submitted->good_bags)->toBe(43.0)
        ->and((float) $submitted->packing_used)->toBe(46.0)
        ->and($onHand($ready['packing']->id, $floor))->toBe(4.0)
        ->and($onHand($ready['packing']->id, $store))->toBe(0.0)
        ->and($onHand($ready['film']->id, $floor))->toBe(46.0)
        ->and(app(MaterialCheck::class)->expectedReturn($submitted))->toBe(4.0);
});

it('adds a bagger line from the shift page', function (): void {
    $ready = registerFactory();

    Livewire::test(BaggerLinesRelationManager::class, [
        'ownerRecord' => $ready['shift'],
        'pageClass'   => ViewShift::class,
    ])
        ->assertOk()
        ->callTableAction('create', data: [
            'bagger_id'       => $ready['kofi']->id,
            'assigned'        => 500,
            'unused_returned' => 50,
        ])
        ->assertHasNoTableActionErrors();

    expect((float) $ready['shift']->refresh()->good_bags)->toBe(450.0);
});
