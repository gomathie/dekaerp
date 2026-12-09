<?php

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Systems365\Support\Enums\SequenceResetFrequency;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Sequence;
use Systems365\Support\Services\SequenceFormatUpgrade;
use Systems365\Support\Services\SequenceService;

require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';

/**
 * Owner decision, 2026-12-07: "INV-260411 where the 26 is the year", for
 * every document and every company at the next release. The layout is
 * SequenceService::modernFormat(); SequenceFormatUpgrade moves the
 * sequences companies already have and leaves customised ones alone.
 * Nobody is signed in here, as when `migrate` runs.
 */
beforeEach(function () {
    TestBootstrapHelper::ensureERPInstalled();

    $this->company = Company::factory()->create(['is_active' => true]);
});

function numberingRow(Company $company, array $attributes): Sequence
{
    return Sequence::query()->create([
        'name'            => 'Test numbering',
        'padding'         => 5,
        'step'            => 1,
        'next_number'     => 412,
        'reset_frequency' => SequenceResetFrequency::YEARLY,
        'company_id'      => $company->id,
        ...$attributes,
    ]);
}

function layoutOf(Sequence $sequence): array
{
    $sequence->refresh();

    return [$sequence->prefix, $sequence->padding, $sequence->reset_frequency, $sequence->next_number];
}

it('writes the letters, a dash, the two-digit year and a counter of at least four digits', function () {
    $sequence = numberingRow($this->company, ['code' => 'test.modern', 'next_number' => 411, ...SequenceService::modernFormat('INV')]);
    $date = CarbonImmutable::parse('2026-12-07');

    expect($sequence->consumeNumber($date))->toBe('INV-260411')
        ->and($sequence->prefixFor($date))->toBe('INV-26')
        ->and($sequence->formatNumber(1, $date))->toBe('INV-260001')
        ->and($sequence->formatNumber(9999, $date))->toBe('INV-269999')
        ->and($sequence->formatNumber(10000, $date))->toBe('INV-2610000');
});

it('moves a sequence in the software\'s old layout to the modern one and keeps its next number', function (array $old, string $prefix) {
    $sequence = numberingRow($this->company, $old);

    app(SequenceFormatUpgrade::class)->run();

    expect(layoutOf($sequence))->toBe([$prefix, 4, SequenceResetFrequency::YEARLY, 412]);
})->with([
    'a journal (INV-2026-00411)'          => [['scope_type' => 'test-journal', 'scope_id' => 1, 'prefix' => 'INV-%(year)-'], 'INV-%(y)'],
    'a credit note variant'               => [['scope_type' => 'test-journal', 'scope_id' => 1, 'variant' => 'refund', 'prefix' => 'RINV-%(year)-'], 'RINV-%(y)'],
    'expenses (EXP/2026/00411)'           => [['code' => 'accounts.expense', 'prefix' => 'EXP/%(year)/'], 'EXP-%(y)'],
    'a company\'s own letters'            => [['scope_type' => 'test-journal', 'scope_id' => 1, 'prefix' => 'FACT-%(year)-'], 'FACT-%(y)'],
    'sales orders (SO-00411)'             => [['code' => 'sales.order', 'prefix' => 'SO-', 'reset_frequency' => SequenceResetFrequency::NEVER], 'SO-%(y)'],
    'purchase orders (PO-00411)'          => [['code' => 'purchases.order', 'prefix' => 'PO-', 'reset_frequency' => SequenceResetFrequency::NEVER], 'PO-%(y)'],
    // The software wrote SO/ and PO/ until commit dcc6b2d9dc; production's
    // shared counters were still those after v1.20.0 (2026-12-10).
    'sales orders, older (SO/00411)'      => [['code' => 'sales.order', 'prefix' => 'SO/', 'reset_frequency' => SequenceResetFrequency::NEVER], 'SO-%(y)'],
    'purchase orders, older (PO/00411)'   => [['code' => 'purchases.order', 'prefix' => 'PO/', 'reset_frequency' => SequenceResetFrequency::NEVER], 'PO-%(y)'],
    'scrap, older (SP/00411)'             => [['code' => 'inventories.scrap', 'prefix' => 'SP/', 'reset_frequency' => SequenceResetFrequency::NEVER], 'SP-%(y)'],
    'manufacturing orders (MO-00411)'     => [['code' => 'manufacturing.order', 'prefix' => 'MO-', 'reset_frequency' => SequenceResetFrequency::NEVER], 'MO-%(y)'],
    'scrap (SP-00411)'                    => [['code' => 'inventories.scrap', 'prefix' => 'SP-', 'reset_frequency' => SequenceResetFrequency::NEVER], 'SP-%(y)'],
    'a warehouse transfer (WH/IN/00411)'  => [['scope_type' => 'test-operation-type', 'scope_id' => 1, 'prefix' => 'WH/IN/', 'reset_frequency' => SequenceResetFrequency::NEVER], 'WH-IN-%(y)'],
    'a transfer type without a warehouse' => [['scope_type' => 'test-operation-type', 'scope_id' => 1, 'prefix' => 'IN/', 'reset_frequency' => SequenceResetFrequency::NEVER], 'IN-%(y)'],
]);

it('leaves a customised sequence exactly as the company set it', function (array $custom) {
    $sequence = numberingRow($this->company, $custom);
    $before = [...layoutOf($sequence), $sequence->suffix, $sequence->step];

    app(SequenceFormatUpgrade::class)->run();

    expect([...layoutOf($sequence), $sequence->suffix, $sequence->step])->toBe($before);
})->with([
    'a suffix'                           => [['code' => 'test.custom', 'prefix' => 'INV-%(year)-', 'suffix' => '-GH']],
    'another padding'                    => [['code' => 'test.custom', 'prefix' => 'INV-%(year)-', 'padding' => 6]],
    'another step'                       => [['code' => 'test.custom', 'prefix' => 'INV-%(year)-', 'step' => 2]],
    'a month in the prefix'              => [['code' => 'test.custom', 'prefix' => 'INV-%(year)-%(month)-', 'reset_frequency' => SequenceResetFrequency::MONTHLY]],
    'a year that does not restart'       => [['code' => 'test.custom', 'prefix' => 'INV-%(year)-', 'reset_frequency' => SequenceResetFrequency::NEVER]],
    'mixed separators'                   => [['code' => 'test.custom', 'prefix' => 'INV/%(year)-']],
    'a two-digit year already'           => [['code' => 'test.custom', 'prefix' => 'INV/%(y)/']],
    'its own letters on sales orders'    => [['code' => 'sales.order', 'prefix' => 'QT-', 'reset_frequency' => SequenceResetFrequency::NEVER]],
    'a counter the software never wrote' => [['code' => 'test.custom', 'prefix' => 'ABC-', 'reset_frequency' => SequenceResetFrequency::NEVER]],
    'a sequence continued from Zoho'     => [['scope_type' => 'test-journal', 'scope_id' => 1, 'prefix' => 'INV-', 'padding' => 6, 'reset_frequency' => SequenceResetFrequency::NEVER]],
    'no prefix'                          => [['code' => 'test.custom', 'prefix' => null, 'reset_frequency' => SequenceResetFrequency::NEVER]],
]);

it('changes nothing when the migration runs a second time', function () {
    $sequence = numberingRow($this->company, ['code' => 'sales.order', 'prefix' => 'SO-', 'reset_frequency' => SequenceResetFrequency::NEVER, 'next_number' => 13]);
    $migration = require __DIR__.'/../../../database/migrations/2026_12_07_000001_move_sequences_to_the_modern_number_layout.php';

    $migration->up();

    // The first number after the release continues the counter.
    $first = $sequence->refresh()->consumeNumber(CarbonImmutable::parse('2026-12-10'));
    $afterFirstRun = $sequence->refresh()->getAttributes();

    $migration->up();

    expect($first)->toBe('SO-260013')
        ->and($sequence->refresh()->getAttributes())->toBe($afterFirstRun)
        ->and(app(SequenceFormatUpgrade::class)->run()['converted'])->toBe(0);
});

it('continues a counter that had no year into the modern layout and restarts it the next year', function () {
    $sequence = numberingRow($this->company, ['code' => 'purchases.order', 'prefix' => 'PO-', 'reset_frequency' => SequenceResetFrequency::NEVER, 'next_number' => 13]);

    app(SequenceFormatUpgrade::class)->run();
    $sequence->refresh();

    expect($sequence->consumeNumber(CarbonImmutable::parse('2026-12-10')))->toBe('PO-260013')
        ->and($sequence->consumeNumber(CarbonImmutable::parse('2026-12-11')))->toBe('PO-260014')
        ->and($sequence->consumeNumber(CarbonImmutable::parse('2027-01-04')))->toBe('PO-270001');
});

it('skips a company that refuses the write, moves the others, and can do the skipped one later', function () {
    $readOnly = Company::factory()->create(['is_active' => true]);

    $open = numberingRow($this->company, ['code' => 'accounts.expense', 'prefix' => 'EXP/%(year)/']);
    $locked = numberingRow($readOnly, ['code' => 'accounts.expense', 'prefix' => 'EXP/%(year)/']);
    $lockedToo = numberingRow($readOnly, ['code' => 'sales.order', 'prefix' => 'SO-', 'reset_frequency' => SequenceResetFrequency::NEVER]);

    // What platform billing's read-only guard does to a write with no user
    // (trial ended, invoice overdue): a ValidationException from the save.
    $refusing = true;
    Sequence::updating(function (Sequence $sequence) use (&$refusing, $readOnly, $lockedToo): void {
        // The second row, so the first one's change has to be rolled back.
        if ($refusing && $sequence->is($lockedToo) && $sequence->company_id === $readOnly->id) {
            throw ValidationException::withMessages(['company_id' => 'This company is read-only.']);
        }
    });

    $result = app(SequenceFormatUpgrade::class)->run();

    expect($result['skipped_companies'])->toContain($readOnly->id)
        ->and($result['skipped_companies'])->not->toContain($this->company->id)
        ->and($open->refresh()->prefix)->toBe('EXP-%(y)')
        ->and($locked->refresh()->prefix)->toBe('EXP/%(year)/')
        ->and($lockedToo->refresh()->prefix)->toBe('SO-');

    $refusing = false;

    expect(app(SequenceFormatUpgrade::class)->convertCompany($readOnly->id))->toBe(2)
        ->and($locked->refresh()->prefix)->toBe('EXP-%(y)')
        ->and($lockedToo->refresh()->prefix)->toBe('SO-%(y)');
});

/**
 * Sequence rows stand in for documents here: support has no document of its
 * own, and a sequence has what the reader needs (a name and a company).
 */
it('reads the numbers already used for the counter\'s own company only', function () {
    $other = Company::factory()->create(['is_active' => true]);

    $document = fn (Company $company, string $name, int $id) => Sequence::query()->create([
        'scope_type' => 'test-document',
        'scope_id'   => $id,
        'name'       => $name,
        'company_id' => $company->id,
    ]);

    $year = now()->format('y');
    $document($other, "TST-{$year}0500", 1);
    $document($this->company, "TST-{$year}0007", 2);

    $defaults = [
        'name' => 'Test order',
        ...SequenceService::modernFormat('TST'),
        'initial_from' => Sequence::withoutGlobalScopes()->where('scope_type', 'test-document'),
    ];

    SequenceService::ensure('test.order', $this->company->id, $defaults);
    SequenceService::ensure('test.order', $other->id, $defaults);

    // The other company's TST-260500 must not move this company's counter.
    expect(SequenceService::next('test.order', $this->company->id, $defaults))->toBe("TST-{$year}0008")
        ->and(SequenceService::next('test.order', $other->id, $defaults))->toBe("TST-{$year}0501");
});

it('starts a new sequence in the modern layout at one, not at the digits of an existing number', function () {
    Sequence::query()->create([
        'scope_type' => 'test-document',
        'scope_id'   => 1,
        'name'       => 'OLD-00900',
        'company_id' => $this->company->id,
    ]);

    $sequence = SequenceService::ensure('test.fresh', $this->company->id, [
        ...SequenceService::modernFormat('NEW'),
        'initial_from' => Sequence::withoutGlobalScopes()->where('scope_type', 'test-document'),
    ]);

    expect($sequence->next_number)->toBe(1)
        ->and([$sequence->prefix, $sequence->padding, $sequence->reset_frequency])
        ->toBe(['NEW-%(y)', 4, SequenceResetFrequency::YEARLY]);
});
