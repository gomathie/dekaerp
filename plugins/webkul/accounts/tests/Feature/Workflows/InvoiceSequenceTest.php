<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Webkul\Account\Enums\MoveType;
use Webkul\PluginManager\Models\Plugin;
use Webkul\PluginManager\Package;
use Webkul\Support\Models\Sequence;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * Covers the v1.6.0 sequence port.
 *
 * Numbering used to be "{prefix}/{database id}", which left gaps whenever a
 * row was deleted and could not be reset or configured. It is now drawn from
 * the sequences table. Nothing else in the suite asserts document numbering,
 * so a regression here would otherwise ship silently - and an invoice number
 * is not a cosmetic detail.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'accounts'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    AccountHelper::actingAsAdmin();

    $this->income = AccountHelper::account('income');
    $this->partner = AccountHelper::partner();
});

it('numbers a posted invoice from a sequence rather than its database id', function () {
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $this->partner);
    AccountHelper::productLine($invoice, $this->income, qty: 1, priceUnit: 100);

    AccountHelper::post($invoice);

    $name = $invoice->refresh()->name;

    expect($name)->not->toBeEmpty()
        ->and($name)->not->toBe('/')
        // The id is what the old scheme used; a number drawn from the sequence
        // must not simply be it.
        ->and($name)->not->toEndWith('/'.$invoice->id);
});

it('creates a sequence scoped to the journal and its company', function () {
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $this->partner);
    AccountHelper::productLine($invoice, $this->income, qty: 1, priceUnit: 100);

    AccountHelper::post($invoice);

    $journal = $invoice->refresh()->journal;

    $sequence = Sequence::withoutGlobalScopes()
        ->where('scope_type', $journal->getMorphClass())
        ->where('scope_id', $journal->id)
        ->first();

    expect($sequence)->not->toBeNull()
        ->and($sequence->company_id)->toBe($journal->company_id);
});

it('advances the counter so two invoices never share a number', function () {
    $first = AccountHelper::invoice(MoveType::OUT_INVOICE, $this->partner);
    AccountHelper::productLine($first, $this->income, qty: 1, priceUnit: 100);
    AccountHelper::post($first);

    $second = AccountHelper::invoice(MoveType::OUT_INVOICE, $this->partner);
    AccountHelper::productLine($second, $this->income, qty: 1, priceUnit: 100);
    AccountHelper::post($second);

    expect($first->refresh()->name)->not->toBe($second->refresh()->name);
});

/**
 * Posts a customer invoice dated $date and returns its number's digits.
 */
function postInvoiceDated(string $date, $partner, $income): array
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $partner, overrides: [
        'date'         => $date,
        'invoice_date' => $date,
    ]);
    AccountHelper::productLine($invoice, $income, qty: 1, priceUnit: 100);
    AccountHelper::post($invoice);

    $name = (string) $invoice->refresh()->name;
    preg_match('/(\d+)$/', $name, $matches);

    return [$name, (int) $matches[1]];
}

/**
 * UF-037 (upstream #1796): one counter per sequence restarted at 1 whenever
 * a document was dated in another year. A late December invoice entered in
 * January took the year's first number again, and so did the next January
 * invoice.
 */
it('keeps each year\'s numbering when a back-dated invoice is posted in the new year', function () {
    $this->travelTo('2026-12-20 10:00:00');
    [$december, $decemberNo] = postInvoiceDated('2026-12-20', $this->partner, $this->income);

    $this->travelTo('2027-01-05 10:00:00');
    [$january, $januaryNo] = postInvoiceDated('2027-01-05', $this->partner, $this->income);
    [$late, $lateNo] = postInvoiceDated('2026-12-31', $this->partner, $this->income);
    [$nextJanuary, $nextJanuaryNo] = postInvoiceDated('2027-01-06', $this->partner, $this->income);

    expect(collect([$december, $january, $late, $nextJanuary])->unique())->toHaveCount(4)
        ->and($late)->toContain('2026')
        ->and($lateNo)->toBe($decemberNo + 1)
        ->and($nextJanuary)->toContain('2027')
        ->and($nextJanuaryNo)->toBe($januaryNo + 1);
});

it('numbers a back-dated invoice above the documents of its year that the counter never saw', function () {
    $this->travelTo('2026-03-01 10:00:00');
    [, $firstNo] = postInvoiceDated('2026-03-01', $this->partner, $this->income);
    [, $secondNo] = postInvoiceDated('2026-03-02', $this->partner, $this->income);

    $this->travelTo('2027-01-05 10:00:00');
    postInvoiceDated('2027-01-05', $this->partner, $this->income);

    // A sequence written before this fix has no counter for 2026.
    Sequence::withoutGlobalScopes()->update(['period_numbers' => null]);

    [$late, $lateNo] = postInvoiceDated('2026-12-31', $this->partner, $this->income);

    expect($late)->toContain('2026')
        ->and($lateNo)->toBe(max($firstNo, $secondNo) + 1);
});

it('does not hand out a number an invoice already has when the next number was lowered by hand', function () {
    $this->travelTo('2026-06-01 10:00:00');
    [$first] = postInvoiceDated('2026-06-01', $this->partner, $this->income);
    [, $secondNo] = postInvoiceDated('2026-06-02', $this->partner, $this->income);

    Sequence::withoutGlobalScopes()->update(['next_number' => 1]);

    [$third, $thirdNo] = postInvoiceDated('2026-06-03', $this->partner, $this->income);

    expect($third)->not->toBe($first)
        ->and($thirdNo)->toBe($secondNo + 1);
});

it('continues from documents that already exist rather than restarting at one', function () {
    // The production case: invoices numbered under the old scheme are already
    // in the table when the sequence is first created. initialFromNames()
    // reads the highest trailing number and starts above it, so a fresh
    // sequence must not hand back a number an existing document already uses.
    $existing = AccountHelper::invoice(MoveType::OUT_INVOICE, $this->partner);
    AccountHelper::productLine($existing, $this->income, qty: 1, priceUnit: 100);
    AccountHelper::post($existing);

    $existingName = $existing->refresh()->name;

    // Drop the sequence so the next post has to build one from scratch,
    // exactly as it will on the first post after this port is deployed.
    Sequence::withoutGlobalScopes()->delete();

    $next = AccountHelper::invoice(MoveType::OUT_INVOICE, $this->partner);
    AccountHelper::productLine($next, $this->income, qty: 1, priceUnit: 100);
    AccountHelper::post($next);

    expect($next->refresh()->name)->not->toBe($existingName);
});
