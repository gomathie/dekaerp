<?php

use Illuminate\Support\Facades\DB;
use Systems365\Account\Database\Factories\PaymentMethodFactory;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Invoice;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\Partner;
use Systems365\Account\Models\Payment;
use Systems365\Account\Models\PaymentMethodLine;
use Systems365\Account\Models\Product;
use Systems365\Product\Enums\PriceListKind;
use Systems365\Product\Models\CustomerPriceList;
use Systems365\Product\Models\PriceList;
use Systems365\Product\Models\PriceListItem;
use Systems365\Security\Enums\PermissionType;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Models\UOM;

require_once __DIR__.'/../../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../../../support/tests/Helpers/TestBootstrapHelper.php';

const INVOICE_JSON_STRUCTURE = [
    'id',
    'partner_id',
    'currency_id',
    'journal_id',
    'invoice_date',
    'state',
];

const INVOICE_REQUIRED_FIELDS = [
    'partner_id',
    'currency_id',
    'journal_id',
    'invoice_date',
    'invoice_lines',
];

beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    SecurityHelper::disableUserEvents();
});

afterEach(fn () => SecurityHelper::restoreUserEvents());

function actingAsInvoiceApiUser(array $permissions = []): User
{
    $user = SecurityHelper::authenticateWithPermissions($permissions);

    $user->forceFill([
        'resource_permission' => PermissionType::GLOBAL,
    ])->saveQuietly();

    return $user;
}

function invoiceRoute(string $action, mixed $invoice = null): string
{
    $name = "admin.api.v1.accounts.invoices.{$action}";

    return $invoice ? route($name, $invoice) : route($name);
}

function makeInvoiceLinePayload(array $overrides = []): array
{
    $product = Product::factory()->withAccounts()->create(['is_configurable' => false]);
    $uom = UOM::factory()->create();

    return array_merge([
        'product_id' => $product->id,
        'quantity'   => 1,
        'uom_id'     => $uom->id,
        'price_unit' => 100.00,
    ], $overrides);
}

function invoicePayload(int $lineCount = 1, array $overrides = []): array
{
    $currency = Currency::first() ?? Currency::factory()->create();
    $company = Company::factory()->create(['currency_id' => $currency->id]);
    $partner = Partner::factory()->withAccounts()->create();
    $journal = Journal::factory()->sale()->create(['currency_id' => $currency->id, 'company_id' => $company->id]);

    if (auth()->check()) {
        auth()->user()->forceFill(['default_company_id' => $company->id])->saveQuietly();
    }

    $payload = [
        'partner_id'       => $partner->id,
        'currency_id'      => $currency->id,
        'journal_id'       => $journal->id,
        'invoice_date'     => now()->format('Y-m-d'),
        'invoice_date_due' => now()->addDays(30)->format('Y-m-d'),
        'invoice_lines'    => collect(range(1, $lineCount))
            ->map(fn () => makeInvoiceLinePayload())
            ->all(),
    ];

    return array_replace_recursive($payload, $overrides);
}

// ── Authentication ─────────────────────────────────────────────────────────────

it('requires authentication to list invoices', function () {
    $this->getJson(invoiceRoute('index'))
        ->assertUnauthorized();
});

it('requires authentication to create an invoice', function () {
    $this->postJson(invoiceRoute('store'), [])
        ->assertUnauthorized();
});

// ── Authorization ──────────────────────────────────────────────────────────────

it('forbids listing invoices without permission', function () {
    actingAsInvoiceApiUser();

    $this->getJson(invoiceRoute('index'))
        ->assertForbidden();
});

it('forbids creating an invoice without permission', function () {
    actingAsInvoiceApiUser();

    $this->postJson(invoiceRoute('store'), invoicePayload())
        ->assertForbidden();
});

it('forbids updating an invoice without permission', function () {
    actingAsInvoiceApiUser();

    $invoice = Invoice::factory()->create();

    $this->patchJson(invoiceRoute('update', $invoice), [])
        ->assertForbidden();
});

it('forbids deleting an invoice without permission', function () {
    actingAsInvoiceApiUser();

    $invoice = Invoice::factory()->create();

    $this->deleteJson(invoiceRoute('destroy', $invoice))
        ->assertForbidden();
});

// ── Index ──────────────────────────────────────────────────────────────────────

it('lists invoices for authorized users', function () {
    actingAsInvoiceApiUser(['view_any_account_invoice']);

    Invoice::factory()->count(3)->create();

    $this->getJson(invoiceRoute('index'))
        ->assertOk()
        ->assertJsonStructure(['data', 'meta', 'links']);
});

it('only returns OUT_INVOICE type records in the invoice list', function () {
    actingAsInvoiceApiUser(['view_any_account_invoice']);

    Invoice::factory()->count(2)->create();
    Move::factory()->vendorBill()->count(2)->create();

    $response = $this->getJson(invoiceRoute('index'))
        ->assertOk();

    collect($response->json('data'))->each(function ($item) {
        expect($item['move_type'] ?? MoveType::OUT_INVOICE->value)->toBe(MoveType::OUT_INVOICE->value);
    });
});

// ── Store ──────────────────────────────────────────────────────────────────────

it('creates an invoice with lines', function () {
    actingAsInvoiceApiUser(['create_account_invoice']);

    $payload = invoicePayload(lineCount: 2);

    $response = $this->postJson(invoiceRoute('store'), $payload);

    $response
        ->assertCreated()
        ->assertJsonPath('message', 'Invoice created successfully.')
        ->assertJsonPath('data.partner_id', $payload['partner_id'])
        ->assertJsonPath('data.state', MoveState::DRAFT->value)
        ->assertJsonStructure(['data' => INVOICE_JSON_STRUCTURE]);

    $invoiceId = $response->json('data.id');

    $this->assertDatabaseHas('accounts_account_moves', [
        'id'         => $invoiceId,
        'partner_id' => $payload['partner_id'],
        'move_type'  => MoveType::OUT_INVOICE->value,
        'state'      => MoveState::DRAFT->value,
    ]);
});

it('creates an invoice and answers with its product lines only, without recursing through the move', function () {
    actingAsInvoiceApiUser(['create_account_invoice', 'view_account_invoice']);

    $payload = invoicePayload(lineCount: 2);

    // The create answer loads invoiceLines; on 2026-12-21 printing them made
    // the response recurse (line -> move -> lines) because chaperone() sets
    // each line's move. It must now finish and carry exactly the two lines.
    $response = $this->postJson(invoiceRoute('store'), $payload)->assertCreated();

    $lines = $response->json('data.invoiceLines');

    expect($lines)->toHaveCount(2)
        ->and(collect($lines)->pluck('display_type')->unique()->values()->all())->toBe(['product'])
        ->and($lines[0])->toHaveKeys(['id', 'name', 'product', 'quantity', 'uom', 'price_unit', 'discount', 'taxes', 'price_subtotal', 'price_total'])
        ->and($lines[0])->not->toHaveKey('move');

    $id = $response->json('data.id');

    $shown = $this->getJson(invoiceRoute('show', $id).'?include=partner,currency,invoiceLines.product,invoiceLines.uom,invoiceLines.taxes')
        ->assertOk()
        ->json('data.invoiceLines');

    expect($shown)->toHaveCount(2)
        ->and($shown[0]['product']['id'])->toBe($payload['invoice_lines'][0]['product_id'])
        ->and($shown[0]['product'])->toHaveKeys(['id', 'name']);

    // Without the include the detail stays as it was: no lines key.
    expect($this->getJson(invoiceRoute('show', $id))->assertOk()->json('data'))->not->toHaveKey('invoiceLines');
});

it('validates required fields when creating an invoice', function (string $field) {
    actingAsInvoiceApiUser(['create_account_invoice']);

    $payload = invoicePayload();
    unset($payload[$field]);

    $this->postJson(invoiceRoute('store'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with(INVOICE_REQUIRED_FIELDS);

it('validates that either invoice_date_due or invoice_payment_term_id is required', function () {
    actingAsInvoiceApiUser(['create_account_invoice']);

    $payload = invoicePayload();
    unset($payload['invoice_date_due']);

    $this->postJson(invoiceRoute('store'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['invoice_date_due']);
});

// ── Show ───────────────────────────────────────────────────────────────────────

it('shows an invoice for authorized users', function () {
    actingAsInvoiceApiUser(['view_account_invoice']);

    $invoice = Invoice::factory()->create();

    $this->getJson(invoiceRoute('show', $invoice))
        ->assertOk()
        ->assertJsonPath('data.id', $invoice->id)
        ->assertJsonStructure(['data' => INVOICE_JSON_STRUCTURE]);
});

it('returns 404 for a non-existent invoice', function () {
    actingAsInvoiceApiUser(['view_account_invoice']);

    $this->getJson(invoiceRoute('show', 999999))
        ->assertNotFound();
});

it('answers 404 for another company\'s invoice even when its lines are asked for', function () {
    actingAsInvoiceApiUser(['view_account_invoice']);

    // Made in the user's company, then filed under another one by query: the
    // other company has no sale journal for the model's hooks to find.
    $foreign = Invoice::factory()->create();
    DB::table('accounts_account_moves')
        ->where('id', $foreign->id)
        ->update(['company_id' => Company::factory()->create()->id]);

    $this->getJson(invoiceRoute('show', $foreign).'?include=invoiceLines.product')
        ->assertNotFound();
});

it('cannot show a bill via the invoices endpoint', function () {
    actingAsInvoiceApiUser(['view_account_invoice']);

    $bill = Move::factory()->vendorBill()->create();

    $this->getJson(invoiceRoute('show', $bill))
        ->assertNotFound();
});

// ── Update ─────────────────────────────────────────────────────────────────────

it('updates a draft invoice', function () {
    actingAsInvoiceApiUser(['update_account_invoice']);

    $invoice = Invoice::factory()->create();

    $this->patchJson(invoiceRoute('update', $invoice), ['reference' => 'REF-001'])
        ->assertOk()
        ->assertJsonPath('message', 'Invoice updated successfully.');

    $this->assertDatabaseHas('accounts_account_moves', [
        'id'        => $invoice->id,
        'reference' => 'REF-001',
    ]);
});

it('cannot update a posted invoice', function () {
    actingAsInvoiceApiUser(['update_account_invoice']);

    $invoice = Invoice::factory()->posted()->create();

    $this->patchJson(invoiceRoute('update', $invoice), ['reference' => 'REF-001'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Cannot update a posted invoice.');
});

// ── Destroy ────────────────────────────────────────────────────────────────────

it('deletes a draft invoice', function () {
    actingAsInvoiceApiUser(['delete_account_invoice']);

    $invoice = Invoice::factory()->create();

    $this->deleteJson(invoiceRoute('destroy', $invoice))
        ->assertOk()
        ->assertJsonPath('message', 'Invoice deleted successfully.');

    $this->assertDatabaseMissing('accounts_account_moves', ['id' => $invoice->id]);
});

it('cannot delete a posted invoice', function () {
    actingAsInvoiceApiUser(['delete_account_invoice']);

    $invoice = Invoice::factory()->posted()->create();

    $this->deleteJson(invoiceRoute('destroy', $invoice))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Cannot delete a posted or cancelled invoice.');
});

// ── Confirm ────────────────────────────────────────────────────────────────────

it('rejects confirming a posted invoice', function () {
    actingAsInvoiceApiUser(['update_account_invoice']);

    $invoice = Invoice::factory()->posted()->create();

    $this->postJson(route('admin.api.v1.accounts.invoices.confirm', ['id' => $invoice->id]))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Only draft invoices can be confirmed.');
});

it('rejects confirming a cancelled invoice', function () {
    actingAsInvoiceApiUser(['update_account_invoice']);

    $invoice = Invoice::factory()->cancelled()->create();

    $this->postJson(route('admin.api.v1.accounts.invoices.confirm', ['id' => $invoice->id]))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Only draft invoices can be confirmed.');
});

// ── Cancel ─────────────────────────────────────────────────────────────────────

it('rejects cancelling a posted invoice', function () {
    actingAsInvoiceApiUser(['update_account_invoice']);

    $invoice = Invoice::factory()->posted()->create();

    $this->postJson(route('admin.api.v1.accounts.invoices.cancel', ['id' => $invoice->id]))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Only draft invoices can be cancelled.');
});

it('cancels a draft invoice', function () {
    actingAsInvoiceApiUser(['update_account_invoice']);

    $invoice = Invoice::factory()->create();

    $this->postJson(route('admin.api.v1.accounts.invoices.cancel', ['id' => $invoice->id]))
        ->assertOk()
        ->assertJsonPath('message', 'Invoice cancelled successfully.');
});

// ── Reset to Draft ─────────────────────────────────────────────────────────────

it('rejects resetting a draft invoice to draft', function () {
    actingAsInvoiceApiUser(['update_account_invoice']);

    $invoice = Invoice::factory()->create();

    $this->postJson(route('admin.api.v1.accounts.invoices.reset-to-draft', ['id' => $invoice->id]))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Only posted or cancelled invoices can be reset to draft.');
});

it('resets a cancelled invoice to draft', function () {
    actingAsInvoiceApiUser(['update_account_invoice']);

    $invoice = Invoice::factory()->cancelled()->create();

    $this->postJson(route('admin.api.v1.accounts.invoices.reset-to-draft', ['id' => $invoice->id]))
        ->assertOk()
        ->assertJsonPath('message', 'Invoice reset to draft successfully.')
        ->assertJsonPath('data.state', MoveState::DRAFT->value);
});

// ── Set As Checked ─────────────────────────────────────────────────────────────

it('rejects setting a draft invoice as checked', function () {
    actingAsInvoiceApiUser(['update_account_invoice']);

    $invoice = Invoice::factory()->create();

    $this->postJson(route('admin.api.v1.accounts.invoices.set-as-checked', ['id' => $invoice->id]))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Only non-draft and unchecked invoices can be marked as checked.');
});

it('rejects setting an already-checked invoice as checked', function () {
    actingAsInvoiceApiUser(['update_account_invoice']);

    $invoice = Invoice::factory()->posted()->create(['checked' => true]);

    $this->postJson(route('admin.api.v1.accounts.invoices.set-as-checked', ['id' => $invoice->id]))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Only non-draft and unchecked invoices can be marked as checked.');
});

// ── Reverse ────────────────────────────────────────────────────────────────────

it('rejects reversing a draft invoice', function () {
    actingAsInvoiceApiUser(['update_account_invoice']);

    $invoice = Invoice::factory()->create();

    $this->postJson(route('admin.api.v1.accounts.invoices.reverse', ['id' => $invoice->id]), [
        'reason'     => 'Reversal reason',
        'journal_id' => Journal::factory()->create()->id,
        'date'       => now()->format('Y-m-d'),
    ])->assertUnprocessable()
        ->assertJsonPath('message', 'Only posted invoices can be reversed.');
});

it('reverses a posted invoice into a linked draft credit note', function () {
    actingAsInvoiceApiUser(['create_account_invoice', 'update_account_invoice']);

    $invoiceId = $this->postJson(invoiceRoute('store'), invoicePayload())
        ->assertCreated()
        ->json('data.id');

    $this->postJson(invoiceRoute('confirm', $invoiceId))->assertOk();

    $this->postJson(invoiceRoute('reverse', $invoiceId), [
        'reason'     => 'Reversal reason',
        'journal_id' => Move::find($invoiceId)->journal_id,
        'date'       => now()->format('Y-m-d'),
    ])->assertCreated()
        ->assertJsonPath('data.state', MoveState::DRAFT->value)
        ->assertJsonPath('data.reversed_entry_id', $invoiceId);
});

it('dates and references the credit note with the values chosen for the reversal', function () {
    actingAsInvoiceApiUser(['create_account_invoice', 'update_account_invoice']);

    $invoiceId = $this->postJson(invoiceRoute('store'), invoicePayload())
        ->assertCreated()
        ->json('data.id');

    $this->postJson(invoiceRoute('confirm', $invoiceId))->assertOk();

    $reversalId = $this->postJson(invoiceRoute('reverse', $invoiceId), [
        'reason'     => 'Damaged goods',
        'journal_id' => Move::find($invoiceId)->journal_id,
        'date'       => '2026-01-15',
    ])->assertCreated()
        ->json('data.id');

    $reversal = Move::find($reversalId);

    // UF-035: these values were dropped and the credit note kept the invoice's.
    expect($reversal->date->toDateString())->toBe('2026-01-15')
        ->and($reversal->invoice_date->toDateString())->toBe('2026-01-15')
        ->and($reversal->reference)->toContain('Damaged goods');
});

it('refuses to reverse into another company\'s journal', function () {
    actingAsInvoiceApiUser(['create_account_invoice', 'update_account_invoice']);

    $invoiceId = $this->postJson(invoiceRoute('store'), invoicePayload())
        ->assertCreated()
        ->json('data.id');

    $this->postJson(invoiceRoute('confirm', $invoiceId))->assertOk();

    $otherCompany = Company::factory()->create();
    $foreignJournal = Journal::withoutEvents(fn () => Journal::factory()->create(['company_id' => $otherCompany->id]));

    $this->postJson(invoiceRoute('reverse', $invoiceId), [
        'reason'     => 'Wrong books',
        'journal_id' => $foreignJournal->id,
        'date'       => now()->format('Y-m-d'),
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('journal_id');

    expect(Move::query()->withoutGlobalScopes()->where('reversed_entry_id', $invoiceId)->exists())->toBeFalse();
});

it('fills a missing line price from the customer\'s price list', function () {
    actingAsInvoiceApiUser(['create_account_invoice']);

    // The API files the invoice in the user's company as it was before
    // invoicePayload() moved their default, so the list lives there.
    $companyId = (int) auth()->user()->default_company_id;

    $payload = invoicePayload();
    unset($payload['invoice_lines'][0]['price_unit']);
    $productId = $payload['invoice_lines'][0]['product_id'];
    // The line's unit is a random factory unit; the product takes it, so the
    // price is not converted between unit categories.
    Systems365\Product\Models\Product::withoutGlobalScopes()->whereKey($productId)->update([
        'price'      => 100,
        'company_id' => $companyId,
        'uom_id'     => $payload['invoice_lines'][0]['uom_id'],
    ]);
    // The customer must be the list's company's own (or shared): a list is
    // never assigned to another company's contact.
    Partner::withoutGlobalScopes()->whereKey($payload['partner_id'])->update([
        'company_id' => $companyId,
    ]);

    $list = PriceList::factory()->create([
        'company_id'  => $companyId,
        'currency_id' => $payload['currency_id'],
        'kind'        => PriceListKind::PER_ITEM,
        'is_active'   => true,
    ]);
    CustomerPriceList::create([
        'partner_id'    => $payload['partner_id'],
        'price_list_id' => $list->id,
    ]);
    PriceListItem::create([
        'price_list_id' => $list->id,
        'product_id'    => $productId,
        'min_quantity'  => 0,
        'fixed_price'   => 80,
    ]);

    $response = $this->postJson(invoiceRoute('store'), $payload)->assertCreated();

    $invoice = Move::query()->withoutGlobalScopes()->findOrFail($response->json('data.id'));

    expect((float) $invoice->invoiceLines()->where('product_id', $productId)->value('price_unit'))->toBe(80.0)
        ->and($invoice->price_list_id)->toBe($list->id)
        ->and($response->json('data.price_list_id'))->toBe($list->id);
});

it('keeps a price that was sent', function () {
    actingAsInvoiceApiUser(['create_account_invoice']);

    $payload = invoicePayload();
    $payload['invoice_lines'][0]['price_unit'] = 55;

    $companyId = (int) auth()->user()->default_company_id;
    $productId = $payload['invoice_lines'][0]['product_id'];
    // The line's unit is a random factory unit; the product takes it, so the
    // price is not converted between unit categories.
    Systems365\Product\Models\Product::withoutGlobalScopes()->whereKey($productId)->update([
        'price'      => 100,
        'company_id' => $companyId,
        'uom_id'     => $payload['invoice_lines'][0]['uom_id'],
    ]);
    // The customer must be the list's company's own (or shared): a list is
    // never assigned to another company's contact.
    Partner::withoutGlobalScopes()->whereKey($payload['partner_id'])->update([
        'company_id' => $companyId,
    ]);

    $list = PriceList::factory()->create([
        'company_id'  => $companyId,
        'currency_id' => $payload['currency_id'],
        'kind'        => PriceListKind::PER_ITEM,
        'is_active'   => true,
    ]);
    CustomerPriceList::create([
        'partner_id'    => $payload['partner_id'],
        'price_list_id' => $list->id,
    ]);
    PriceListItem::create([
        'price_list_id' => $list->id,
        'product_id'    => $productId,
        'min_quantity'  => 0,
        'fixed_price'   => 80,
    ]);

    $response = $this->postJson(invoiceRoute('store'), $payload)->assertCreated();
    $invoice = Move::query()->withoutGlobalScopes()->findOrFail($response->json('data.id'));

    expect((float) $invoice->invoiceLines()->where('product_id', $productId)->value('price_unit'))->toBe(55.0);
});

it('ignores a price_list_id sent on create', function () {
    actingAsInvoiceApiUser(['create_account_invoice']);

    $payload = invoicePayload();
    $payload['price_list_id'] = 999999;

    $response = $this->postJson(invoiceRoute('store'), $payload)->assertCreated();

    expect($response->json('data.price_list_id'))->not->toBe(999999);
});

// ── Pay ────────────────────────────────────────────────────────────────────────

it('refuses to record a payment through the API without the payment permission', function (string $document, string $permission) {
    actingAsInvoiceApiUser([$permission]);

    $this->postJson(route("admin.api.v1.accounts.{$document}.pay", ['id' => Invoice::factory()->posted()->create()->id]))
        ->assertForbidden();
})->with([
    'invoice'      => ['invoices', 'update_account_invoice'],
    'bill'         => ['bills', 'update_account_bill'],
    'credit note'  => ['credit-notes', 'update_account_credit::note'],
    'refund'       => ['refunds', 'update_account_refund'],
]);

it('refuses to pay into another company\'s journal or payment method', function () {
    actingAsInvoiceApiUser(['create_account_invoice', 'update_account_invoice', 'create_invoice_payment']);

    $invoiceId = $this->postJson(invoiceRoute('store'), invoicePayload())->assertCreated()->json('data.id');
    $this->postJson(invoiceRoute('confirm', $invoiceId))->assertOk();

    $otherCompany = Company::factory()->create();
    $foreignJournal = Journal::withoutEvents(fn () => Journal::factory()->create(['company_id' => $otherCompany->id]));
    $foreignLine = PaymentMethodLine::query()->create([
        'journal_id'        => $foreignJournal->id,
        'payment_method_id' => PaymentMethodFactory::new()->create()->id,
        'name'              => 'Foreign line',
    ]);

    $this->postJson(invoiceRoute('pay', $invoiceId), [
        'journal_id'             => $foreignJournal->id,
        'payment_method_line_id' => $foreignLine->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['journal_id', 'payment_method_line_id']);

    expect(Payment::query()->withoutGlobalScopes()->where('journal_id', $foreignJournal->id)->exists())->toBeFalse();
});

it('gets past the permission with the payment permission', function () {
    actingAsInvoiceApiUser(['create_account_invoice', 'update_account_invoice', 'create_invoice_payment']);

    $invoiceId = $this->postJson(invoiceRoute('store'), invoicePayload())->assertCreated()->json('data.id');

    $this->postJson(invoiceRoute('pay', $invoiceId))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Only posted invoices with pending payment can be paid.');
});
