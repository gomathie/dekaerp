<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\BankStatement;
use Systems365\Account\Models\BankStatementLine;
use Systems365\Account\Models\Journal;
use Systems365\Accounting\Exceptions\CannotReconcile;
use Systems365\Accounting\Filament\Exports\StatementTemplateExport;
use Systems365\Accounting\Services\BankReconciliation;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../accounts/tests/Helpers/AccountHelper.php';

/**
 * The DEKA statement file (user-approved layout, 2026-11-25): one template
 * for every cash, bank and Mobile Money journal, imported without column
 * mapping. Every refusal pins its message.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounting');

    DB::table('plugins')->whereIn('name', ['accounts', 'accounting'])->update([
        'is_installed' => true,
        'is_active'    => true,
        'updated_at'   => now(),
    ]);

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    FilamentHelper::actingAs([BankReconciliation::PERMISSION]);

    $this->service = app(BankReconciliation::class);
    $this->journal = AccountHelper::bankJournal();
    $this->currency = AccountHelper::currency()->name;
});

/**
 * @param  list<string>  $transactions  CSV lines after the header row
 */
function dekaStatementCsv(string $currency, string $opening, string $closing, array $transactions): string
{
    $path = tempnam(sys_get_temp_dir(), 'deka-statement-');

    file_put_contents($path, implode("\n", array_merge([
        'Account,Main bank',
        "Opening balance,{$opening},Closing balance,{$closing},Currency,{$currency}",
        'Statement from,2026-11-01,to,2026-11-30',
        'Date,Description,Reference,Partner,Money in,Money out,Balance',
    ], $transactions))."\n");

    return $path;
}

it('fills the template with the account\'s name and currency', function () {
    $rows = $this->service->templateRows($this->journal);

    expect($rows[0])->toBe(['Account', $this->journal->name])
        ->and($rows[1])->toBe(['Opening balance', '', 'Closing balance', '', 'Currency', $this->currency])
        ->and($rows[3])->toBe(['Date', 'Description', 'Reference', 'Partner', 'Money in', 'Money out', 'Balance'])
        ->and((new StatementTemplateExport($rows))->array())->toBe($rows);
});

it('writes a journal name a spreadsheet would run as a formula as plain text', function () {
    $this->journal->forceFill(['name' => '=HYPERLINK("x")'])->saveQuietly();

    expect($this->service->templateRows($this->journal->refresh())[0][1])->toBe("'=HYPERLINK(\"x\")");
});

it('imports a template file without column mapping and keeps its balances', function () {
    $result = $this->service->importUpload($this->journal, dekaStatementCsv($this->currency, '1000.00', '1150.50', [
        '2026-11-02,Customer payment,REF-1,Ama Mensah,200.50,,1200.50',
        '2026-11-03,Bank fee,REF-2,,,50.00,1150.50',
    ]), 'csv', []);

    $statement = $result['statement'];
    $lines = BankStatementLine::query()->where('statement_id', $statement->id)->orderBy('sort')->get();

    expect($result['imported'])->toBe(2)
        ->and($result['duplicates'])->toBe(0)
        ->and((float) $statement->balance_start)->toBe(1000.0)
        ->and((float) $statement->balance_end_real)->toBe(1150.5)
        ->and($lines->map(fn (BankStatementLine $line): float => (float) $line->amount)->all())->toBe([200.5, -50.0])
        ->and($lines[0]->payment_reference)->toBe('Customer payment')
        ->and($lines[0]->partner_name)->toBe('Ama Mensah')
        ->and(collect($this->service->balances())->first(fn (array $card): bool => $card['journal']->id === $this->journal->id)['statement'])->toBe(1150.5);
});

it('refuses a statement that does not add up and names the difference', function () {
    $this->service->importUpload($this->journal, dekaStatementCsv($this->currency, '1000.00', '1200.00', [
        '2026-11-02,Customer payment,REF-1,,150.00,,',
    ]), 'csv', []);
})->throws(CannotReconcile::class, 'The statement does not add up: opening balance 1000.00 plus money in 150.00 minus money out 0.00 is 1150.00, but the closing balance is 1200.00 (difference 50.00).');

it('refuses a statement in another currency than the account', function () {
    $this->service->importUpload($this->journal, dekaStatementCsv('XYZ', '0', '10.00', [
        '2026-11-02,Deposit,REF-1,,10.00,,',
    ]), 'csv', []);
})->throws(CannotReconcile::class, 'This statement is in XYZ');

it('does not import a reference twice when the same file comes back', function () {
    $transactions = ['2026-11-02,Deposit,REF-1,,10.00,,', '2026-11-03,Deposit,REF-2,,5.00,,'];

    $this->service->importUpload($this->journal, dekaStatementCsv($this->currency, '0', '15.00', $transactions), 'csv', []);

    $second = $this->service->importUpload($this->journal, dekaStatementCsv($this->currency, '0', '25.00', array_merge($transactions, [
        '2026-11-04,Deposit,REF-3,,10.00,,',
    ])), 'csv', []);

    expect($second['imported'])->toBe(1)
        ->and($second['duplicates'])->toBe(2)
        ->and(BankStatementLine::query()->where('journal_id', $this->journal->id)->count())->toBe(3);

    expect(fn () => $this->service->importUpload($this->journal, dekaStatementCsv($this->currency, '0', '15.00', $transactions), 'csv', []))
        ->toThrow(CannotReconcile::class, 'Every line of this file is already imported');
});

it('refuses a cell a spreadsheet would run as a formula', function () {
    $this->service->importUpload($this->journal, dekaStatementCsv($this->currency, '0', '10.00', [
        '2026-11-02,=cmd|calc,REF-1,,10.00,,',
    ]), 'csv', []);
})->throws(CannotReconcile::class, 'Line 5: Description starts with a character that spreadsheets run as a formula.');

it('refuses an amount written with a comma or a currency sign', function () {
    $this->service->importUpload($this->journal, dekaStatementCsv($this->currency, '0', '10.00', [
        '2026-11-02,Deposit,REF-1,,GHS10,,',
    ]), 'csv', []);
})->throws(CannotReconcile::class, 'Line 5: Money in cannot be read.');

it('neither describes nor imports into another company\'s account', function () {
    $other = Company::factory()->create();
    $foreign = Journal::factory()->create([
        'type'               => JournalType::BANK,
        'company_id'         => $other->id,
        'currency_id'        => $other->currency_id,
        'default_account_id' => Account::factory()->create(['account_type' => AccountType::ASSET_CASH])->id,
    ]);

    CompanyHelper::actingAsCompanyUser($this->journal->company_id, [BankReconciliation::PERMISSION]);

    expect(fn () => $this->service->templateRows($foreign->id))
        ->toThrow(CannotReconcile::class, 'You cannot reconcile this bank account.')
        ->and(fn () => $this->service->importUpload($foreign, dekaStatementCsv($this->currency, '0', '10.00', ['2026-11-02,Deposit,REF-1,,10.00,,']), 'csv', []))
        ->toThrow(CannotReconcile::class, 'You cannot reconcile this bank account.')
        ->and(BankStatement::withoutGlobalScopes()->where('journal_id', $foreign->id)->exists())->toBeFalse();
});

it('names the template download in every language', function () {
    $key = 'accounting::filament/clusters/accounting/pages/bank-reconciliation.template.label';

    foreach (['en', 'ar', 'es', 'fr', 'pt_BR', 'ru', 'sw'] as $locale) {
        app()->setLocale($locale);

        expect(__($key))->not->toBe($key)->and(__($key))->not->toBe('');
    }
});
