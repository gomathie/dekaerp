<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\ExpectedPaymentAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\SendReminderAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\StopRemindersAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ViewInvoice;
use Systems365\Account\Models\InvoiceFollowUp;
use Systems365\Account\Models\InvoiceReminder;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\InvoiceFollowUps;
use Systems365\Account\Services\InvoiceReminders;
use Systems365\Chatter\Models\Message;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginAccess;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * IZ-5 (invoice parity plan, Zoho's Reminders menu): stop automatic reminders for one
 * invoice and record when the customer expects to pay. Only someone who
 * may send the invoice a reminder may change either, and every change is
 * written to the invoice's history.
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
    Mail::fake();
    Queue::fake();
});

function followUpInvoice(int $daysOverdue = 7): Move
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 80);
    $invoice = AccountHelper::post($invoice);
    $invoice->partner->forceFill(['email' => 'follow-up-customer@example.com'])->save();
    $invoice->forceFill(['invoice_date_due' => today()->subDays($daysOverdue)])->save();

    return $invoice->refresh();
}

function followUpHistory(Move $move): array
{
    return Message::withoutGlobalScopes()
        ->where('messageable_type', $move->getMorphClass())
        ->where('messageable_id', $move->id)
        ->pluck('body')->all();
}

it('skips a stopped invoice in automatic reminders and picks it up again once resumed', function () {
    $invoice = followUpInvoice();
    $service = app(InvoiceReminders::class);
    $service->configure((int) $invoice->company_id, true, 7);

    app(InvoiceFollowUps::class)->stopReminders($invoice, true);
    $service->queueDue();
    expect(InvoiceReminder::withoutGlobalScopes()->count())->toBe(0);

    app(InvoiceFollowUps::class)->stopReminders($invoice, false);
    $service->queueDue();
    expect(InvoiceReminder::withoutGlobalScopes()->where('move_id', $invoice->id)->count())->toBe(1);

    $history = implode("\n", followUpHistory($invoice));
    expect($history)->toContain('Automatic reminders stopped by')
        ->and($history)->toContain('Automatic reminders resumed by');
});

it('does not send an automatic reminder queued before reminders were stopped', function () {
    $invoice = followUpInvoice();
    $service = app(InvoiceReminders::class);
    $service->configure((int) $invoice->company_id, true, 7);
    $service->queueDue();
    $delivery = InvoiceReminder::withoutGlobalScopes()->firstOrFail();

    app(InvoiceFollowUps::class)->stopReminders($invoice, true);
    $service->deliver($delivery->id);

    expect($delivery->refresh()->status)->toBe('skipped');
    Mail::assertNothingSent();
});

it('records an expected payment date, refuses an impossible one, and clears it', function () {
    $invoice = followUpInvoice();
    $service = app(InvoiceFollowUps::class);

    expect(fn () => $service->setExpectedPayment($invoice, $invoice->invoice_date->copy()->subDay(), null))
        ->toThrow(ValidationException::class, __(InvoiceFollowUps::LANG.'.date-before-invoice'));
    expect(fn () => $service->setExpectedPayment($invoice, today()->addWeek(), str_repeat('x', InvoiceFollowUps::NOTE_MAX + 1)))
        ->toThrow(ValidationException::class, __(InvoiceFollowUps::LANG.'.note-too-long', ['max' => InvoiceFollowUps::NOTE_MAX]));
    expect(InvoiceFollowUp::forMove($invoice))->toBeNull();

    $promised = today()->addWeek();
    $service->setExpectedPayment($invoice, $promised, 'Said <b>Friday</b> by phone');
    $followUp = InvoiceFollowUp::forMove($invoice);
    expect($followUp->expected_payment_date->toDateString())->toBe($promised->toDateString())
        ->and($followUp->company_id)->toBe($invoice->company_id)
        ->and(implode("\n", followUpHistory($invoice)))->toContain('Said &lt;b&gt;Friday&lt;/b&gt; by phone');

    $service->setExpectedPayment($invoice, null, 'ignored');
    expect(InvoiceFollowUp::forMove($invoice)->expected_payment_date)->toBeNull()
        ->and(InvoiceFollowUp::forMove($invoice)->expected_payment_note)->toBeNull()
        ->and(implode("\n", followUpHistory($invoice)))->toContain('Expected payment date removed by');
});

it('refuses a user who may not send reminders and a draft invoice', function () {
    $invoice = followUpInvoice();
    $draft = AccountHelper::invoice(MoveType::OUT_INVOICE);

    expect(fn () => app(InvoiceFollowUps::class)->stopReminders($draft, true))
        ->toThrow(ValidationException::class, __(InvoiceFollowUps::LANG.'.refused'));

    FilamentHelper::actingAs(['view_any_account_invoice', 'view_account_invoice']);

    expect(fn () => app(InvoiceFollowUps::class)->stopReminders($invoice, true))
        ->toThrow(ValidationException::class, __(InvoiceFollowUps::LANG.'.refused'))
        ->and(fn () => app(InvoiceFollowUps::class)->setExpectedPayment($invoice, today(), null))
        ->toThrow(ValidationException::class, __(InvoiceFollowUps::LANG.'.refused'));
    expect(InvoiceFollowUp::withoutGlobalScopes()->count())->toBe(0);

    Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
        ->assertOk()
        ->assertActionHidden(StopRemindersAction::class)
        ->assertActionHidden(ExpectedPaymentAction::class);
});

it('offers send, stop and the expected date in the Reminders menu and shows them on the invoice', function () {
    $invoice = followUpInvoice();
    FilamentHelper::actingAs(['view_any_account_invoice', 'view_account_invoice', 'update_account_invoice']);

    $promised = Carbon::today()->addDays(5);

    Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
        ->assertOk()
        ->assertActionVisible(SendReminderAction::class)
        ->callAction(StopRemindersAction::class)
        ->assertHasNoActionErrors()
        ->callAction(ExpectedPaymentAction::class, data: [
            'expected_payment_date' => $promised->toDateString(),
            'expected_payment_note' => 'Paying after the month end',
        ])
        ->assertHasNoActionErrors();

    expect(InvoiceFollowUps::remindersStopped($invoice))->toBeTrue();

    Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
        ->assertOk()
        ->assertSee(__(InvoiceFollowUps::LANG.'.stopped-badge'))
        ->assertSee(__(InvoiceFollowUps::LANG.'.expected-on', ['date' => $promised->translatedFormat('j M Y')]))
        ->assertSee(__(InvoiceFollowUps::LANG.'.resume'));
});
