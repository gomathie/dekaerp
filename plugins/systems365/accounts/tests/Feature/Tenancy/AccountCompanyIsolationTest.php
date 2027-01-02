<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\MoveLine;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Support\Exceptions\CrossCompanyException;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * UF-046a (upstream #1894, #1883): "shared" meant "no company the user can
 * see". The companies subquery is narrowed to the user's memberships, so an
 * account linked only to another client's company looked unlinked and was
 * offered in every picker to a user restricted to one company. Shared now
 * means no company at all, and a line refuses another company's account.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'accounts'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
    SecurityHelper::disableUserEvents();
});

afterEach(fn () => SecurityHelper::restoreUserEvents());

it('hides and refuses another company\'s accounts for a user restricted to one company', function () {
    $own = AccountHelper::company();
    $other = Company::factory()->create();

    $shared = AccountHelper::account('income');
    $ownAccount = AccountHelper::account('income');
    $foreign = AccountHelper::account('income');

    DB::table('accounts_account_companies')->insert([
        ['account_id' => $ownAccount->id, 'company_id' => $own->id],
        ['account_id' => $foreign->id, 'company_id' => $other->id],
    ]);

    CompanyHelper::actingAsCompanyUser($own);

    $visible = Account::query()->pluck('id');

    expect($visible)->toContain($shared->id)
        ->toContain($ownAccount->id)
        ->not->toContain($foreign->id);

    $owned = Account::withoutGlobalScopes()->where(owned_by_company($own->id))->pluck('id');

    expect($owned)->toContain($shared->id)->not->toContain($foreign->id);

    // A product-type line with no product keeps the account it is given
    // (with a product, or with no display type, the account is recomputed).
    $entry = AccountHelper::journalEntry();
    $line = fn (Account $account) => MoveLine::factory()->create([
        'move_id'      => $entry->id,
        'display_type' => DisplayType::PRODUCT,
        'product_id'   => null,
        'partner_id'   => null,
        'account_id'   => $account->id,
        'debit'        => 10,
        'credit'       => 0,
        'currency_id'  => $entry->currency_id,
        'company_id'   => $own->id,
    ]);

    expect(fn () => $line($foreign))->toThrow(CrossCompanyException::class);

    expect($line($ownAccount)->account_id)->toBe($ownAccount->id);
});

it('keeps a deleted company\'s accounts out of every other company', function () {
    $own = AccountHelper::company();
    $deleted = Company::factory()->create();

    $ownAccount = AccountHelper::account('income');
    $orphan = AccountHelper::account('income');

    DB::table('accounts_account_companies')->insert([
        ['account_id' => $ownAccount->id, 'company_id' => $own->id],
        ['account_id' => $orphan->id, 'company_id' => $deleted->id],
    ]);

    // Blue Springs, 2027-01-02 (Sentry DEKAERP-36): once its only company
    // was soft-deleted, an account counted as shared and a gate sale's
    // invoice picked it, then the cross-company guard refused the sale.
    $deleted->delete();

    CompanyHelper::actingAsCompanyUser($own);

    expect(Account::query()->pluck('id'))->toContain($ownAccount->id)->not->toContain($orphan->id)
        ->and(Account::withoutGlobalScopes()->where(owned_by_company($own->id))->pluck('id'))->not->toContain($orphan->id);
});
