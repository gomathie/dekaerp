<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Services\AccountingSetupService;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * TRACE365, 2026-11-19: no invoice could be marked paid. Accounting setup
 * copied the bank and cash journals without their payment method lines, and
 * a journal with none cannot register a payment.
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
    AccountHelper::company();
});

/** @return array<string, int> journal type => method line count */
function paymentMethodLinesByJournalType(int $companyId): array
{
    return DB::table('accounts_journals')
        ->leftJoin('accounts_payment_method_lines', 'accounts_payment_method_lines.journal_id', '=', 'accounts_journals.id')
        ->where('accounts_journals.company_id', $companyId)
        ->whereIn('accounts_journals.type', ['bank', 'cash'])
        ->groupBy('accounts_journals.type')
        ->selectRaw('accounts_journals.type, count(accounts_payment_method_lines.id) as lines')
        ->pluck('lines', 'type')
        ->map(fn ($count) => (int) $count)
        ->all();
}

it('gives a newly set-up company payment methods on its bank and cash journals', function () {
    $company = Company::factory()->create();

    expect(app(AccountingSetupService::class)->setUp($company))->toBeTrue();

    $lines = paymentMethodLinesByJournalType($company->id);

    expect($lines['bank'] ?? 0)->toBeGreaterThan(0)
        ->and($lines['cash'] ?? 0)->toBeGreaterThan(0);
});

it('sets up accounting for a company created through the company page and onboarding', function () {
    // CR-6, 2026-12-03: onboarding saves security's Company subclass, whose
    // events never reached the accounts observer, so new clients got no
    // journals. Created here exactly as CompanyOnboarding::create() does.
    // phpunit.xml turns automatic setup off for every other test.
    config(['app.accounting_auto_setup' => true]);

    $company = Systems365\Security\Models\Company::query()->create([
        'name'        => 'Page-created Company',
        'currency_id' => AccountHelper::company()->currency_id,
    ]);

    $lines = paymentMethodLinesByJournalType($company->id);

    expect($lines['bank'] ?? 0)->toBeGreaterThan(0)
        ->and($lines['cash'] ?? 0)->toBeGreaterThan(0);
});

it('sets up accounting for companies onboarded before the fix, once', function () {
    // Created while automatic setup is off: the state CR-6 left behind.
    $company = Company::factory()->create();
    expect(paymentMethodLinesByJournalType($company->id))->toBe([]);

    config(['app.accounting_auto_setup' => true]);

    $migration = require __DIR__.'/../../../database/migrations/2026_12_03_000001_set_up_accounting_for_companies_created_by_onboarding.php';
    $migration->up();
    $journals = DB::table('accounts_journals')->where('company_id', $company->id)->count();
    $migration->up();

    expect($journals)->toBeGreaterThan(0)
        ->and(DB::table('accounts_journals')->where('company_id', $company->id)->count())->toBe($journals);
});

it('backfills manual payment in and out on bank and cash journals that have none, once', function () {
    $company = Company::factory()->create();
    app(AccountingSetupService::class)->setUp($company);

    $journalIds = DB::table('accounts_journals')->where('company_id', $company->id)->whereIn('type', ['bank', 'cash'])->pluck('id');
    DB::table('accounts_payment_method_lines')->whereIn('journal_id', $journalIds)->delete();

    $migration = require __DIR__.'/../../../database/migrations/2026_11_19_000001_backfill_payment_method_lines_for_bank_and_cash_journals.php';
    $migration->up();
    $migration->up();

    foreach ($journalIds as $journalId) {
        $types = DB::table('accounts_payment_method_lines')
            ->join('accounts_payment_methods', 'accounts_payment_methods.id', '=', 'accounts_payment_method_lines.payment_method_id')
            ->where('accounts_payment_method_lines.journal_id', $journalId)
            ->pluck('accounts_payment_methods.payment_type')
            ->sort()
            ->values()
            ->all();

        expect($types)->toBe(['inbound', 'outbound']);
    }
});

it('sets up accounting for a company as soon as it is created', function () {
    config(['app.accounting_auto_setup' => true]);

    $company = Company::factory()->create();

    expect(app(AccountingSetupService::class)->isSetUp($company))->toBeTrue()
        ->and(paymentMethodLinesByJournalType($company->id)['bank'] ?? 0)->toBeGreaterThan(0);
});

it('leaves a created company alone when automatic setup is off', function () {
    config(['app.accounting_auto_setup' => false]);

    $company = Company::factory()->create();

    expect(app(AccountingSetupService::class)->isSetUp($company))->toBeFalse();
});
