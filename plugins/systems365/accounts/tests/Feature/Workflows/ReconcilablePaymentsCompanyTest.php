<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\MoveLine;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * UF-044b review (2026-12-18): Add in the invoice totals box lists the
 * contact's outstanding credits from `Move::getReconcilablePayments()`. That
 * query had no company filter, so in "All companies" mode, with a shared
 * contact and account, another company's credit was offered and could be
 * reconciled with this company's invoice. Only the invoice's own company's
 * lines are offered now.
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

it('offers only the invoice company\'s outstanding credits under Add', function () {
    $partner = AccountHelper::partner();

    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $partner);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 100);
    AccountHelper::post($invoice);

    $credit = AccountHelper::invoice(MoveType::OUT_REFUND, $partner);
    AccountHelper::productLine($credit, AccountHelper::account('income'), qty: 1, priceUnit: 40);
    AccountHelper::post($credit);

    $offered = fn (): array => collect($invoice->refresh()->getReconcilablePayments()['lines'])->pluck('move_id')->all();

    expect($offered())->toContain($credit->id);

    // The same credit, filed under another company (a shared contact and a
    // shared account, as "All companies" mode shows them).
    $otherCompany = Company::factory()->create(['currency_id' => AccountHelper::company()->currency_id]);

    DB::table('accounts_account_move_lines')->where('move_id', $credit->id)->update(['company_id' => $otherCompany->id]);
    DB::table('accounts_account_moves')->where('id', $credit->id)->update(['company_id' => $otherCompany->id]);

    session([CompanyContext::SCOPE_MODE_SESSION_KEY => CompanyContext::SCOPE_MODE_ALL]);
    app()->forgetInstance(CompanyContext::class);

    // The scope really shows the other company's credit, so only the new
    // filter can keep it out of the list.
    expect(MoveLine::query()->where('move_id', $credit->id)->exists())->toBeTrue();

    expect($offered())->not->toContain($credit->id);
});
