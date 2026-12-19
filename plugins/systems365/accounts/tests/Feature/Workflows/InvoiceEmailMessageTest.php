    FIXED   ...................................... 1 file, 1 style issue fixed  
  ✓ plugins/systems365/accounts/tests/Feature/Workflows/InvoiceEmailMessageTest.php unary_operator_spaces, not_operator_with_successor_space, ordered_imports  

<?php

use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Facades\Account;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\PrintAndSendAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ViewInvoice;
use Systems365\Account\Mail\Invoice\Actions\InvoiceEmail;
use Systems365\Account\Models\Move;
use Systems365\Partner\Models\BankAccount;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * Plan 10, item 4 (2026-11-25): "Print & Send" opened with a fixed English
 * message signed "Administrator", whoever sent it, and "for account N/A"
 * when the invoice had no bank account. It now speaks the sender's
 * language, is signed with the sender's name and the company, and names the
 * account only when there is one.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'accounts'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    $this->user = AccountHelper::actingAsAdmin();
    $this->user->forceFill(['name' => 'Ama Sender'])->saveQuietly();
});

/**
 * Print & Send from the invoice page, one request per step: open, fill, submit.
 * Not `callAction()`: from the second call in a process on, Livewire leaves
 * the component the test holds in its dehydrated form, the helper finds no
 * mounted action name and returns without submitting or failing, so nothing
 * was sent and the test blamed the action (2026-12-19). A browser always
 * starts from the snapshot, as these steps do.
 *
 * @param  array<string, mixed>  $data
 */
function sendInvoiceFromItsPage(Move $invoice, array $data): Testable
{
    return Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
        ->assertActionVisible(PrintAndSendAction::class)
        ->mountAction(PrintAndSendAction::class)
        ->fillForm($data)
        ->callMountedAction();
}

it('signs the invoice email with the sender and the company, without a bank sentence when no account is set', function () {
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, AccountHelper::partner());

    $message = PrintAndSendAction::defaultMessage($invoice->refresh());

    expect($message)->toContain('Ama Sender')
        ->and($message)->toContain(e($invoice->company->name))
        ->and($message)->toContain(e($invoice->name))
        ->and($message)->not->toContain('Administrator')
        ->and($message)->not->toContain('N/A')
        ->and($message)->not->toContain('When making the payment');
});

it('names the bank account in the invoice email when the invoice has one', function () {
    $partner = AccountHelper::partner();
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $partner);

    $account = BankAccount::factory()->create(['partner_id' => $partner->id, 'account_number' => 'GH-0042-7781']);
    $invoice->forceFill(['partner_bank_id' => $account->id])->saveQuietly();

    $message = PrintAndSendAction::defaultMessage($invoice->refresh());

    expect($message)->toContain('When making the payment')
        ->and($message)->toContain('GH-0042-7781');
});

it('writes the invoice email in the sender\'s language', function () {
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, AccountHelper::partner());

    app()->setLocale('fr');

    $message = PrintAndSendAction::defaultMessage($invoice->refresh());

    expect($message)->toContain('Cordialement')
        ->and($message)->toContain('Bonjour')
        ->and($message)->not->toContain('Best regards');
});

it('escapes a contact name in the invoice email', function () {
    $partner = AccountHelper::partner();
    $partner->forceFill(['name' => '<script>alert(1)</script>'])->saveQuietly();

    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $partner);

    $message = PrintAndSendAction::defaultMessage($invoice->refresh());

    expect($message)->not->toContain('<script>')
        ->and($message)->toContain('&lt;script&gt;');
});

it('confirms a draft customer invoice when it is sent, as Mark as sent does in Zoho', function () {
    // TRACE365, user 2026-11-30: sending takes an invoice out of draft.
    Mail::fake();

    $partner = AccountHelper::partner();
    $partner->forceFill(['email' => 'client@example.test'])->saveQuietly();
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $partner);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 500);
    $invoice = AccountHelper::compute($invoice)->refresh();

    expect(PrintAndSendAction::sendsDraft($invoice))->toBeTrue();

    sendInvoiceFromItsPage($invoice, [
        'partners' => [$partner->id],
        'subject'  => 'Your invoice',
    ])
        ->assertHasNoActionErrors();

    expect($invoice->refresh()->state)->toBe(MoveState::POSTED)
        ->and($invoice->name)->not->toBe('/');
});

it('does not offer Print & Send on a cancelled invoice', function () {
    // User, 2026-12-05: sending a cancelled invoice tells the customer they
    // owe money they do not owe.
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, AccountHelper::partner());
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 500);
    $invoice = AccountHelper::compute($invoice)->refresh();

    Account::cancelMove($invoice);

    expect($invoice->refresh()->state)->toBe(MoveState::CANCEL);

    Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
        ->assertActionHidden(PrintAndSendAction::class);
});

it('does not offer sending a draft supplier bill', function () {
    $bill = AccountHelper::invoice(MoveType::IN_INVOICE, AccountHelper::partner());

    expect(PrintAndSendAction::sendsDraft($bill->refresh()))->toBeFalse();
});

/**
 * IZ-4 (invoice parity plan, Zoho's invoice email): the mail opens with a card holding
 * the amount, number and dates; the invoice PDF is a switch; "Copy me" sends
 * one copy to the sender's own address, never to a typed one.
 */
it('sends the invoice card, attaches the PDF when asked, and copies the sender once', function () {
    Mail::fake();
    $this->user->forceFill(['email' => 'ama.sender@example.test'])->saveQuietly();

    $partner = AccountHelper::partner();
    $partner->forceFill(['email' => 'client@example.test'])->saveQuietly();
    $second = AccountHelper::partner();
    $second->forceFill(['email' => 'accounts@example.test'])->saveQuietly();
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $partner);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 500);
    $invoice = AccountHelper::compute($invoice)->refresh();

    sendInvoiceFromItsPage($invoice, [
        'partners'   => [$partner->id, $second->id],
        'subject'    => 'Your invoice',
        'attach_pdf' => false,
        'copy_me'    => true,
    ])
        ->assertHasNoActionErrors();

    $invoice->refresh();
    $sent = [];

    Mail::assertSent(InvoiceEmail::class, function (InvoiceEmail $mail) use ($invoice, &$sent): bool {
        $sent[] = $mail;
        $html = $mail->render();

        return str_contains($html, e($invoice->name))
            && str_contains($html, __('accounts::filament/resources/invoice/actions/print-and-send.card.due-date'))
            && $mail->attachments() === [];
    });

    expect($sent)->toHaveCount(2)
        ->and(collect($sent)->filter(fn (InvoiceEmail $mail): bool => $mail->hasCc('ama.sender@example.test')))->toHaveCount(1);
});

it('attaches the invoice PDF by default', function () {
    Mail::fake();

    $partner = AccountHelper::partner();
    $partner->forceFill(['email' => 'client@example.test'])->saveQuietly();
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $partner);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 500);
    $invoice = AccountHelper::compute($invoice)->refresh();

    sendInvoiceFromItsPage($invoice, [
        'partners' => [$partner->id],
        'subject'  => 'Your invoice',
    ])
        ->assertHasNoActionErrors();

    Mail::assertSent(InvoiceEmail::class, fn (InvoiceEmail $mail): bool => count($mail->attachments()) === 1 && ! $mail->hasCc('ama.sender@example.test'));
});

/**
 * UF-044m (upstream #1810): with no chosen contact holding an email address,
 * Print & Send reported success, wrote a "sent" message on the invoice and,
 * on a draft, confirmed it first. Now it warns and changes nothing.
 */
it('warns, sends nothing and leaves a draft unconfirmed when no recipient has an email address', function () {
    Mail::fake();

    $partner = AccountHelper::partner();
    $partner->forceFill(['email' => null])->saveQuietly();
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $partner);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 500);
    $invoice = AccountHelper::compute($invoice)->refresh();
    $messages = $invoice->messages()->count();

    sendInvoiceFromItsPage($invoice, [
        'partners' => [$partner->id],
        'subject'  => 'Your invoice',
    ]);

    // Asked of the notification store, not the component: halt() ends the
    // call before the component takes its notifications, so the chained
    // Livewire assertion never sees one that was sent.
    Notification::assertNotified(__('accounts::filament/resources/invoice/actions/print-and-send.modal.notification.no-recipient.title'));

    // The invoice email only: setting up the contact and invoice mails their
    // followers through chatter, which is not what this test is about.
    Mail::assertNotSent(InvoiceEmail::class);

    expect($invoice->refresh()->state)->toBe(MoveState::DRAFT)
        ->and($invoice->messages()->count())->toBe($messages);
});

it('names who was emailed when an invoice is sent', function () {
    Mail::fake();

    $partner = AccountHelper::partner();
    $partner->forceFill(['name' => 'Kofi Client', 'email' => 'kofi@example.test'])->saveQuietly();
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $partner);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 500);
    AccountHelper::post($invoice);

    Account::printAndSendMove($invoice->refresh(), [
        'partners'    => [$partner->id],
        'subject'     => 'Your invoice',
        'description' => '<p>Your invoice</p>',
        'files'       => [],
    ]);

    Mail::assertSent(InvoiceEmail::class);

    Notification::assertNotified(
        Notification::make()
            ->success()
            ->title(__('accounts::filament/resources/invoice/actions/print-and-send.modal.notification.invoice-sent.title'))
            ->body(__('accounts::filament/resources/invoice/actions/print-and-send.modal.notification.invoice-sent.sent-to', [
                'recipients' => 'Kofi Client (kofi@example.test)',
            ])),
    );
});
