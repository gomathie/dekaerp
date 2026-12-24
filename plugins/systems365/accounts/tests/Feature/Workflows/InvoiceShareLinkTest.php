<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\DisableShareLinksAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\ShareLinkAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ViewInvoice;
use Systems365\Account\Models\InvoiceShareLink;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\InvoiceShareLinks;
use Systems365\Chatter\Models\Message;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginAccess;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * IZ-8 (invoice parity plan, Zoho's "Share Invoice Link"; IZ-D4 public only): a link
 * that opens one posted customer invoice and its PDF without signing in.
 * Made only by someone who may send the invoice; the token is stored only
 * as a hash; expired, disabled or cancelled answers 404; the page is never
 * indexed and starts no session.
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
    Mail::fake();
    Queue::fake();
});

function sharedInvoice(): Move
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 125);

    return AccountHelper::post($invoice)->refresh();
}

function shareToken(string $url): string
{
    return basename(parse_url($url, PHP_URL_PATH));
}

it('opens a shared invoice and its PDF without signing in, stores only the hash and counts each opening', function () {
    $invoice = sharedInvoice();
    $url = app(InvoiceShareLinks::class)->issue($invoice, today()->addDays(30));
    $token = shareToken($url);

    $link = InvoiceShareLink::withoutGlobalScopes()->sole();
    expect($link->token_hash)->toBe(hash('sha256', $token))
        ->and($link->token_hash)->not->toBe($token)
        ->and($link->company_id)->toBe($invoice->company_id)
        ->and($link->expires_at->toDateString())->toBe(today()->addDays(30)->toDateString());

    auth()->guard('web')->logout();

    $this->get($url)
        ->assertOk()
        ->assertSee((string) $invoice->name)
        ->assertSee(__('accounts::invoice-share.download'))
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertCookieMissing(config('session.cookie'));

    $this->get(route('accounts.invoice-share.pdf', ['token' => $token]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($link->refresh()->opened_count)->toBe(1)
        ->and($link->last_opened_at)->not->toBeNull();
});

it('answers 404 for an unknown, expired, disabled or cancelled link', function () {
    $invoice = sharedInvoice();
    $service = app(InvoiceShareLinks::class);

    $this->get(route('accounts.invoice-share.show', ['token' => str_repeat('a', 64)]))->assertNotFound();

    $disabled = shareToken($service->issue($invoice, today()->addDays(10)));
    expect($service->revokeAll($invoice))->toBe(1);
    $this->get(route('accounts.invoice-share.show', ['token' => $disabled]))->assertNotFound();

    $expired = shareToken($service->issue($invoice, today()->addDay()));
    $this->travel(2)->days();
    $this->get(route('accounts.invoice-share.show', ['token' => $expired]))->assertNotFound();
    $this->travelBack();

    $cancelled = shareToken($service->issue($invoice, today()->addDays(10)));
    Move::withoutGlobalScopes()->whereKey($invoice->id)->update(['state' => MoveState::CANCEL]);
    $this->get(route('accounts.invoice-share.show', ['token' => $cancelled]))->assertNotFound();
    $this->get(route('accounts.invoice-share.pdf', ['token' => $cancelled]))->assertNotFound();
});

it('refuses a draft, an expiry out of range and a user who may not send the invoice', function () {
    $invoice = sharedInvoice();
    $service = app(InvoiceShareLinks::class);

    expect(fn () => $service->issue(AccountHelper::invoice(MoveType::OUT_INVOICE), today()->addDays(5)))
        ->toThrow(ValidationException::class, __(InvoiceShareLinks::LANG.'.refused'))
        ->and(fn () => $service->issue($invoice, today()))
        ->toThrow(ValidationException::class, __(InvoiceShareLinks::LANG.'.expiry-out-of-range', ['days' => InvoiceShareLinks::MAX_DAYS]))
        ->and(fn () => $service->issue($invoice, today()->addDays(InvoiceShareLinks::MAX_DAYS + 1)))
        ->toThrow(ValidationException::class, __(InvoiceShareLinks::LANG.'.expiry-out-of-range', ['days' => InvoiceShareLinks::MAX_DAYS]));

    FilamentHelper::actingAs(['view_any_account_invoice', 'view_account_invoice']);

    expect(fn () => $service->issue($invoice, today()->addDays(5)))
        ->toThrow(ValidationException::class, __(InvoiceShareLinks::LANG.'.refused'))
        ->and(fn () => $service->revokeAll($invoice))
        ->toThrow(ValidationException::class, __(InvoiceShareLinks::LANG.'.refused'));
    expect(InvoiceShareLink::withoutGlobalScopes()->count())->toBe(0);

    Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
        ->assertOk()
        ->assertActionHidden(ShareLinkAction::class);
});

it('makes and disables links from the Share menu and writes both to the invoice history', function () {
    $invoice = sharedInvoice();
    FilamentHelper::actingAs(['view_any_account_invoice', 'view_account_invoice', 'update_account_invoice']);

    Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
        ->assertOk()
        ->assertActionHidden(DisableShareLinksAction::class)
        ->callAction(ShareLinkAction::class, data: ['expires_on' => today()->addDays(20)->toDateString()])
        ->assertHasNoActionErrors()
        ->assertNotified(__(InvoiceShareLinks::LANG.'.created'));

    expect(app(InvoiceShareLinks::class)->liveCount($invoice))->toBe(1);

    Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
        ->assertActionVisible(DisableShareLinksAction::class)
        ->callAction(DisableShareLinksAction::class)
        ->assertHasNoActionErrors();

    expect(app(InvoiceShareLinks::class)->liveCount($invoice))->toBe(0);

    $history = Message::withoutGlobalScopes()
        ->where('messageable_type', $invoice->getMorphClass())
        ->where('messageable_id', $invoice->id)
        ->pluck('body')->implode("\n");
    expect($history)->toContain('created a share link valid until')
        ->and($history)->toContain('disabled 1 share link(s)');
});

it('opens WhatsApp with a fresh link and the customer\'s own number, never a deleted contact\'s', function () {
    $invoice = sharedInvoice();
    Partner::withoutGlobalScopes()->whereKey($invoice->partner_id)->update(['mobile' => '+233 24 412 3456', 'phone' => null]);
    $url = app(InvoiceShareLinks::class)->issue($invoice, today()->addDays(10));

    $whatsApp = ShareLinkAction::whatsAppUrl($invoice, $url);

    expect($whatsApp)->toStartWith('https://wa.me/233244123456?text=')
        ->and(rawurldecode($whatsApp))->toContain($url)->toContain((string) $invoice->name);

    // A deleted contact is shown on old documents, never messaged (UF-041).
    Partner::withoutGlobalScopes()->whereKey($invoice->partner_id)->update(['deleted_at' => now()]);

    expect(ShareLinkAction::whatsAppUrl($invoice, $url))->toStartWith('https://wa.me/?text=');
});
