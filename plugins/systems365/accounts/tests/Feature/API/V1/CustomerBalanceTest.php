<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\Partner;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../Helpers/AccountHelper.php';

/**
 * `GET accounts/customers/{id}/balance` for the mobile app (2026-12-18):
 * what a customer owes the company the request is for, from the statement's
 * own reader of open receivable lines. Posted and unpaid only; another
 * company's invoices and another company's customer never show.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    URL::resolveMissingNamedRoutesUsing(fn () => '#');
    AccountHelper::actingAsAdmin();

    $this->company = AccountHelper::company();
});

function balanceCustomer(): Partner
{
    $customer = AccountHelper::partner();
    $customer->forceFill(['customer_rank' => 1, 'company_id' => test()->company->id])->saveQuietly();

    return $customer;
}

function balanceInvoice(Partner $customer, float $price, array $overrides = []): Move
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $customer, overrides: array_merge([
        'currency_id' => test()->company->currency_id,
    ], $overrides));

    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: $price);

    return AccountHelper::post($invoice)->refresh();
}

function actingAsBalanceReader(array $permissions = ['view_account_partner', 'view_any_account_invoice']): void
{
    CompanyHelper::actingAsCompanyUser(test()->company, $permissions);
}

it('adds up what the customer still owes, what is overdue and the oldest due date', function (): void {
    $customer = balanceCustomer();

    $old = balanceInvoice($customer, 300, ['invoice_date' => now()->subDays(75), 'invoice_date_due' => now()->subDays(45)]);
    $current = balanceInvoice($customer, 200);
    $paid = balanceInvoice($customer, 90);
    AccountHelper::bankJournal();
    AccountHelper::pay($paid);
    balanceInvoice(balanceCustomer(), 999);
    $draft = AccountHelper::invoice(MoveType::OUT_INVOICE, $customer, overrides: ['currency_id' => $this->company->currency_id]);
    AccountHelper::productLine($draft, AccountHelper::account('income'), qty: 1, priceUnit: 50);

    actingAsBalanceReader();

    $this->getJson(route('admin.api.v1.accounts.customers.balance', $customer->id))
        ->assertOk()
        ->assertExactJson(['data' => [
            'customer_id'     => $customer->id,
            'currency'        => $this->company->currency->name,
            'total_due'       => 500,
            'overdue'         => 300,
            'oldest_due_date' => $old->invoice_date_due->toDateString(),
        ]]);

    expect($current->payment_state)->not->toBeNull();
});

it('leaves out another company\'s invoices to the same customer', function (): void {
    $customer = balanceCustomer();
    balanceInvoice($customer, 120);
    $theirs = balanceInvoice($customer, 700);

    DB::table('accounts_account_moves')->where('id', $theirs->id)->update(['company_id' => Company::factory()->create()->id]);

    actingAsBalanceReader();

    $this->getJson(route('admin.api.v1.accounts.customers.balance', $customer->id))
        ->assertOk()
        ->assertJsonPath('data.total_due', 120);
});

it('answers not found for another company\'s customer', function (): void {
    $other = Company::factory()->create();
    $customer = balanceCustomer();
    $customer->forceFill(['company_id' => $other->id])->saveQuietly();

    actingAsBalanceReader();

    $this->getJson(route('admin.api.v1.accounts.customers.balance', $customer->id))
        ->assertNotFound();
});

it('refuses someone who may see the contact but not list invoices', function (): void {
    $customer = balanceCustomer();

    actingAsBalanceReader(['view_account_partner']);

    $this->getJson(route('admin.api.v1.accounts.customers.balance', $customer->id))
        ->assertForbidden();
});

it('answers zero and no due date for a customer who owes nothing', function (): void {
    $customer = balanceCustomer();

    actingAsBalanceReader();

    $this->getJson(route('admin.api.v1.accounts.customers.balance', $customer->id))
        ->assertOk()
        ->assertJsonPath('data.total_due', 0)
        ->assertJsonPath('data.overdue', 0)
        ->assertJsonPath('data.oldest_due_date', null);
});
