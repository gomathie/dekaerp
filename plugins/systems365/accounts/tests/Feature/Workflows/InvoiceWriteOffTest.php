<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\WriteOffAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ViewInvoice;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\CompanySetting;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Services\InvoiceWriteOff;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Models\Role;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * IZ-6 (invoice parity plan, Zoho's "Write off"): a company administrator closes what
 * is left on a posted customer invoice against the expense account the
 * company chose once for write-offs (IZ-D3), with a reason. One general-journal entry, reconciled with the invoice; the
 * amount is the invoice's own balance, never a figure from the form.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    DB::table('plugins')->where('name', 'accounts')->update(['is_installed' => true, 'is_active' => true]);
    Package::$plugins = Plugin::all()->keyBy('name');
    AccountHelper::actingAsAdmin();
    DB::table('company_plugin')->updateOrInsert([
        'company_id' => AccountHelper::company()->id,
        'plugin_id'  => DB::table('plugins')->where('name', 'accounts')->value('id'),
    ]);
    PluginAccess::flush();
    URL::resolveMissingNamedRoutesUsing(fn () => '#');
    AccountHelper::generalJournal();
});

function writeOffInvoice(float $price = 200): Move
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: $price);

    return AccountHelper::post($invoice)->refresh();
}

function chooseWriteOffAccount(Account $account, ?int $companyId = null): void
{
    CompanySetting::withoutGlobalScopes()
        ->firstOrNew(['company_id' => $companyId ?? AccountHelper::company()->id])
        ->forceFill(['write_off_account_id' => $account->id])
        ->save();
}

function actAsWriteOffAdmin(int $companyId): void
{
    $user = FilamentHelper::actingAs(['view_any_account_invoice', 'view_account_invoice', 'update_account_invoice']);
    $user->assignRole(Role::findOrCreate(Role::COMPANY_ADMIN, 'web'));
    $user->allowedCompanies()->sync([$companyId]);
    $user->forceFill(['default_company_id' => $companyId])->saveQuietly();
    session([CompanyContext::SESSION_KEY => [$companyId]]);
    app()->forgetInstance(CompanyContext::class);
}

it('writes off the balance of a part-paid invoice in one reconciled entry on the company\'s account', function () {
    $invoice = writeOffInvoice(200);
    AccountHelper::bankJournal();
    AccountHelper::pay($invoice, 150);
    $expense = AccountHelper::account('expense');
    chooseWriteOffAccount($expense);

    $entry = app(InvoiceWriteOff::class)->writeOff($invoice->refresh(), 'Customer closed the business');

    $invoice->refresh();
    $debit = MoveLine::withoutGlobalScopes()->where('move_id', $entry->id)->where('account_id', $expense->id)->first();

    expect($entry->move_type)->toBe(MoveType::ENTRY)
        ->and($entry->state)->toBe(MoveState::POSTED)
        ->and((float) $debit->debit)->toBe(50.0)
        ->and($invoice->payment_state)->toBeIn([PaymentState::PAID, PaymentState::IN_PAYMENT])
        ->and((float) $invoice->amount_residual)->toBe(0.0);

    expect(fn () => app(InvoiceWriteOff::class)->writeOff($invoice, 'Again'))
        ->toThrow(ValidationException::class, __(InvoiceWriteOff::LANG.'.refused'));
});

it('refuses to write off until the company has chosen its write-off account', function () {
    $invoice = writeOffInvoice();

    expect(InvoiceWriteOff::accountIdFor((int) $invoice->company_id))->toBeNull()
        ->and(fn () => app(InvoiceWriteOff::class)->writeOff($invoice, 'Bad debt'))
        ->toThrow(ValidationException::class, __(InvoiceWriteOff::LANG.'.no-account'));

    expect(Move::withoutGlobalScopes()->where('move_type', MoveType::ENTRY)->count())->toBe(0);
});

it('ignores a stored write-off account from another company or no longer an expense account', function () {
    $invoice = writeOffInvoice();
    $foreign = AccountHelper::account('expense');
    $foreign->companies()->sync([Company::factory()->create()->id]);
    chooseWriteOffAccount($foreign);

    expect(InvoiceWriteOff::accountIdFor((int) $invoice->company_id))->toBeNull();

    $retired = AccountHelper::account('expense');
    $retired->forceFill(['deprecated' => true])->saveQuietly();
    chooseWriteOffAccount($retired);

    expect(InvoiceWriteOff::accountIdFor((int) $invoice->company_id))->toBeNull()
        ->and(fn () => app(InvoiceWriteOff::class)->writeOff($invoice, 'Bad debt'))
        ->toThrow(ValidationException::class, __(InvoiceWriteOff::LANG.'.no-account'))
        ->and((new CompanySetting)->isFillable('write_off_account_id'))->toBeFalse();
});

it('refuses a blank reason and someone who is not a company administrator', function () {
    $invoice = writeOffInvoice();
    chooseWriteOffAccount(AccountHelper::account('expense'));

    expect(fn () => app(InvoiceWriteOff::class)->writeOff($invoice, '   '))
        ->toThrow(ValidationException::class, __(InvoiceWriteOff::LANG.'.reason-required'));

    FilamentHelper::actingAs(['view_any_account_invoice', 'view_account_invoice', 'update_account_invoice', 'create_invoice_payment']);

    expect(InvoiceWriteOff::mayWriteOff($invoice))->toBeFalse()
        ->and(fn () => app(InvoiceWriteOff::class)->writeOff($invoice, 'Bad debt'))
        ->toThrow(ValidationException::class, __(InvoiceWriteOff::LANG.'.refused'));

    expect(Move::withoutGlobalScopes()->where('move_type', MoveType::ENTRY)->count())->toBe(0)
        ->and($invoice->refresh()->payment_state)->toBe(PaymentState::NOT_PAID);
});

it('lets a company administrator write off from the More menu without choosing an account', function () {
    $invoice = writeOffInvoice(80);
    $expense = AccountHelper::account('expense');
    chooseWriteOffAccount($expense, (int) $invoice->company_id);
    actAsWriteOffAdmin((int) $invoice->company_id);

    Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
        ->assertOk()
        ->assertActionVisible(WriteOffAction::class)
        ->callAction(WriteOffAction::class, data: [
            'date'   => today()->toDateString(),
            'reason' => 'Small balance not worth chasing',
        ])
        ->assertHasNoActionErrors();

    expect($invoice->refresh()->payment_state)->toBeIn([PaymentState::PAID, PaymentState::IN_PAYMENT])
        ->and(MoveLine::withoutGlobalScopes()->where('account_id', $expense->id)->where('debit', '>', 0)->exists())->toBeTrue();
});
