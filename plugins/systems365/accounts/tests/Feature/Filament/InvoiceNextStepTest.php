<?php

use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ViewInvoice;
use Systems365\Account\Models\Move;
use Systems365\Account\Support\InvoiceNextStep;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * Invoice parity plan IZ-2/IZ-3 (user, 2026-12-11, from Zoho Books): the top of a
 * customer invoice says where it stands ("Overdue by 3 days", "Due in 5
 * days", "Paid") and what to do next, using the same overdue rule as
 * Send reminder.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'accounts'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');

    AccountHelper::actingAsAdmin();
});

function nextStepInvoice(?int $dueInDays, bool $post = true): Move
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE);

    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 80);

    if (! $post) {
        return $invoice->refresh();
    }

    $posted = AccountHelper::post($invoice);

    if ($dueInDays !== null) {
        $posted->forceFill(['invoice_date_due' => now()->addDays($dueInDays)->toDateString()])->save();
    }

    return $posted->refresh();
}

it('says an overdue invoice is overdue and asks for a reminder or the payment', function () {
    $invoice = nextStepInvoice(-3);

    expect(InvoiceNextStep::for($invoice))->toMatchArray([
        'status'  => 'Overdue by 3 days',
        'color'   => 'danger',
        'message' => 'Payment is overdue. Send a reminder, or record the payment if it has arrived.',
    ]);

    Livewire::test(ViewInvoice::class, ['record' => $invoice->getKey()])
        ->assertOk()
        ->assertSee('Overdue by 3 days')
        ->assertSee('Payment is overdue.');
});

it('counts the days until an open invoice is due', function () {
    expect(InvoiceNextStep::for(nextStepInvoice(5))['status'])->toBe('Due in 5 days')
        ->and(InvoiceNextStep::for(nextStepInvoice(0))['status'])->toBe('Due today');
});

it('says a paid invoice is paid and asks for nothing', function () {
    $invoice = nextStepInvoice(-3);
    $invoice->forceFill(['payment_state' => PaymentState::PAID])->saveQuietly();

    expect(InvoiceNextStep::for($invoice->refresh()))->toMatchArray(['color' => 'success', 'message' => null]);
});

it('tells a draft to be confirmed or sent', function () {
    expect(InvoiceNextStep::for(nextStepInvoice(null, post: false)))->toMatchArray([
        'status' => 'Draft',
        'color'  => 'gray',
    ]);
});

it('says nothing on documents other than customer invoices', function () {
    $bill = AccountHelper::invoice(MoveType::IN_INVOICE);

    expect(InvoiceNextStep::for($bill))->toBeNull();
});
