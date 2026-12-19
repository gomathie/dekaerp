<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\Payment;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * UF-044d (upstream #1728): reversing an entry that was matched to an invoice
 * (Reverse on a journal entry always cancels) deleted the match bare. The
 * invoice stayed Paid with nothing due while the ledger said the customer
 * still owed it. `MoveWorkflow::reverse()` now unreconciles through the
 * Reconciler, as `resetToDraft()` does. Found with it: the reversal of a
 * journal entry repeated the entry's amounts instead of reversing them,
 * because posting recomputed the flipped balance from the unflipped debit
 * and credit; `reverse()` now swaps those too.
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
});

it('leaves the invoice not paid and the ledger consistent after reversing the entry that paid it', function () {
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, AccountHelper::partner());
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 23);
    AccountHelper::post($invoice);
    AccountHelper::pay($invoice);

    expect($invoice->refresh()->payment_state)->not->toBe(PaymentState::NOT_PAID)
        ->and((float) $invoice->amount_residual)->toBe(0.0);

    $receivable = $invoice->lines
        ->first(fn (MoveLine $line) => $line->account?->account_type === AccountType::ASSET_RECEIVABLE)
        ->account;

    $entry = Payment::withoutGlobalScopes()->latest('id')->firstOrFail()->move;

    $reversal = AccountHelper::reverseAndCancel($entry);

    $invoice->refresh();

    expect($reversal->refresh()->state)->toBe(MoveState::POSTED)
        ->and($invoice->payment_state)->toBe(PaymentState::NOT_PAID)
        ->and((float) $invoice->amount_residual)->toBe(23.0);

    // The ledger agrees with the invoice: on the receivable account the three
    // entries (invoice, reversed entry, reversal) leave 23 owed and 23 open.
    $lines = MoveLine::query()->withoutGlobalScopes()
        ->where('account_id', $receivable->id)
        ->whereIn('move_id', [$invoice->id, $entry->id, $reversal->id])
        ->get();

    // The reversal really reverses: the payment credited the receivable, so
    // its reversal debits it. Flipping only the balance was undone on posting,
    // and the reversal repeated the credit.
    $reversalLine = $lines->firstWhere('move_id', $reversal->id);

    expect((float) $reversalLine->debit)->toBe(23.0)
        ->and((float) $reversalLine->credit)->toBe(0.0)
        ->and(round((float) $lines->sum('balance'), 2))->toBe(23.0)
        ->and(round((float) $lines->sum('amount_residual'), 2))->toBe(23.0);
});
