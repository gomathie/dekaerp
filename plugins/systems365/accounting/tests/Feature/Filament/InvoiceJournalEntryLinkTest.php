<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\MoveType;
use Systems365\Accounting\Filament\Actions\ViewJournalEntryAction;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginAccess;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../accounts/tests/Helpers/AccountHelper.php';

/**
 * IZ-7 (invoice parity plan, Zoho's "View journal entry"): offered on a posted invoice
 * only to someone who may open journal entries in a company with
 * Accounting. Contributed by Accounting, so Accounts never names it.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounting');

    DB::table('plugins')->whereIn('name', ['accounts', 'accounting'])->update(['is_installed' => true, 'is_active' => true, 'updated_at' => now()]);
    Package::$plugins = Plugin::all()->keyBy('name');
    FilamentHelper::bootAdminPanel();
    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    AccountHelper::actingAsAdmin();

    foreach (['accounts', 'accounting'] as $plugin) {
        DB::table('company_plugin')->updateOrInsert([
            'company_id' => AccountHelper::company()->id,
            'plugin_id'  => DB::table('plugins')->where('name', $plugin)->value('id'),
        ]);
    }

    PluginAccess::flush();
});

it('links a posted invoice to its journal entry only for someone who may open journal entries', function () {
    $draft = AccountHelper::invoice(MoveType::OUT_INVOICE);
    AccountHelper::productLine($draft, AccountHelper::account('income'), qty: 1, priceUnit: 50);

    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 50);
    $posted = AccountHelper::post($invoice);

    FilamentHelper::actingAs(['view_any_accounting_journal::entry', 'view_accounting_journal::entry']);

    expect(ViewJournalEntryAction::offeredFor($posted))->toBeTrue()
        ->and(ViewJournalEntryAction::offeredFor($draft))->toBeFalse();

    FilamentHelper::actingAs(['view_any_account_invoice', 'view_account_invoice']);

    expect(ViewJournalEntryAction::offeredFor($posted))->toBeFalse();
});
