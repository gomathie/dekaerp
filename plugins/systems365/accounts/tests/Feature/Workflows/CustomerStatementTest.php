<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\PrintAndSendAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ViewInvoice;
use Systems365\Account\Mail\Invoice\Actions\InvoiceEmail;
use Systems365\Account\Models\Move;
use Systems365\Account\Support\CustomerStatement;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Support\Models\Company;
use Systems365\Support\Support\ReportPdf;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * IZ-D2 (invoice parity plan, user "accept all" 2026-12-11; Zoho's "Attach customer
 * statement"): the statement lists what this customer still owes this
 * company in the invoice's currency, and nothing else: no paid invoice, no
 * other customer, no other company.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    DB::table('plugins')->updateOrInsert(['name' => 'accounts'], ['is_installed' => true, 'is_active' => true, 'updated_at' => now()]);
    Package::$plugins = Plugin::all()->keyBy('name');
    URL::resolveMissingNamedRoutesUsing(fn () => '#');
    AccountHelper::actingAsAdmin();
});

function statementInvoice($partner, float $price, array $overrides = []): Move
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $partner, overrides: $overrides);
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: $price);

    return AccountHelper::post($invoice)->refresh();
}

it('lists only what this customer still owes this company, with the total and ageing', function () {
    $customer = AccountHelper::partner();
    $other = AccountHelper::partner();

    $old = statementInvoice($customer, 300, ['invoice_date' => now()->subDays(75), 'invoice_date_due' => now()->subDays(45)]);
    $current = statementInvoice($customer, 200);
    $paid = statementInvoice($customer, 90);
    AccountHelper::bankJournal();
    AccountHelper::pay($paid);
    AccountHelper::pay($current, 50);
    $notTheirs = statementInvoice($other, 999);

    $names = CustomerStatement::openLines($current->refresh())->map(fn ($line) => $line->move->name)->all();

    expect($names)->toContain($old->name)
        ->and($names)->toContain($current->name)
        ->and($names)->not->toContain($paid->name)
        ->and($names)->not->toContain($notTheirs->name);

    $report = CustomerStatement::data($current);
    $html = ReportPdf::html($report);

    expect($report['tables'][0]['total']['cells'][5])->toBe(money(450, $current->currency?->name))
        ->and($report['tables'][1]['rows'][0]['cells'][2])->toBe(money(300, $current->currency?->name))
        ->and($html)->toContain(e($customer->name))
        ->and($html)->not->toContain(e($notTheirs->name));
});

it('leaves out another company\'s invoices to the same customer', function () {
    $customer = AccountHelper::partner();
    $mine = statementInvoice($customer, 120);
    $theirs = statementInvoice($customer, 700);

    DB::table('accounts_account_moves')->where('id', $theirs->id)->update(['company_id' => Company::factory()->create()->id]);

    $names = CustomerStatement::openLines($mine)->map(fn ($line) => $line->move->name)->all();

    expect($names)->toBe([$mine->name]);
});

it('attaches the customer statement to the invoice email only when asked', function () {
    Mail::fake();

    $customer = AccountHelper::partner();
    $customer->forceFill(['email' => 'client@example.test'])->saveQuietly();
    $invoice = statementInvoice($customer, 500);

    Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
        ->callAction(PrintAndSendAction::class, data: [
            'partners'         => [$customer->id],
            'subject'          => 'Your invoice',
            'attach_statement' => true,
        ])
        ->assertHasNoActionErrors();

    Mail::assertSent(InvoiceEmail::class, fn (InvoiceEmail $mail): bool => count($mail->attachments()) === 2);
});
