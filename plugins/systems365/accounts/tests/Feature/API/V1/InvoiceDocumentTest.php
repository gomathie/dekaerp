<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\PaymentMethodLine;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Security\Enums\PermissionType;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../Helpers/AccountHelper.php';

/**
 * `GET accounts/invoices/{id}/pdf` and `.../payment-options` for the mobile
 * app (2026-12-19): the web Print document and what the web Record payment
 * window starts with, under the same permissions.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    PluginAccess::flush();
    URL::resolveMissingNamedRoutesUsing(fn () => '#');
    AccountHelper::actingAsAdmin();

    $this->company = AccountHelper::company();
    $this->bank = AccountHelper::bankJournal();
});

function appInvoice(float $price = 450, bool $post = true): Move
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, AccountHelper::partner(), overrides: [
        'currency_id' => test()->company->currency_id,
    ]);

    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: $price);

    return $post ? AccountHelper::post($invoice)->refresh() : $invoice->refresh();
}

function actingAsCashier(array $permissions = ['view_account_invoice', 'update_account_invoice', 'create_invoice_payment'])
{
    $user = CompanyHelper::actingAsCompanyUser(test()->company, $permissions);
    $user->forceFill(['resource_permission' => PermissionType::GLOBAL])->saveQuietly();

    return $user;
}

function fromApp(string $name, Move $invoice): TestResponse
{
    return test()->withHeaders(['X-Company-Id' => (string) test()->company->id, 'Accept' => 'application/json'])
        ->get(route('admin.api.v1.accounts.invoices.'.$name, $invoice->id));
}

it('sends the printed invoice as an inline PDF that is never cached', function (): void {
    $invoice = appInvoice();
    actingAsCashier(['view_account_invoice']);

    $response = fromApp('pdf', $invoice)
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->getContent())->toStartWith('%PDF-')
        ->and($response->headers->get('Content-Disposition'))->toStartWith('inline; filename="invoice-')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('refuses the PDF of a draft, without the view permission, and of another company', function (): void {
    $draft = appInvoice(post: false);
    $invoice = appInvoice();

    actingAsCashier(['view_account_invoice']);
    fromApp('pdf', $draft)->assertUnprocessable();

    actingAsCashier(['view_any_account_invoice']);
    fromApp('pdf', $invoice)->assertForbidden();

    $other = CompanyHelper::asNobody(fn () => Company::factory()->create());
    DB::table('accounts_account_moves')->where('id', $invoice->id)->update(['company_id' => $other->id]);

    actingAsCashier();
    fromApp('pdf', $invoice)->assertNotFound();
    fromApp('payment-options', $invoice)->assertNotFound();
});

it('lists the journals the invoice can be paid into, the amount due and its currency', function (): void {
    $other = CompanyHelper::asNobody(fn () => Company::factory()->create());
    $theirs = Journal::factory()->bank()->create(['company_id' => $other->id, 'default_account_id' => $this->bank->default_account_id]);
    $sales = Journal::factory()->create(['company_id' => $this->company->id, 'type' => JournalType::SALE]);
    $invoice = appInvoice(450);

    actingAsCashier();
    Sanctum::actingAs(auth()->user(), ['read']);

    $response = fromApp('payment-options', $invoice)
        ->assertOk()
        ->assertJsonPath('data.amount_due', '450.00')
        ->assertJsonPath('data.currency', $this->company->currency->name);

    $ids = collect($response->json('data.journals'))->pluck('id');

    expect($ids)->toContain($this->bank->id)
        ->not->toContain($theirs->id)
        ->not->toContain($sales->id)
        ->and($ids)->toContain($response->json('data.default_journal_id'));
});

it('preselects the way this person last used for this company', function (): void {
    $cash = Journal::factory()->create(['company_id' => $this->company->id, 'type' => JournalType::CASH, 'default_account_id' => $this->bank->default_account_id]);

    foreach ([...Journal::getDefaultInboundPaymentMethodLines(), ...Journal::getDefaultOutboundPaymentMethodLines()] as $data) {
        PaymentMethodLine::create(array_merge($data, ['journal_id' => $cash->id]));
    }

    $paid = AccountHelper::pay(appInvoice(90));
    $invoice = appInvoice();
    $user = actingAsCashier();

    DB::table('accounts_account_payments')->where('company_id', $paid->company_id)
        ->update(['journal_id' => $cash->id, 'creator_id' => $user->id, 'payment_type' => 'inbound']);

    fromApp('payment-options', $invoice)->assertOk()->assertJsonPath('data.default_journal_id', $cash->id);
});

it('refuses payment options to someone who may not record a payment or change the invoice', function (): void {
    $invoice = appInvoice();

    actingAsCashier(['view_account_invoice', 'update_account_invoice']);
    fromApp('payment-options', $invoice)->assertForbidden();

    actingAsCashier(['view_account_invoice', 'create_invoice_payment']);
    fromApp('payment-options', $invoice)->assertForbidden();
});

it('answers that nothing is left to pay on a draft', function (): void {
    $draft = appInvoice(post: false);
    actingAsCashier();

    fromApp('payment-options', $draft)->assertUnprocessable();
});

it('finds invoices by part of the number or of the customer name, in this company only', function (): void {
    $invoice = appInvoice();
    $other = appInvoice();
    DB::table('partners_partners')->where('id', $invoice->partner_id)->update(['name' => 'Lagoon, Traders Ltd']);
    DB::table('partners_partners')->where('id', $other->partner_id)->update(['name' => 'Someone Else']);

    $theirs = appInvoice();
    $company = CompanyHelper::asNobody(fn () => Company::factory()->create());
    DB::table('accounts_account_moves')->where('id', $theirs->id)->update(['company_id' => $company->id, 'partner_id' => $invoice->partner_id]);

    actingAsCashier(['view_any_account_invoice']);

    $ids = fn (string $text): array => collect(test()->withHeaders(['X-Company-Id' => (string) test()->company->id])
        ->getJson(route('admin.api.v1.accounts.invoices.index').'?'.http_build_query(['filter' => ['search' => $text]]))
        ->assertOk()->json('data'))->pluck('id')->all();

    expect($ids('lagoon, trad'))->toBe([$invoice->id])
        ->and($ids($other->name))->toBe([$other->id]);
});
