<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Models\CompanySetting as AccountCompanySetting;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Services\QuickPayment;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Security\Services\RoleTemplateProvisioner;
use Systems365\WaterFactory\Enums\DifferenceKind;
use Systems365\WaterFactory\Enums\DifferenceState;
use Systems365\WaterFactory\Models\Difference;
use Systems365\WaterFactory\Services\DifferenceDecisions;
use Systems365\WaterFactory\Services\FactoryDays;
use Systems365\WaterFactory\Services\FlowSetup;
use Systems365\WaterFactory\Services\GateCollections;
use Systems365\WaterFactory\Services\GateSales;

require_once __DIR__.'/../Helpers/GateHelper.php';

/**
 * Plan 13 GF-9 (§6.7, D-GF-12): a manager decides each difference once,
 * with a reason. Money leaves the handover journal to the write-off account
 * or a person's receivable; bags and water are counted to what was found.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    WaterFactoryHelper::install();
});

const DECIDER = [
    GateCollections::PERMISSION_RECORD, GateCollections::PERMISSION_HANDOVER, GateSales::PERMISSION_SELL,
    GateSales::PERMISSION_LOAD, 'create_invoice_payment', FactoryDays::PERMISSION_CLOSE, DifferenceDecisions::PERMISSION,
];

/** @return array<string, mixed> */
function decisionFactory(bool $writeOffAccount = true): array
{
    $ready = gateFactory(1000);

    FilamentHelper::actingAsCompanyUser($ready['company'], ['page_water_factory_manage_settings']);
    app(FlowSetup::class)->apply($ready['company'], ['security_collections' => true, 'day_close' => true, 'truck_deliveries' => false]);
    FilamentHelper::actingAsCompanyUser($ready['company'], DECIDER);

    $ready['writeOff'] = array_key_first(QuickPayment::expenseAccounts($ready['company']->id));

    if ($writeOffAccount) {
        AccountCompanySetting::withoutGlobalScopes()
            ->firstOrNew(['company_id' => $ready['company']->id])
            ->forceFill(['write_off_account_id' => $ready['writeOff']])
            ->save();
    }

    return $ready;
}

function moneyShort(array $ready, float $recorded = 300, float $counted = 280): Difference
{
    $collection = app(GateCollections::class)->record($ready['company'], ['amount' => $recorded, 'method' => 'cash'], 'c-'.$recorded);
    $handover = app(GateCollections::class)->handover($ready['company'], [$collection->id], $counted, $ready['cash'], 'h-'.$recorded);

    return Difference::withoutGlobalScopes()->findOrFail($handover->difference_id);
}

function lineOn(int $moveId, int $accountId): ?MoveLine
{
    return MoveLine::withoutGlobalScopes()->where('move_id', $moveId)->where('account_id', $accountId)->first();
}

it('writes a money shortage off out of the handover journal', function (): void {
    $ready = decisionFactory();
    $difference = moneyShort($ready);
    $cashAccount = (int) Journal::withoutGlobalScopes()->findOrFail($ready['cash'])->default_account_id;

    $decided = app(DifferenceDecisions::class)->decide($difference, DifferenceDecisions::WRITE_OFF, 'Lost at the gate');

    expect($decided->state)->toBe(DifferenceState::WRITTEN_OFF)
        ->and($decided->decision_reason)->toBe('Lost at the gate')
        ->and($decided->decided_by_id)->toBe(auth()->id())
        ->and((float) lineOn($decided->account_move_id, (int) $ready['writeOff'])->debit)->toBe(20.0)
        ->and((float) lineOn($decided->account_move_id, $cashAccount)->credit)->toBe(20.0);
});

it('charges a money shortage to a member of the company', function (): void {
    $ready = decisionFactory();
    $difference = moneyShort($ready);

    $decided = app(DifferenceDecisions::class)->decide($difference, DifferenceDecisions::CHARGE, 'Short at handover', auth()->id());

    $debit = MoveLine::withoutGlobalScopes()->where('move_id', $decided->account_move_id)->where('debit', '>', 0)->first();

    expect($decided->state)->toBe(DifferenceState::CHARGED)
        ->and($decided->charged_user_id)->toBe(auth()->id())
        ->and((float) $debit->debit)->toBe(20.0)
        ->and((int) $debit->account_id)->not->toBe((int) $ready['writeOff']);
});

it('decides a difference only once', function (): void {
    $ready = decisionFactory();
    $difference = moneyShort($ready);

    app(DifferenceDecisions::class)->decide($difference, DifferenceDecisions::WRITE_OFF, 'First');

    expect(fn () => app(DifferenceDecisions::class)->decide($difference, DifferenceDecisions::WRITE_OFF, 'Again'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.difference-decided'));
});

it('refuses a blank reason, a person from outside the company and a missing write-off account', function (): void {
    $ready = decisionFactory(writeOffAccount: false);
    $difference = moneyShort($ready);

    expect(fn () => app(DifferenceDecisions::class)->decide($difference, DifferenceDecisions::WRITE_OFF, '  '))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.decision-reason'))
        ->and(fn () => app(DifferenceDecisions::class)->decide($difference, DifferenceDecisions::CHARGE, 'x', 999999))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.charge-person'))
        ->and(fn () => app(DifferenceDecisions::class)->decide($difference, DifferenceDecisions::WRITE_OFF, 'x'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.decision-write-off-account'))
        ->and($difference->refresh()->state)->toBe(DifferenceState::OPEN);
});

it('counts the floor down for a water shortage and refuses to charge a surplus', function (): void {
    $ready = decisionFactory();
    $location = (int) $ready['warehouse']->lot_stock_location_id;
    $onHand = fn (): float => (float) ProductQuantity::withoutGlobalScopes()
        ->where('product_id', $ready['sachet']->id)->where('location_id', $location)->sum('quantity');

    $day = app(FactoryDays::class)->close($ready['company'], now(), 0);
    $short = Difference::query()->forceCreate([
        'company_id'  => $ready['company']->id, 'kind' => DifferenceKind::WATER_SHORT,
        'source_type' => $day::class, 'source_id' => $day->id, 'quantity' => 20,
    ]);
    $before = $onHand();

    app(DifferenceDecisions::class)->decide($short, DifferenceDecisions::WRITE_OFF, 'Burst bags');

    expect($onHand())->toBe($before - 20);

    $over = Difference::query()->forceCreate([
        'company_id'  => $ready['company']->id, 'kind' => DifferenceKind::WATER_OVER,
        'source_type' => $short->source_type, 'source_id' => $short->source_id, 'quantity' => 5,
    ]);

    expect(fn () => app(DifferenceDecisions::class)->decide($over, DifferenceDecisions::CHARGE, 'x', auth()->id()))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.charge-over'));
});

it('undoes a written-off money shortage with the mirror entry and opens it to be decided again', function (): void {
    $ready = decisionFactory();
    $difference = moneyShort($ready);
    $cashAccount = (int) Journal::withoutGlobalScopes()->findOrFail($ready['cash'])->default_account_id;

    $decided = app(DifferenceDecisions::class)->decide($difference, DifferenceDecisions::WRITE_OFF, 'Wrong call');
    $undone = app(DifferenceDecisions::class)->undo($decided, 'The guard paid it back');

    expect($undone->state)->toBe(DifferenceState::OPEN)
        ->and($undone->account_move_id)->toBeNull()
        ->and($undone->decision_reason)->toBeNull()
        ->and($undone->undo_reason)->toBe('The guard paid it back')
        ->and($undone->undone_by_id)->toBe(auth()->id())
        ->and((float) lineOn($undone->undo_move_id, (int) $ready['writeOff'])->credit)->toBe(20.0)
        ->and((float) lineOn($undone->undo_move_id, $cashAccount)->debit)->toBe(20.0);

    $again = app(DifferenceDecisions::class)->decide($undone, DifferenceDecisions::CHARGE, 'Charged after all', auth()->id());

    expect($again->state)->toBe(DifferenceState::CHARGED);
});

it('puts the stock back when a water decision is undone, and refuses a blank reason, an open difference or no right', function (): void {
    $ready = decisionFactory();
    $location = (int) $ready['warehouse']->lot_stock_location_id;
    $onHand = fn (): float => (float) ProductQuantity::withoutGlobalScopes()
        ->where('product_id', $ready['sachet']->id)->where('location_id', $location)->sum('quantity');

    $day = app(FactoryDays::class)->close($ready['company'], now(), 0);
    $short = Difference::query()->forceCreate([
        'company_id'  => $ready['company']->id, 'kind' => DifferenceKind::WATER_SHORT,
        'source_type' => $day::class, 'source_id' => $day->id, 'quantity' => 20,
    ]);
    $before = $onHand();

    expect(fn () => app(DifferenceDecisions::class)->undo($short, 'x'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.difference-not-decided'));

    app(DifferenceDecisions::class)->decide($short, DifferenceDecisions::WRITE_OFF, 'Burst bags');

    expect(fn () => app(DifferenceDecisions::class)->undo($short, ' '))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.undo-reason'));

    app(DifferenceDecisions::class)->undo($short, 'Counted again, nothing burst');

    expect($onHand())->toBe($before)
        ->and($short->refresh()->state)->toBe(DifferenceState::OPEN);

    app(DifferenceDecisions::class)->decide($short, DifferenceDecisions::WRITE_OFF, 'Burst after all');
    FilamentHelper::actingAsCompanyUser($ready['company'], [GateCollections::PERMISSION_RECORD]);

    expect(fn () => app(DifferenceDecisions::class)->undo($short, 'x'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-allowed'));
});

it('edits a mistaken decision in one step and keeps the old one when the new one is refused', function (): void {
    $ready = decisionFactory();
    $difference = moneyShort($ready);

    $decided = app(DifferenceDecisions::class)->decide($difference, DifferenceDecisions::WRITE_OFF, 'Wrong call');
    $firstMove = $decided->account_move_id;

    expect(fn () => app(DifferenceDecisions::class)->change($decided, DifferenceDecisions::CHARGE, 'Charge the guard', 999999))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.charge-person'));

    $kept = $decided->refresh();

    expect($kept->state)->toBe(DifferenceState::WRITTEN_OFF)
        ->and($kept->account_move_id)->toBe($firstMove);

    $changed = app(DifferenceDecisions::class)->change($kept, DifferenceDecisions::CHARGE, 'Charge the guard', auth()->id());

    expect($changed->state)->toBe(DifferenceState::CHARGED)
        ->and($changed->charged_user_id)->toBe(auth()->id())
        ->and($changed->decision_reason)->toBe('Charge the guard')
        ->and($changed->undo_move_id)->not->toBeNull()
        ->and($changed->account_move_id)->not->toBe($firstMove);
});

it('refuses someone without the decide right', function (): void {
    $ready = decisionFactory();
    $difference = moneyShort($ready);

    FilamentHelper::actingAsCompanyUser($ready['company'], [GateCollections::PERMISSION_RECORD]);

    expect(fn () => app(DifferenceDecisions::class)->decide($difference, DifferenceDecisions::WRITE_OFF, 'x'))
        ->toThrow(ValidationException::class, __('water-factory::exceptions.not-allowed'));
});

it('generates the decide permission and gives it to the factory manager only', function (): void {
    FilamentHelper::bootAdminPanel();

    $generated = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => array_column($resource['permissions'] ?? [], 'key'))
        ->all();

    $extras = RoleTemplateProvisioner::EXTRA_PERMISSIONS;

    expect($generated)->toContain('view_any_water_factory_difference', DifferenceDecisions::PERMISSION)
        ->and($extras['Factory manager'])->toContain(DifferenceDecisions::PERMISSION)
        ->and($extras['Production operator'])->not->toContain(DifferenceDecisions::PERMISSION)
        ->and($extras['Cashier'])->not->toContain(DifferenceDecisions::PERMISSION);
});
