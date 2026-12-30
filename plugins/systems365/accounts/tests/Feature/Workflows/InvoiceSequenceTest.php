<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Support\Models\Sequence;
use Systems365\Support\Services\SequenceFormatUpgrade;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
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
 * Posts a customer invoice dated $date in the given sales journal and
 * returns its number and the number's digits. Each test passes one journal
 * because AccountHelper::invoice() otherwise makes a new journal, and so a
 * new sequence, per invoice; the name is cleared because the factory
 * sometimes fills one, and a named move is never numbered.
 */
function postInvoiceDated(string $date, $partner, $income, $journal): array
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $partner, $journal, overrides: [
        'name'         => null,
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
 *
 * Expectation changed on purpose, 2026-12-07 (owner: "INV-260411 where the
 * 26 is the year"): the year is now the two digits after the dash, so the
 * year checks read "-26" and "-27" where they read "2026" and "2027".
 */
it('keeps each year\'s numbering when a back-dated invoice is posted in the new year', function () {
    $this->journal = AccountHelper::saleJournal();

    $this->travelTo('2026-12-20 10:00:00');
    [$december, $decemberNo] = postInvoiceDated('2026-12-20', $this->partner, $this->income, $this->journal);

    $this->travelTo('2027-01-05 10:00:00');
    [$january, $januaryNo] = postInvoiceDated('2027-01-05', $this->partner, $this->income, $this->journal);
    [$late, $lateNo] = postInvoiceDated('2026-12-31', $this->partner, $this->income, $this->journal);
    [$nextJanuary, $nextJanuaryNo] = postInvoiceDated('2027-01-06', $this->partner, $this->income, $this->journal);

    expect(collect([$december, $january, $late, $nextJanuary])->unique())->toHaveCount(4)
        ->and($late)->toStartWith($this->journal->code.'-26')
        ->and($lateNo)->toBe($decemberNo + 1)
        ->and($nextJanuary)->toStartWith($this->journal->code.'-27')
        ->and($nextJanuaryNo)->toBe($januaryNo + 1);
});

it('numbers a back-dated invoice above the documents of its year that the counter never saw', function () {
    $this->journal = AccountHelper::saleJournal();

    $this->travelTo('2026-03-01 10:00:00');
    [, $firstNo] = postInvoiceDated('2026-03-01', $this->partner, $this->income, $this->journal);
    [, $secondNo] = postInvoiceDated('2026-03-02', $this->partner, $this->income, $this->journal);

    $this->travelTo('2027-01-05 10:00:00');
    postInvoiceDated('2027-01-05', $this->partner, $this->income, $this->journal);

    // A sequence written before this fix has no counter for 2026.
    Sequence::withoutGlobalScopes()->update(['period_numbers' => null]);

    [$late, $lateNo] = postInvoiceDated('2026-12-31', $this->partner, $this->income, $this->journal);

    expect($late)->toStartWith($this->journal->code.'-26')
        ->and($lateNo)->toBe(max($firstNo, $secondNo) + 1);
});

it('does not hand out a number an invoice already has when the next number was lowered by hand', function () {
    $this->journal = AccountHelper::saleJournal();

    $this->travelTo('2026-06-01 10:00:00');
    [$first] = postInvoiceDated('2026-06-01', $this->partner, $this->income, $this->journal);
    [, $secondNo] = postInvoiceDated('2026-06-02', $this->partner, $this->income, $this->journal);

    Sequence::withoutGlobalScopes()->update(['next_number' => 1]);

    [$third, $thirdNo] = postInvoiceDated('2026-06-03', $this->partner, $this->income, $this->journal);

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

/*
|--------------------------------------------------------------------------
| The modern layout (owner decision, 2026-12-07)
|--------------------------------------------------------------------------
| "INV-260411 where the 26 is the year": letters, a dash, the two-digit
| year, then the counter with at least four digits. Every company, from the
| next release. Numbers already issued keep their layout and the counter
| continues after them.
*/

function journalSequence(Journal $journal, string $variant = ''): Sequence
{
    return Sequence::withoutGlobalScopes()
        ->where('scope_type', $journal->getMorphClass())
        ->where('scope_id', $journal->id)
        ->where('variant', $variant)
        ->firstOrFail();
}

/** Gives a posted invoice the number an earlier layout or an import left on it. */
function renumberInvoice(string $from, string $to, Journal $journal): void
{
    DB::table('accounts_account_moves')
        ->where('journal_id', $journal->id)
        ->where('name', $from)
        ->update(['name' => $to]);
}

it('numbers an invoice with the journal letters, the two-digit year and a four-digit counter', function () {
    $journal = AccountHelper::saleJournal();

    $this->travelTo('2026-06-01 10:00:00');
    [$first] = postInvoiceDated('2026-06-01', $this->partner, $this->income, $journal);
    [$second] = postInvoiceDated('2026-06-02', $this->partner, $this->income, $journal);

    expect($first)->toBe($journal->code.'-260001')
        ->and($second)->toBe($journal->code.'-260002')
        // Read from the sequence, no longer a second builder ("XX/2026").
        ->and(Move::withoutGlobalScopes()->where('journal_id', $journal->id)->where('name', $first)->value('sequence_prefix'))
        ->toBe($journal->code.'-26');
});

it('numbers a credit note in the same layout with R before the letters', function () {
    $journal = AccountHelper::saleJournal();
    $journal->update(['refund_sequence' => true]);

    $this->travelTo('2026-06-01 10:00:00');

    $creditNote = AccountHelper::invoice(MoveType::OUT_REFUND, $this->partner, $journal, overrides: [
        'name'         => null,
        'date'         => '2026-06-01',
        'invoice_date' => '2026-06-01',
    ]);

    expect($creditNote->refresh()->name)->toBe('R'.$journal->code.'-260001');
});

it('continues the year in the new layout after a number in the old one, when existing companies are moved over', function () {
    $journal = AccountHelper::saleJournal();

    $this->travelTo('2026-11-30 10:00:00');

    // The sequence as every company has it before the release.
    journalSequence($journal)->update([
        'prefix'      => $journal->code.'-%(year)-',
        'padding'     => 5,
        'next_number' => 411,
    ]);

    [$old] = postInvoiceDated('2026-11-30', $this->partner, $this->income, $journal);

    // As migrate does: nobody signed in.
    CompanyHelper::asNobody(fn () => app(SequenceFormatUpgrade::class)->run());

    [$new] = postInvoiceDated('2026-12-01', $this->partner, $this->income, $journal);

    // A second run changes nothing: the counter is not moved or restarted.
    CompanyHelper::asNobody(fn () => app(SequenceFormatUpgrade::class)->run());

    [$next] = postInvoiceDated('2026-12-02', $this->partner, $this->income, $journal);

    expect($old)->toBe($journal->code.'-2026-00411')
        ->and($new)->toBe($journal->code.'-260412')
        ->and($next)->toBe($journal->code.'-260413')
        // The number already issued is not rewritten.
        ->and(Move::withoutGlobalScopes()->where('journal_id', $journal->id)->where('name', $old)->exists())->toBeTrue();
});

it('starts a new counter above the old-layout numbers its year already has', function (string $oldLayout) {
    $journal = AccountHelper::saleJournal();

    $this->travelTo('2026-06-01 10:00:00');
    [$issued] = postInvoiceDated('2026-06-01', $this->partner, $this->income, $journal);
    renumberInvoice($issued, sprintf($oldLayout, $journal->code), $journal);

    // No counter knows about it: the documents alone must be enough.
    journalSequence($journal)->delete();

    [$next] = postInvoiceDated('2026-06-02', $this->partner, $this->income, $journal);

    expect($next)->toBe($journal->code.'-260412');
})->with([
    'the layout until 2026-12-07' => ['%s-2026-00411'],
    'the layout before sequences' => ['%s/2026/411'],
]);

it('never hands out a number at or below the highest its year has in either layout', function () {
    $journal = AccountHelper::saleJournal();

    $this->travelTo('2026-06-01 10:00:00');
    [$first] = postInvoiceDated('2026-06-01', $this->partner, $this->income, $journal);
    [$second] = postInvoiceDated('2026-06-02', $this->partner, $this->income, $journal);
    renumberInvoice($first, $journal->code.'-2026-00420', $journal);
    renumberInvoice($second, $journal->code.'-260415', $journal);

    journalSequence($journal)->update(['next_number' => 1]);

    // Above the old layout's 420, although the new layout only reached 415.
    [$third] = postInvoiceDated('2026-06-03', $this->partner, $this->income, $journal);

    journalSequence($journal)->update(['next_number' => 1]);

    // And now above the new layout's own 421.
    [$fourth] = postInvoiceDated('2026-06-04', $this->partner, $this->income, $journal);

    expect($third)->toBe($journal->code.'-260421')
        ->and($fourth)->toBe($journal->code.'-260422');
});

it('keeps counting past 9999 and still reads the longer numbers back', function () {
    $journal = AccountHelper::saleJournal();

    $this->travelTo('2026-06-01 10:00:00');
    journalSequence($journal)->update(['next_number' => 9999]);

    [$last] = postInvoiceDated('2026-06-01', $this->partner, $this->income, $journal);
    [$over] = postInvoiceDated('2026-06-02', $this->partner, $this->income, $journal);

    journalSequence($journal)->update(['next_number' => 1]);

    [$after] = postInvoiceDated('2026-06-03', $this->partner, $this->income, $journal);

    expect($last)->toBe($journal->code.'-269999')
        ->and($over)->toBe($journal->code.'-2610000')
        ->and($after)->toBe($journal->code.'-2610001');
});

it('gives a back-dated invoice its own year in the new layout, above that year\'s old-layout numbers', function () {
    $journal = AccountHelper::saleJournal();

    $this->travelTo('2026-12-20 10:00:00');
    [$december] = postInvoiceDated('2026-12-20', $this->partner, $this->income, $journal);
    renumberInvoice($december, $journal->code.'-2026-00411', $journal);

    $this->travelTo('2027-01-05 10:00:00');
    [$january] = postInvoiceDated('2027-01-05', $this->partner, $this->income, $journal);

    // The counters as an older release left them: nothing kept for 2026.
    Sequence::withoutGlobalScopes()->update(['period_numbers' => null]);

    [$late] = postInvoiceDated('2026-12-31', $this->partner, $this->income, $journal);
    [$nextJanuary] = postInvoiceDated('2027-01-06', $this->partner, $this->income, $journal);

    expect($january)->toBe($journal->code.'-270001')
        ->and($late)->toBe($journal->code.'-260412')
        ->and($nextJanuary)->toBe($journal->code.'-270002');
});

it('is not moved by an imported number that only looks alike', function () {
    $journal = AccountHelper::saleJournal();

    $this->travelTo('2026-06-01 10:00:00');
    [$first] = postInvoiceDated('2026-06-01', $this->partner, $this->income, $journal);

    // An imported document keeps its own number (Zoho import, protected).
    // Five digits after the year is a number this sequence never writes
    // below 10000, so it can neither collide nor push the series forward.
    renumberInvoice($first, $journal->code.'-2600412', $journal);
    journalSequence($journal)->update(['next_number' => 1]);

    [$next] = postInvoiceDated('2026-06-02', $this->partner, $this->income, $journal);

    expect($next)->toBe($journal->code.'-260001');
});

/**
 * UF-047 (upstream #1890): a customer invoice was booked, and numbered, on the
 * day it was typed, not on its invoice date.
 */
it('books a back-dated customer invoice on its invoice date and numbers it in that year', function () {
    $journal = AccountHelper::saleJournal();

    $this->travelTo('2027-01-03 10:00:00');

    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $this->partner, $journal, overrides: [
        'name'         => null,
        'date'         => '2027-01-03',
        'invoice_date' => '2026-12-30',
    ]);
    AccountHelper::productLine($invoice, $this->income, qty: 1, priceUnit: 100);
    AccountHelper::post($invoice);

    $invoice->refresh();

    expect($invoice->date->toDateString())->toBe('2026-12-30')
        ->and($invoice->name)->toStartWith($journal->code.'-26');
});

it('keeps the accounting date a vendor bill was given', function () {
    $bill = AccountHelper::invoice(MoveType::IN_INVOICE, $this->partner, overrides: [
        'date'         => '2026-12-05',
        'invoice_date' => '2026-12-01',
    ]);

    expect($bill->refresh()->date->toDateString())->toBe('2026-12-05');
});
