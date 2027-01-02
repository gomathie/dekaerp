<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\Payment;
use Systems365\Account\Services\ExpenseRecorder;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Sale\Filament\Pages\BooksSyncPage;
use Systems365\Sale\Jobs\SendBooksSync;
use Systems365\Sale\Models\BooksConnection;
use Systems365\Sale\Models\BooksSyncItem;
use Systems365\Sale\Models\ZohoImportRecord;
use Systems365\Sale\Services\BooksSync\BooksSync;
use Systems365\Sale\Services\BooksSync\ZohoBooksPusher;
use Systems365\Sale\Services\ZohoImport\ZohoExport;
use Systems365\Sale\Services\ZohoImport\ZohoImporter;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\Clusters\Settings\Support\CompanyIntegrations;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/ZohoImportHelper.php';

/**
 * Zoho Books sync, DEKA to Zoho (docs/planned/03-zoho-books-sync-plan.md).
 * Zoho is always faked: no test calls a real host. The company starts from
 * the invented import fixture, so it has contacts, taxes, accounts and
 * invoices Zoho already knows (linked) to update, beside new ones to create.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('sales');

    DB::table('plugins')->updateOrInsert(['name' => 'sales'], ['is_installed' => true, 'is_active' => true, 'updated_at' => now()]);
    Package::$plugins = Plugin::all()->keyBy('name');
    PluginAccess::flush();
    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    Mail::fake();
    Notification::fake();
    Queue::fake();

    config(['services.zoho_books.client_id' => 'client-id', 'services.zoho_books.client_secret' => 'client-secret']);

    $this->company = zohoTestCompany();

    Auth::guard('web')->logout();
    app()->forgetInstance(CompanyContext::class);

    // As production: the import, then its initial load recorded with the
    // approved mapping (which journal each Zoho bank account went to).
    $export = ZohoExport::fromFile(zohoFixturePath());
    $mapping = zohoApprovedMapping($this->company, $export);
    $counts = zohoImport($this->company, $export, $mapping);
    ZohoImporter::recordInitialLoad((int) $this->company->id, null, $export->exportedAt(), $counts, $mapping);

    $this->zohoAnswer = null;
    $this->zohoLists = ['taxes' => [], 'chartofaccounts' => [], 'bankaccounts' => []];

    Http::fake(function (Request $request) {
        if ($this->zohoAnswer && ($answer = ($this->zohoAnswer)($request))) {
            return $answer;
        }

        $path = parse_url($request->url(), PHP_URL_PATH);
        $method = $request->method();

        return match (true) {
            str_ends_with($path, '/oauth/v2/token')                         => Http::response(['access_token' => 'access-1', 'refresh_token' => 'refresh-1', 'expires_in' => 3600]),
            str_ends_with($path, '/oauth/v2/token/revoke')                  => Http::response(['status' => 'success']),
            str_ends_with($path, '/organizations')                          => Http::response(['code' => 0, 'organizations' => [['organization_id' => '900', 'name' => 'Fixture Books']]]),
            str_ends_with($path, '/settings/taxes')                         => Http::response(['code' => 0, 'taxes' => $this->zohoLists['taxes']]),
            str_ends_with($path, '/chartofaccounts')                        => Http::response(['code' => 0, 'chartofaccounts' => $this->zohoLists['chartofaccounts']]),
            str_ends_with($path, '/bankaccounts')                           => Http::response(['code' => 0, 'bankaccounts' => $this->zohoLists['bankaccounts']]),
            $method === 'GET'                                               => Http::response(['code' => 0, basename($path) => []]),
            $method === 'POST' && str_ends_with($path, '/invoices')         => Http::response(['code' => 0, 'invoice' => ['invoice_id' => 'NEW-INV', 'status' => 'draft']], 201),
            $method === 'POST' && str_ends_with($path, '/contacts')         => Http::response(['code' => 0, 'contact' => ['contact_id' => 'NEW-CONTACT']], 201),
            $method === 'POST' && str_ends_with($path, '/customerpayments') => Http::response(['code' => 0, 'payment' => ['payment_id' => 'NEW-PAY']], 201),
            $method === 'POST' && str_ends_with($path, '/expenses')         => Http::response(['code' => 0, 'expense' => ['expense_id' => 'NEW-EXP']], 201),
            $method === 'PUT' && str_contains($path, '/invoices/')          => Http::response(['code' => 0, 'invoice' => ['invoice_id' => basename($path), 'status' => 'sent']]),
            default                                                         => Http::response(['code' => 0, 'message' => 'ok']),
        };
    });
});

function booksSyncConnect(Company $company, ?string $startsOn = '2000-01-01'): BooksConnection
{
    $connection = (new BooksConnection)->forceFill([
        'company_id'        => $company->id,
        'provider'          => BooksConnection::PROVIDER_ZOHO,
        'options'           => ['refresh_token' => 'refresh-1', 'access_token' => 'access-1', 'expires_at' => now()->addHour()->getTimestamp(), 'location' => 'us'],
        'organization_id'   => '900',
        'organization_name' => 'Fixture Books',
        'status'            => BooksConnection::ACTIVE,
        'starts_on'         => $startsOn,
    ]);
    $connection->save();

    // The service remembers per request which companies are connected.
    app()->forgetScopedInstances();

    return $connection;
}

function booksSyncUser(array $companyIds, bool $companyAdmin = true): User
{
    $user = User::withoutEvents(fn (): User => User::factory()->create([
        'is_active'          => true,
        'is_default'         => false,
        'default_company_id' => $companyIds[0] ?? null,
    ]));

    if ($companyAdmin) {
        $role = Role::query()->whereRaw('LOWER(name) = ?', [mb_strtolower(Role::COMPANY_ADMIN)])->first()
            ?? Role::create(['name' => Role::COMPANY_ADMIN, 'guard_name' => 'web']);
        $user->syncRoles([$role->getKey()]);
    }

    $user->allowedCompanies()->sync($companyIds);

    Auth::shouldUse('web');
    Auth::guard('web')->login($user->fresh());
    session([CompanyContext::SESSION_KEY => $companyIds]);
    app()->forgetInstance(CompanyContext::class);
    FilamentHelper::bootAdminPanel();

    return $user->fresh();
}

/**
 * A new customer invoice of the company, confirmed the normal way, with one
 * line on the same account and tax as an imported invoice.
 */
function booksSyncInvoice(Company $company, string $like, string $date): Move
{
    return app(CompanyContext::class)->runFor($company->id, function () use ($company, $like, $date): Move {
        $source = zohoInvoice($company, $like);
        $line = MoveLine::withoutGlobalScopes()->where('move_id', $source->id)->where('display_type', DisplayType::PRODUCT)->with('taxes')->firstOrFail();

        $move = Move::create([
            'move_type'        => MoveType::OUT_INVOICE,
            'state'            => MoveState::DRAFT,
            'company_id'       => $company->id,
            'journal_id'       => $source->journal_id,
            'currency_id'      => $company->currency_id,
            'partner_id'       => $source->partner_id,
            'date'             => $date,
            'invoice_date'     => $date,
            'invoice_date_due' => $date,
        ]);

        $new = $move->lines()->create([
            'name'         => 'GPS tracker',
            'date'         => $date,
            'parent_state' => $move->state,
            'display_type' => DisplayType::PRODUCT,
            'quantity'     => 2,
            'price_unit'   => 100,
            'discount'     => 0,
            'company_id'   => $company->id,
            'currency_id'  => $move->currency_id,
            'partner_id'   => $move->partner_id,
            'account_id'   => $line->account_id,
        ]);

        $new->taxes()->sync($line->taxes->pluck('id')->all());

        return AccountFacade::confirmMove(AccountFacade::computeAccountMove($move->refresh()));
    });
}

function booksSyncItem(Company $company, string $kind, int $recordId): ?BooksSyncItem
{
    return BooksSyncItem::query()->where(['company_id' => $company->id, 'kind' => $kind, 'record_id' => $recordId])->first();
}

function zohoCalls(string $method, string $pathEnd): int
{
    return Http::recorded(fn (Request $request) => $request->method() === $method && str_ends_with(parse_url($request->url(), PHP_URL_PATH), $pathEnd))->count();
}

it('lets a member Company Admin manage the connection, and nobody from outside the company', function () {
    $other = zohoTestCompany();

    $member = booksSyncUser([$this->company->id]);

    expect(app(BooksSync::class)->mayManage($member, $this->company->id))->toBeTrue()
        ->and(BooksSyncPage::canAccess())->toBeTrue()
        // A Company Admin role is global: membership is the boundary.
        ->and(app(BooksSync::class)->mayManage($member, $other->id))->toBeFalse();

    $clerk = booksSyncUser([$this->company->id], companyAdmin: false);

    expect(app(BooksSync::class)->mayManage($clerk, $this->company->id))->toBeFalse()
        ->and(BooksSyncPage::canAccess())->toBeFalse();

    expect(fn () => app(BooksSync::class)->disconnect($clerk, $this->company->id))
        ->toThrow(ValidationException::class, 'Only a company administrator can manage the Zoho Books connection.');
});

it('connects through the Zoho sign-in, keeps the tokens encrypted, and refuses an answer it did not ask for', function () {
    $user = booksSyncUser([$this->company->id]);
    $sync = app(BooksSync::class);
    $redirect = 'https://deka.test/admin/settings/zoho-books';

    $url = $sync->authorizeUrl($user, $this->company->id, $redirect);
    $state = session('books-sync.state.value');

    expect($url)->toStartWith('https://accounts.zoho.com/oauth/v2/auth?')
        ->and($url)->toContain('state='.$state)
        ->and($url)->not->toContain('client-secret');

    expect(fn () => $sync->completeAuthorization($user, $this->company->id, 'someone-elses-state', 'code-1', 'us', $redirect))
        ->toThrow(ValidationException::class, 'The answer from Zoho could not be matched to your sign-in. Press Connect again.');

    expect(BooksConnection::query()->where('company_id', $this->company->id)->exists())->toBeFalse();

    // The state is used once: a refused answer needs a new Connect.
    $sync->authorizeUrl($user, $this->company->id, $redirect);
    $connection = $sync->completeAuthorization($user, $this->company->id, session('books-sync.state.value'), 'code-1', 'eu', $redirect);

    expect($connection->isActive())->toBeTrue()
        ->and($connection->organization_id)->toBe('900')
        ->and($connection->starts_on->isToday())->toBeTrue()
        ->and($connection->options['location'])->toBe('eu')
        ->and(DB::table('sales_books_connections')->where('id', $connection->id)->value('options'))->not->toContain('refresh-1')
        ->and(json_encode($connection->toArray()))->not->toContain('refresh-1');

    // The data centre Zoho names decides the host; nothing else does.
    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://accounts.zoho.eu/oauth/v2/token'));
    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://www.zohoapis.eu/books/v3/organizations'));
});

it('sends a newly confirmed invoice once, under its DEKA number, and updates it afterwards', function () {
    booksSyncConnect($this->company);

    $invoice = booksSyncInvoice($this->company, 'INV-000001', now()->toDateString());
    $item = booksSyncItem($this->company, BooksSyncItem::INVOICE, $invoice->id);

    expect($item?->status)->toBe(BooksSyncItem::WAITING);
    Queue::assertPushed(SendBooksSync::class, fn (SendBooksSync $job) => $job->companyId === $this->company->id);

    expect(app(BooksSync::class)->sendStep($this->company->id))->toBeFalse();

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && str_contains($request->url(), '/books/v3/invoices?')
        && str_contains($request->url(), 'organization_id=900')
        && str_contains($request->url(), 'ignore_auto_number_generation=true')
        && $request['invoice_number'] === $invoice->name
        // The customer and the tax the import linked, not new ones.
        && $request['customer_id'] === 'C-1'
        && $request['line_items'][0]['tax_id'] === 'T-G20'
        && (float) $request['line_items'][0]['rate'] === 100.0
        && (float) $request['line_items'][0]['quantity'] === 2.0);

    expect(zohoCalls('POST', '/invoices/NEW-INV/status/sent'))->toBe(1)
        ->and(zohoCalls('POST', '/contacts'))->toBe(0)
        ->and($item->refresh()->status)->toBe(BooksSyncItem::SENT)
        ->and(ZohoImportRecord::query()->where(['company_id' => $this->company->id, 'zoho_type' => 'invoice', 'zoho_id' => 'NEW-INV'])->value('record_id'))->toBe($invoice->id);

    // Delivered twice: nothing is left to send.
    app(BooksSync::class)->sendStep($this->company->id);
    expect(zohoCalls('POST', '/invoices'))->toBe(1);

    // Changed again: the same Zoho invoice is updated, never a second one.
    app(BooksSync::class)->invoiceChanged($invoice, 'push');
    app(BooksSync::class)->invoiceChanged($invoice, 'push');

    expect(BooksSyncItem::query()->where(['company_id' => $this->company->id, 'kind' => BooksSyncItem::INVOICE, 'record_id' => $invoice->id])->count())->toBe(1);

    app(BooksSync::class)->sendStep($this->company->id);

    expect(zohoCalls('POST', '/invoices'))->toBe(1)
        ->and(zohoCalls('PUT', '/invoices/NEW-INV'))->toBe(1);
});

it('voids a cancelled invoice in Zoho and deletes a deleted one, through the import link', function () {
    booksSyncConnect($this->company);

    $invoice = zohoInvoice($this->company, 'INV-000002');
    Move::withoutGlobalScopes()->whereKey($invoice->id)->update(['state' => MoveState::CANCEL->value]);

    app(BooksSync::class)->invoiceChanged($invoice->refresh(), 'void');
    app(BooksSync::class)->sendStep($this->company->id);

    expect(zohoCalls('POST', '/invoices/I-2/status/void'))->toBe(1)
        ->and(booksSyncItem($this->company, BooksSyncItem::INVOICE, $invoice->id)->remote_state)->toBe('void');

    // A record that no longer exists in DEKA but that Zoho has.
    ZohoImportRecord::query()->create(['company_id' => $this->company->id, 'zoho_type' => 'invoice', 'zoho_id' => 'I-GONE', 'record_type' => $invoice->getMorphClass(), 'record_id' => 987654321]);

    app(BooksSync::class)->queue($this->company->id, BooksSyncItem::INVOICE, 987654321, 'delete', 'INV-GONE', null);
    app(BooksSync::class)->sendStep($this->company->id);

    expect(zohoCalls('DELETE', '/invoices/I-GONE'))->toBe(1)
        ->and(ZohoImportRecord::query()->where(['company_id' => $this->company->id, 'zoho_id' => 'I-GONE'])->exists())->toBeFalse();
});

it('sends nothing dated before the connection, except what Zoho already has', function () {
    booksSyncConnect($this->company, now()->toDateString());

    $old = booksSyncInvoice($this->company, 'INV-000001', '2025-06-01');

    expect(booksSyncItem($this->company, BooksSyncItem::INVOICE, $old->id))->toBeNull();

    $imported = zohoInvoice($this->company, 'INV-000001');
    app(BooksSync::class)->invoiceChanged($imported, 'push');

    expect(booksSyncItem($this->company, BooksSyncItem::INVOICE, $imported->id)?->status)->toBe(BooksSyncItem::WAITING);
});

it('queues nothing for a company that is not connected', function () {
    $invoice = booksSyncInvoice($this->company, 'INV-000001', now()->toDateString());

    expect(BooksSyncItem::query()->count())->toBe(0);
    Queue::assertNotPushed(SendBooksSync::class);
    Http::assertNothingSent();

    expect($invoice->state)->toBe(MoveState::POSTED);
});

it('stops sending when Zoho says the daily limit is reached, and says until when', function () {
    $connection = booksSyncConnect($this->company);

    $invoice = booksSyncInvoice($this->company, 'INV-000001', now()->toDateString());

    $this->zohoAnswer = fn (Request $request) => str_contains($request->url(), '/books/v3/')
        ? Http::response(['code' => 45, 'message' => 'You have exceeded the maximum number of API calls for the day.'], 429)
        : null;

    expect(app(BooksSync::class)->sendStep($this->company->id))->toBeFalse();

    $sent = Http::recorded()->count();

    expect($connection->refresh()->isPaused())->toBeTrue()
        ->and($connection->paused_until->isTomorrow())->toBeTrue()
        // Not a failure of the record: it is sent when the pause ends.
        ->and(booksSyncItem($this->company, BooksSyncItem::INVOICE, $invoice->id)->status)->toBe(BooksSyncItem::WAITING);

    app(BooksSync::class)->sendStep($this->company->id);

    expect(Http::recorded()->count())->toBe($sent)
        ->and(app(BooksSync::class)->companiesWithDueItems())->not->toContain($this->company->id);
});

it('marks the connection broken when Zoho no longer accepts the sign-in', function () {
    $connection = booksSyncConnect($this->company);
    booksSyncInvoice($this->company, 'INV-000001', now()->toDateString());

    $this->zohoAnswer = fn (Request $request) => str_contains($request->url(), '/books/v3/')
        ? Http::response(['code' => 57, 'message' => 'You are not authorized to perform this operation'], 401)
        : Http::response(['error' => 'invalid_code']);

    app(BooksSync::class)->sendStep($this->company->id);

    expect($connection->refresh()->status)->toBe(BooksConnection::BROKEN)
        ->and($connection->last_error)->toBe('Zoho no longer accepts the sign-in. Connect again.');
});

it('never sends a record of another company, whatever the outbox row says', function () {
    $other = zohoTestCompany();
    booksSyncConnect($other);

    $foreign = zohoInvoice($this->company, 'INV-000002');

    BooksSyncItem::query()->create(['company_id' => $other->id, 'kind' => BooksSyncItem::INVOICE, 'record_id' => $foreign->id, 'action' => 'push', 'status' => BooksSyncItem::WAITING]);

    app(BooksSync::class)->sendStep($other->id);

    Http::assertNothingSent();

    expect(booksSyncItem($other, BooksSyncItem::INVOICE, $foreign->id)->status)->toBe(BooksSyncItem::SKIPPED);
});

it('sends a payment with the invoice it settles and the account the money went to', function () {
    booksSyncConnect($this->company);

    $paymentId = (int) ZohoImportRecord::query()->where(['company_id' => $this->company->id, 'zoho_type' => 'payment', 'zoho_id' => 'P-1:I-1'])->value('record_id');
    $payment = Payment::withoutGlobalScopes()->findOrFail($paymentId);

    app(BooksSync::class)->noticed($payment);
    app(BooksSync::class)->sendStep($this->company->id);

    $item = booksSyncItem($this->company, BooksSyncItem::PAYMENT, $payment->id);

    expect($item->reason)->toBeNull()
        ->and($item->status)->toBe(BooksSyncItem::SENT);

    $sent = Http::recorded(fn (Request $request) => $request->method() === 'PUT'
        && str_contains($request->url(), '/books/v3/customerpayments/P-1?'))->first()[0];

    expect($sent['customer_id'])->toBe('C-1')
        ->and((float) $sent['amount'])->toBe(240.0)
        ->and($sent['account_id'])->toBe('B-BANK')
        ->and($sent['invoices'])->toHaveCount(1)
        ->and($sent['invoices'][0]['invoice_id'])->toBe('I-1')
        ->and((float) $sent['invoices'][0]['amount_applied'])->toBe(240.0);
});

it('sends a new expense with its account and the account it was paid from, and deletes it in Zoho when deleted here', function () {
    booksSyncConnect($this->company);
    booksSyncUser([$this->company->id]);

    // Created by the import (a link) or mapped onto the chart (by code).
    $accountId = (int) ZohoImportRecord::query()->where(['company_id' => $this->company->id, 'zoho_type' => 'account', 'zoho_id' => 'A-TRAVEL'])->value('record_id')
        ?: (int) DB::table('accounts_accounts as account')
            ->join('accounts_account_companies as owner', 'owner.account_id', '=', 'account.id')
            ->where('owner.company_id', $this->company->id)
            ->where('account.code', ZohoImporter::initialLoad((int) $this->company->id)->mapping['accounts']['A-TRAVEL']['code'])
            ->value('account.id');
    $paymentId = (int) ZohoImportRecord::query()->where(['company_id' => $this->company->id, 'zoho_type' => 'payment', 'zoho_id' => 'P-1:I-1'])->value('record_id');
    $journalId = (int) Payment::withoutGlobalScopes()->whereKey($paymentId)->value('journal_id');

    $expense = app(ExpenseRecorder::class)->create([
        'date'               => now()->toDateString(),
        'amount'             => 45,
        'currency_id'        => $this->company->currency_id,
        'expense_account_id' => $accountId,
        'journal_id'         => $journalId,
        'reference'          => 'Taxi to the port',
    ], $this->company->id);

    app(BooksSync::class)->sendStep($this->company->id);

    $item = booksSyncItem($this->company, BooksSyncItem::EXPENSE, $expense->id);

    expect($item->reason)->toBeNull()
        ->and($item->status)->toBe(BooksSyncItem::SENT);

    $sent = Http::recorded(fn (Request $request) => $request->method() === 'POST'
        && str_contains($request->url(), '/books/v3/expenses?'))->first()[0];

    expect($sent['account_id'])->toBe('A-TRAVEL')
        ->and($sent['paid_through_account_id'])->toBe('B-BANK')
        ->and((float) $sent['amount'])->toBe(45.0)
        ->and($sent['reference_number'])->toBe($expense->number);

    app(ExpenseRecorder::class)->delete($expense->refresh(), 'Entered twice');
    app(BooksSync::class)->sendStep($this->company->id);

    expect(zohoCalls('DELETE', '/expenses/NEW-EXP'))->toBe(1)
        ->and(ZohoImportRecord::query()->where(['company_id' => $this->company->id, 'zoho_type' => ZohoBooksPusher::EXPENSE_LINK])->exists())->toBeFalse();
});

it('keeps a record under Not sent with a plain reason, and sends it on Retry once the cause is fixed', function () {
    booksSyncConnect($this->company);
    $user = booksSyncUser([$this->company->id]);

    $invoice = booksSyncInvoice($this->company, 'INV-000001', now()->toDateString());

    // Zoho refuses the document: a person must look at it.
    $this->zohoAnswer = fn (Request $request) => $request->method() === 'POST' && str_contains($request->url(), '/books/v3/invoices?')
        ? Http::response(['code' => 1001, 'message' => 'Invoice date is in a <b>locked</b> period.'], 400)
        : null;

    app(BooksSync::class)->sendStep($this->company->id);

    $item = booksSyncItem($this->company, BooksSyncItem::INVOICE, $invoice->id);

    expect($item->status)->toBe(BooksSyncItem::FAILED)
        ->and($item->reason)->toBe('Invoice date is in a locked period.')
        ->and($invoice->refresh()->state)->toBe(MoveState::POSTED);

    // The line on the invoice: Zoho's reason only for who can act on it.
    $books = app(BooksSync::class);

    expect($books->recordStatus($this->company->id, BooksSyncItem::INVOICE, $invoice->id, true))
        ->toBe('Not sent to Zoho Books: Invoice date is in a locked period.')
        ->and($books->recordStatus($this->company->id, BooksSyncItem::INVOICE, $invoice->id))
        ->toBe('Not sent to Zoho Books')
        ->and($books->recordStatus(zohoTestCompany()->id, BooksSyncItem::INVOICE, $invoice->id))
        ->toBeNull();

    Livewire::test(BooksSyncPage::class)
        ->assertSee('Not sent to Zoho')
        ->assertSee($invoice->name)
        ->assertSee('Invoice date is in a locked period.');

    $this->zohoAnswer = null;

    Livewire::test(BooksSyncPage::class)->call('retry', $item->id);
    Queue::assertPushed(SendBooksSync::class);

    app(BooksSync::class)->sendStep($this->company->id);

    expect($item->refresh()->status)->toBe(BooksSyncItem::SENT)
        ->and(app(BooksSync::class)->recordStatus($this->company->id, BooksSyncItem::INVOICE, $invoice->id))
        ->toBe('In Zoho Books');
});

it('tries again by itself when Zoho does not answer, three times, then waits for a person', function () {
    booksSyncConnect($this->company);
    $invoice = booksSyncInvoice($this->company, 'INV-000001', now()->toDateString());

    $this->zohoAnswer = fn (Request $request) => str_contains($request->url(), '/books/v3/') ? Http::response('', 503) : null;

    foreach ([5, 30, 180] as $minutes) {
        app(BooksSync::class)->sendStep($this->company->id);

        $item = booksSyncItem($this->company, BooksSyncItem::INVOICE, $invoice->id);

        expect($item->status)->toBe(BooksSyncItem::WAITING)
            ->and(round(now()->diffInMinutes($item->next_try_at)))->toEqual($minutes);

        $this->travelTo($item->next_try_at->addMinute());
    }

    app(BooksSync::class)->sendStep($this->company->id);

    expect(booksSyncItem($this->company, BooksSyncItem::INVOICE, $invoice->id)->status)->toBe(BooksSyncItem::FAILED);
});

it('forgets the sign-in on disconnect and keeps the links, so connecting again creates nothing twice', function () {
    $connection = booksSyncConnect($this->company);
    $user = booksSyncUser([$this->company->id]);

    $links = ZohoImportRecord::query()->where('company_id', $this->company->id)->count();

    app(BooksSync::class)->disconnect($user, $this->company->id);

    expect(BooksConnection::query()->whereKey($connection->id)->exists())->toBeFalse()
        ->and(ZohoImportRecord::query()->where('company_id', $this->company->id)->count())->toBe($links);

    Http::assertSent(fn (Request $request) => str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/oauth/v2/token/revoke'));
});

it('lists the company\'s Zoho Books connection on Settings › Integrations, without Zoho\'s own error text', function () {
    $connection = booksSyncConnect($this->company);

    expect(CompanyIntegrations::rows()->get('books-'.$this->company->id))
        ->toMatchArray(['provider' => 'Fixture Books', 'status' => CompanyIntegrations::WORKING]);

    $connection->forceFill(['status' => BooksConnection::BROKEN, 'last_error' => 'Synthetic Zoho refusal text'])->save();

    $rows = CompanyIntegrations::rows();

    expect($rows->get('books-'.$this->company->id)['status'])->toBe(CompanyIntegrations::FAILING)
        ->and(json_encode($rows->values()))->not->toContain('Synthetic Zoho refusal text')
        ->not->toContain('refresh-1');
});
