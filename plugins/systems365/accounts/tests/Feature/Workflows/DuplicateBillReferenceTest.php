<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Support\DuplicateBillReference;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * UF-047 (upstream #1893; owner 2026-12-29: warn, still allow): the same
 * vendor invoice could be entered, posted and paid twice with no warning.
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

    $this->expense = AccountHelper::account('expense');
    $this->vendor = AccountHelper::partner();
});

function billWithReference($vendor, $expense, string $reference)
{
    $bill = AccountHelper::invoice(MoveType::IN_INVOICE, $vendor, overrides: ['reference' => $reference]);
    AccountHelper::productLine($bill, $expense, qty: 1, priceUnit: 50);

    return $bill->refresh();
}

it('warns about another bill of the same vendor with the same reference, ignoring case, and still posts it', function () {
    $first = billWithReference($this->vendor, $this->expense, 'DUP-REF-1');
    AccountHelper::post($first);

    $second = billWithReference($this->vendor, $this->expense, ' dup-ref-1 ');

    expect(DuplicateBillReference::others($second)->pluck('id')->all())->toBe([$first->id])
        ->and(DuplicateBillReference::warning($second))->toContain('dup-ref-1');

    AccountHelper::post($second);

    expect($second->refresh()->state)->toBe(MoveState::POSTED);
});

it('does not warn for another vendor, a cancelled bill or a bill without a reference', function () {
    $otherVendor = AccountHelper::partner();

    billWithReference($otherVendor, $this->expense, 'REF-9');

    $cancelled = billWithReference($this->vendor, $this->expense, 'REF-9');
    DB::table('accounts_account_moves')->where('id', $cancelled->id)->update(['state' => MoveState::CANCEL->value]);

    $bill = billWithReference($this->vendor, $this->expense, 'REF-9');
    $blank = billWithReference($this->vendor, $this->expense, '');

    expect(DuplicateBillReference::others($bill))->toBeEmpty()
        ->and(DuplicateBillReference::others($blank))->toBeEmpty();
});
