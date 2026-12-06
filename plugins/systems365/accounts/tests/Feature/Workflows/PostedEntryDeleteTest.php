<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Models\Move;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * UF-039 (upstream #1726): a posted manual journal entry could be deleted,
 * removing amounts already in the books. `Move`'s deleting hook now refuses
 * any posted move (`Move::isDeletable()`), whoever acts. A posted entry in a
 * locked month still answers with the lock message (LockDateTest).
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

function balancedEntry(): Move
{
    $entry = AccountHelper::journalEntry();
    AccountHelper::entryLine($entry, AccountHelper::account('income'), debit: 0, credit: 50);
    AccountHelper::entryLine($entry, AccountHelper::account('expense'), debit: 50, credit: 0);

    return $entry->refresh();
}

it('refuses to delete a posted journal entry, even for a super admin', function () {
    $entry = AccountHelper::post(balancedEntry());

    expect($entry->refresh()->state)->toBe(MoveState::POSTED)
        ->and($entry->isDeletable())->toBeFalse();

    expect(fn () => $entry->delete())
        ->toThrow(ValidationException::class, __('accounts::models/move.delete-refused'));

    expect(Move::withoutGlobalScopes()->whereKey($entry->id)->exists())->toBeTrue();
});

it('deletes a posted entry once it is reset to draft', function () {
    $entry = AccountHelper::post(balancedEntry());

    AccountHelper::resetToDraft($entry->refresh());

    expect($entry->refresh()->isDeletable())->toBeTrue();

    $entry->delete();

    expect(Move::withoutGlobalScopes()->whereKey($entry->id)->exists())->toBeFalse();
});
