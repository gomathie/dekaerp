<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\WaterFactory\Enums\DifferenceKind;
use Systems365\WaterFactory\Enums\DifferenceState;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Pages\EditShift;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Pages\ViewShift;
use Systems365\WaterFactory\Models\BagCheck;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\Difference;
use Systems365\WaterFactory\Models\MaterialIssue;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\FlowSetup;
use Systems365\WaterFactory\Services\MaterialCheck;

require_once __DIR__.'/../Helpers/WaterFactoryHelper.php';

/**
 * Material issue, return and the bag check (plan 13 GF-3, scenarios 3, 4
 * and 12; workflow §3 and §9).
 *
 * Issued = finished + waste + returned. The office hands out with one
 * transfer to the Production floor; the count back writes a bag check and
 * a difference the manager decides later. Nothing is forced to balance, a
 * recount never edits the first count, and a replayed key moves stock once.
 */
beforeEach(function (): void {
    WaterFactoryHelper::install();
});

const MATERIAL_PERMISSIONS = [
    'issue_materials_water_factory_shift', 'view_any_water_factory_shift', 'view_water_factory_shift',
];

/**
 * A factory with the material check on, 5,050 outer bags and one 50 kg
 * film roll in the store, and a user who may hand materials out.
 *
 * @return array<string, mixed>
 */
function materialFactory(): array
{
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_manage_settings']);
    app(FlowSetup::class)->apply($company, ['material_check' => true]);

    WaterFactoryHelper::stock($ready['packing'], $ready['warehouse']->lot_stock_location_id, 5000, $company->id);

    FilamentHelper::actingAsCompanyUser($company, MATERIAL_PERMISSIONS);

    $ready['floor'] = (int) CompanySetting::forCompany($company->id)->production_floor_location_id;
    $ready['store'] = (int) $ready['warehouse']->lot_stock_location_id;

    return $ready;
}

function onHandAt(int $productId, int $locationId, ?int $lotId = null): float
{
    return (float) ProductQuantity::withoutGlobalScopes()
        ->where('product_id', $productId)
        ->where('location_id', $locationId)
        ->when($lotId, fn ($query) => $query->where('lot_id', $lotId))
        ->sum('quantity');
}

function submittedShift(array $ready, float $finished, float $waste): Shift
{
    $shift = WaterFactoryHelper::draftShift($ready['company'], $ready);

    app(MaterialCheck::class)->issue($shift, [
        ['product_id' => $ready['packing']->id, 'quantity' => 5000],
    ], 'issue-'.$shift->id);

    // The shift's own production is GF-4; here only its counts matter.
    $shift->forceFill(['state' => 'submitted', 'good_bags' => $finished, 'packaging_waste' => $waste])->save();

    return $shift->refresh();
}

it('generates the materials permission the service asks for', function (): void {
    FilamentHelper::bootAdminPanel();

    $keys = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => array_column($resource['permissions'] ?? [], 'key'))
        ->all();

    expect($keys)->toContain(MaterialCheck::PERMISSION);
});

it('hands out bags and a whole film roll to the production floor with one transfer', function (): void {
    $ready = materialFactory();
    $shift = WaterFactoryHelper::draftShift($ready['company'], $ready);

    $issues = app(MaterialCheck::class)->issue($shift, [
        ['product_id' => $ready['packing']->id, 'quantity' => 5000],
        ['product_id' => $ready['film']->id, 'lot_id' => $ready['filmLot']->id],
    ], 'issue-one');

    expect($issues)->toHaveCount(2)
        ->and($issues->pluck('operation_id')->unique())->toHaveCount(1)
        ->and((float) $issues->firstWhere('lot_id', $ready['filmLot']->id)->quantity)->toBe(50.0)
        ->and(onHandAt($ready['packing']->id, $ready['floor']))->toBe(5000.0)
        ->and(onHandAt($ready['packing']->id, $ready['store']))->toBe(50.0)
        ->and(onHandAt($ready['film']->id, $ready['floor'], $ready['filmLot']->id))->toBe(50.0)
        ->and(onHandAt($ready['film']->id, $ready['store'], $ready['filmLot']->id))->toBe(0.0)
        ->and(app(MaterialCheck::class)->bagsIssued($shift))->toBe(5000.0);
});

it('expects 420 bags back and lists a shortage of 10 when the office counts 410', function (): void {
    $ready = materialFactory();
    $shift = submittedShift($ready, finished: 4500, waste: 80);

    expect(app(MaterialCheck::class)->expectedReturn($shift))->toBe(420.0);

    $result = app(MaterialCheck::class)->receiveReturn($shift, [
        ['product_id' => $ready['packing']->id, 'quantity' => 410],
    ], 'return-one');

    $check = $result['bag_check'];

    expect((float) $check->issued)->toBe(5000.0)
        ->and((float) $check->expected_return)->toBe(420.0)
        ->and((float) $check->actual_return)->toBe(410.0)
        ->and((float) $check->variance)->toBe(-10.0)
        ->and(onHandAt($ready['packing']->id, $ready['store']))->toBe(460.0);

    $difference = Difference::query()->sole();

    expect($difference->kind)->toBe(DifferenceKind::BAGS_SHORT)
        ->and((float) $difference->quantity)->toBe(10.0)
        ->and($difference->state)->toBe(DifferenceState::OPEN)
        ->and($difference->shift_id)->toBe($shift->id);
});

it('hands out once when the same key is sent twice', function (): void {
    $ready = materialFactory();
    $shift = WaterFactoryHelper::draftShift($ready['company'], $ready);
    $before = Operation::withoutGlobalScopes()->count();

    foreach ([1, 2] as $attempt) {
        app(MaterialCheck::class)->issue($shift, [
            ['product_id' => $ready['packing']->id, 'quantity' => 100],
        ], 'same-key');
    }

    expect(MaterialIssue::query()->count())->toBe(1)
        ->and(Operation::withoutGlobalScopes()->count())->toBe($before + 1)
        ->and(onHandAt($ready['packing']->id, $ready['floor']))->toBe(100.0);
});

it('keeps a recount as a new check and replaces the open difference', function (): void {
    $ready = materialFactory();
    $shift = submittedShift($ready, finished: 4500, waste: 80);
    $service = app(MaterialCheck::class);

    $first = $service->receiveReturn($shift, [['product_id' => $ready['packing']->id, 'quantity' => 410]], 'count-1')['bag_check'];
    $second = $service->receiveReturn($shift, [['product_id' => $ready['packing']->id, 'quantity' => 10]], 'count-2')['bag_check'];

    expect($second->replaces_id)->toBe($first->id)
        ->and((float) $second->actual_return)->toBe(420.0)
        ->and((float) $second->variance)->toBe(0.0)
        ->and((float) $first->refresh()->variance)->toBe(-10.0)
        ->and(Difference::query()->sole()->state)->toBe(DifferenceState::REPLACED);

    expect(fn () => $first->forceFill(['variance' => 0])->save())->toThrow(LogicException::class);
    expect(fn () => $first->delete())->toThrow(LogicException::class);
});

it('refuses a recount once a manager decided the difference', function (): void {
    $ready = materialFactory();
    $shift = submittedShift($ready, finished: 4500, waste: 80);
    $service = app(MaterialCheck::class);

    $service->receiveReturn($shift, [['product_id' => $ready['packing']->id, 'quantity' => 410]], 'count-a');
    Difference::query()->sole()->forceFill(['state' => DifferenceState::WRITTEN_OFF])->save();

    expect(fn () => $service->receiveReturn($shift, [['product_id' => $ready['packing']->id, 'quantity' => 5]], 'count-b'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.bag-check-decided'));

    expect(BagCheck::query()->count())->toBe(1);
});

it('refuses fractions, negatives and more bags than the store holds', function (): void {
    $ready = materialFactory();
    $shift = WaterFactoryHelper::draftShift($ready['company'], $ready);
    $service = app(MaterialCheck::class);

    foreach (['2.5', -1, 0, 'ten'] as $i => $quantity) {
        expect(fn () => $service->issue($shift, [['product_id' => $ready['packing']->id, 'quantity' => $quantity]], 'bad-'.$i))
            ->toThrow(ValidationException::class, __('water-factory::exceptions.whole-bags'));
    }

    expect(fn () => $service->issue($shift, [['product_id' => $ready['packing']->id, 'quantity' => 6000]], 'too-many'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-enough-in-store', [
            'product'   => $ready['packing']->name,
            'available' => '5050',
        ]));

    expect(MaterialIssue::query()->count())->toBe(0);
});

it('hands out only while the shift is open and takes returns only after submit', function (): void {
    $ready = materialFactory();
    $draft = WaterFactoryHelper::draftShift($ready['company'], $ready);
    $service = app(MaterialCheck::class);

    expect(fn () => $service->receiveReturn($draft, [['product_id' => $ready['packing']->id, 'quantity' => 1]], 'early'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.materials-shift-not-submitted'));

    $draft->forceFill(['state' => 'submitted'])->save();

    expect(fn () => $service->issue($draft, [['product_id' => $ready['packing']->id, 'quantity' => 1]], 'late'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.materials-shift-not-open'));
});

it('refuses another company\'s shift, a user without the permission and a company without the material check', function (): void {
    $ready = materialFactory();
    $theirShift = WaterFactoryHelper::draftShift($ready['company'], $ready);
    $mine = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $service = app(MaterialCheck::class);
    $line = [['product_id' => $ready['packing']->id, 'quantity' => 1]];

    FilamentHelper::actingAsCompanyUser($mine, MATERIAL_PERMISSIONS);

    expect(fn () => $service->issue($theirShift, $line, 'foreign'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.other-company'));

    FilamentHelper::actingAsCompanyUser($ready['company'], ['view_water_factory_shift']);

    expect(fn () => $service->issue($theirShift, $line, 'no-permission'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-allowed'));

    $standard = WaterFactoryHelper::factory($mine);
    $standardShift = WaterFactoryHelper::draftShift($mine, $standard);
    FilamentHelper::actingAsCompanyUser($mine, MATERIAL_PERMISSIONS);

    expect(fn () => $service->issue($standardShift, [['product_id' => $standard['packing']->id, 'quantity' => 1]], 'part-off'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.part-off'));

    expect(MaterialIssue::query()->withoutGlobalScopes()->count())->toBe(0);
});

it('hands out bags from the shift page and hides the buttons where the material check is off', function (): void {
    $ready = materialFactory();
    $shift = WaterFactoryHelper::draftShift($ready['company'], $ready);

    Livewire::test(ViewShift::class, ['record' => $shift->id])
        ->assertActionVisible('issueMaterials')
        ->assertActionHidden('returnMaterials')
        ->callAction('issueMaterials', ['bags' => 12, 'rolls' => [$ready['filmLot']->id]])
        ->assertHasNoActionErrors();

    expect(onHandAt($ready['packing']->id, $ready['floor']))->toBe(12.0)
        ->and(onHandAt($ready['film']->id, $ready['floor'], $ready['filmLot']->id))->toBe(50.0);

    $standardCompany = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $standard = WaterFactoryHelper::factory($standardCompany);
    $standardShift = WaterFactoryHelper::draftShift($standardCompany, $standard);
    FilamentHelper::actingAsCompanyUser($standardCompany, MATERIAL_PERMISSIONS);

    Livewire::test(ViewShift::class, ['record' => $standardShift->id])
        ->assertActionHidden('issueMaterials');
});

it('shows who started the shift and when on the shift page', function (): void {
    $ready = materialFactory();
    $shift = WaterFactoryHelper::draftShift($ready['company'], $ready);
    $starter = auth()->user();
    $shift->forceFill(['operator_id' => $starter->id])->save();

    Livewire::test(ViewShift::class, ['record' => $shift->id])
        ->assertSee(__('water-factory::filament/clusters/water-factory/resources/shift.form.fields.started-by'))
        ->assertSee($starter->name)
        ->assertSee(__('water-factory::filament/clusters/water-factory/resources/shift.form.fields.started-at'));
});

it('warns when a shift used more film than was handed out, and never refuses it', function (): void {
    $ready = materialFactory();
    $shift = WaterFactoryHelper::draftShift($ready['company'], $ready, ['film_used_kg' => 56]);

    app(MaterialCheck::class)->issue($shift, [
        ['product_id' => $ready['film']->id, 'lot_id' => $ready['filmLot']->id],
    ], 'issue-film');

    expect(app(MaterialCheck::class)->filmBeyondIssued($shift->refresh()))->toBe(6.0);

    $shift->forceFill(['film_used_kg' => 45])->save();

    expect(app(MaterialCheck::class)->filmBeyondIssued($shift->refresh()))->toBe(0.0);

    $standardCompany = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $standard = WaterFactoryHelper::factory($standardCompany);
    $standardShift = WaterFactoryHelper::draftShift($standardCompany, $standard, ['film_used_kg' => 500]);

    expect(app(MaterialCheck::class)->filmBeyondIssued($standardShift))->toBe(0.0);
});

it('confirms a saved shift edit', function (): void {
    $ready = materialFactory();
    FilamentHelper::actingAsCompanyUser($ready['company'], array_merge(MATERIAL_PERMISSIONS, ['update_water_factory_shift']));
    $shift = WaterFactoryHelper::draftShift($ready['company'], $ready);

    Livewire::test(EditShift::class, ['record' => $shift->id])
        ->fillForm(['notes' => 'Belt slipped twice'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified(__('water-factory::filament/clusters/water-factory/resources/shift.saved'));
});
