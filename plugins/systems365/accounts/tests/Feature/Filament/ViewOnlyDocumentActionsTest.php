<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Enums\PaymentStatus;
use Systems365\Account\Filament\Resources\BillResource\Pages\ViewBill;
use Systems365\Account\Filament\Resources\CreditNoteResource\Pages\ViewCreditNote;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\CancelAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\ConfirmAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\PrintAndSendAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\ResetToDraftAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\ReverseAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\SetAsCheckedAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ViewInvoice;
use Systems365\Account\Filament\Resources\PaymentResource\Actions\CancelAction as PaymentCancelAction;
use Systems365\Account\Filament\Resources\PaymentResource\Actions\ConfirmAction as PaymentConfirmAction;
use Systems365\Account\Filament\Resources\PaymentResource\Actions\ResetToDraftAction as PaymentResetToDraftAction;
use Systems365\Account\Filament\Resources\PaymentResource\Pages\ViewPayment;
use Systems365\Account\Filament\Resources\RefundResource\Pages\ViewRefund;
use Systems365\Account\Livewire\InvoiceSummary;
use Systems365\Account\Models\Invoice;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\PartialReconcile;
use Systems365\Account\Models\Payment;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * UF-044a (upstream #1816) and UF-044b (#1813): a user whose role grants only
 * "view" could Confirm, Cancel, Reset to draft, Set as checked and Reverse
 * invoices, bills, credit notes and refunds, and Confirm, Cancel or Reset a
 * payment, from the view pages; the totals box's Add and Unlink checked no
 * permission and took any partial or line id the browser sent. Every one now
 * asks `DocumentEditAccess::mayChange()` (the page resource's `canEdit()`),
 * when it is shown and again when it runs.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'accounts'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

/**
 * @return array<int, string>
 */
function viewOnlyPermissions(string $model): array
{
    return ["view_any_account_{$model}", "view_account_{$model}"];
}

/**
 * @return array<int, string>
 */
function editorPermissions(string $model): array
{
    return [...viewOnlyPermissions($model), "update_account_{$model}"];
}

function viewOnlyDocument(MoveType $type, bool $posted = false): Move
{
    AccountHelper::bankJournal();

    $document = AccountHelper::invoice($type);
    $account = in_array($type, [MoveType::IN_INVOICE, MoveType::IN_REFUND], true)
        ? AccountHelper::account('expense')
        : AccountHelper::account('income');

    AccountHelper::productLine($document, $account, qty: 2, priceUnit: 100);

    return $posted ? AccountHelper::post($document) : AccountHelper::compute($document);
}

it('hides confirm, cancel and send from a view-only user on a draft invoice and refuses a crafted call', function () {
    FilamentHelper::actingAs(viewOnlyPermissions('invoice'));

    $invoice = viewOnlyDocument(MoveType::OUT_INVOICE);

    Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
        ->assertOk()
        ->assertActionHidden(ConfirmAction::class)
        ->assertActionHidden(CancelAction::class)
        ->assertActionHidden(PrintAndSendAction::class)
        // What a crafted request sends; callAction() would stop at "hidden".
        ->call('mountAction', ConfirmAction::getDefaultName())
        ->call('mountAction', CancelAction::getDefaultName());

    expect($invoice->refresh()->state)->toBe(MoveState::DRAFT);
});

it('hides reset, cancel, set as checked and reverse from a view-only user on a posted invoice', function () {
    FilamentHelper::actingAs([...viewOnlyPermissions('invoice'), 'create_account_credit::note']);

    $invoice = viewOnlyDocument(MoveType::OUT_INVOICE, posted: true);
    $invoice->forceFill(['checked' => false])->saveQuietly();
    $movesBefore = Move::query()->withoutGlobalScopes()->count();

    Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
        ->assertOk()
        ->assertActionHidden(ResetToDraftAction::class)
        ->assertActionHidden(CancelAction::class)
        ->assertActionHidden(SetAsCheckedAction::class)
        ->assertActionHidden(ReverseAction::class)
        ->call('mountAction', ResetToDraftAction::getDefaultName())
        ->call('mountAction', SetAsCheckedAction::getDefaultName())
        ->call('mountAction', ReverseAction::getDefaultName());

    expect($invoice->refresh()->state)->toBe(MoveState::POSTED)
        ->and((bool) $invoice->checked)->toBeFalse()
        ->and(Move::query()->withoutGlobalScopes()->count())->toBe($movesBefore);
});

it('still lets an editor confirm a draft invoice', function () {
    FilamentHelper::actingAs(editorPermissions('invoice'));

    $invoice = viewOnlyDocument(MoveType::OUT_INVOICE);

    Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
        ->assertActionVisible(ConfirmAction::class)
        ->assertActionVisible(CancelAction::class)
        ->callAction(ConfirmAction::class);

    expect($invoice->refresh()->state)->toBe(MoveState::POSTED);
});

it('shows an editor the posted actions, reverse included', function () {
    FilamentHelper::actingAs(editorPermissions('invoice'));

    $invoice = viewOnlyDocument(MoveType::OUT_INVOICE, posted: true);
    $invoice->forceFill(['checked' => false])->saveQuietly();

    Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
        ->assertActionVisible(ResetToDraftAction::class)
        ->assertActionVisible(CancelAction::class)
        ->assertActionVisible(SetAsCheckedAction::class)
        ->assertActionVisible(ReverseAction::class);
});

it('applies the same rule on bills, credit notes and refunds', function (MoveType $type, string $page, string $model) {
    $document = viewOnlyDocument($type);

    FilamentHelper::actingAs(viewOnlyPermissions($model));

    Livewire::test($page, ['record' => $document->id])
        ->assertOk()
        ->assertActionHidden(ConfirmAction::class)
        ->assertActionHidden(CancelAction::class)
        ->call('mountAction', ConfirmAction::getDefaultName());

    expect($document->refresh()->state)->toBe(MoveState::DRAFT);

    FilamentHelper::actingAs(editorPermissions($model));

    Livewire::test($page, ['record' => $document->id])
        ->assertActionVisible(ConfirmAction::class)
        ->assertActionVisible(CancelAction::class);
})->with([
    'bill'        => [MoveType::IN_INVOICE, ViewBill::class, 'bill'],
    'credit note' => [MoveType::OUT_REFUND, ViewCreditNote::class, 'credit::note'],
    'refund'      => [MoveType::IN_REFUND, ViewRefund::class, 'refund'],
]);

/**
 * Payment has no factory: a draft is a copy of a real payment with no journal
 * entry and no number, as one looks before it is confirmed.
 */
function viewOnlyPaidPayment(): Payment
{
    AccountHelper::actingAsAdmin();

    $invoice = viewOnlyDocument(MoveType::OUT_INVOICE, posted: true);
    AccountHelper::pay($invoice);

    return Payment::withoutGlobalScopes()->latest('id')->firstOrFail();
}

it('hides confirm, cancel and reset on a payment from a view-only user', function () {
    $paid = viewOnlyPaidPayment();
    $draft = $paid->replicate();
    $draft->forceFill(['state' => PaymentStatus::DRAFT, 'move_id' => null, 'name' => null])->saveQuietly();

    FilamentHelper::actingAs(viewOnlyPermissions('payment'));

    Livewire::test(ViewPayment::class, ['record' => $draft->id])
        ->assertOk()
        ->assertActionHidden(PaymentConfirmAction::class)
        ->assertActionHidden(PaymentCancelAction::class)
        ->call('mountAction', PaymentConfirmAction::getDefaultName())
        ->call('mountAction', PaymentCancelAction::getDefaultName());

    Livewire::test(ViewPayment::class, ['record' => $paid->id])
        ->assertActionHidden(PaymentResetToDraftAction::class)
        ->call('mountAction', PaymentResetToDraftAction::getDefaultName());

    expect($draft->refresh()->state)->toBe(PaymentStatus::DRAFT)
        ->and($paid->refresh()->state)->not->toBe(PaymentStatus::DRAFT);

    FilamentHelper::actingAs(editorPermissions('payment'));

    Livewire::test(ViewPayment::class, ['record' => $draft->id])
        ->assertActionVisible(PaymentConfirmAction::class)
        ->assertActionVisible(PaymentCancelAction::class);

    Livewire::test(ViewPayment::class, ['record' => $paid->id])
        ->assertActionVisible(PaymentResetToDraftAction::class);
});

function viewOnlyPaidInvoice(): Invoice
{
    AccountHelper::actingAsAdmin();

    $invoice = viewOnlyDocument(MoveType::OUT_INVOICE, posted: true);
    AccountHelper::pay($invoice);

    return Invoice::query()->withoutGlobalScopes()->findOrFail($invoice->id);
}

function viewOnlyPartialOf(Move $invoice): PartialReconcile
{
    $ids = $invoice->refresh()->lines->pluck('id');

    return PartialReconcile::query()
        ->whereIn('debit_move_id', $ids)
        ->orWhereIn('credit_move_id', $ids)
        ->firstOrFail();
}

it('does not let a view-only user unlink a payment in the totals box', function () {
    $invoice = viewOnlyPaidInvoice();
    $partial = viewOnlyPartialOf($invoice);

    FilamentHelper::actingAs(viewOnlyPermissions('invoice'));

    Livewire::test(InvoiceSummary::class, ['record' => $invoice])
        ->assertActionHidden('unReconcile', ['partial_id' => $partial->id])
        ->call('mountAction', 'unReconcile', ['partial_id' => $partial->id]);

    expect(PartialReconcile::query()->whereKey($partial->id)->exists())->toBeTrue()
        ->and($invoice->refresh()->payment_state)->not->toBe(PaymentState::NOT_PAID);
});

it('refuses a partial id that is not one of the invoice\'s own payments, without an error', function () {
    $invoice = viewOnlyPaidInvoice();
    $otherPartial = viewOnlyPartialOf(viewOnlyPaidInvoice());

    FilamentHelper::actingAs(editorPermissions('invoice'));

    Livewire::test(InvoiceSummary::class, ['record' => $invoice])
        ->callAction('unReconcile', arguments: ['partial_id' => $otherPartial->id])
        ->assertNotified(__('accounts::system.document-edit.not-on-document'))
        ->callAction('unReconcile', arguments: ['partial_id' => 999999999])
        ->callAction('reconcile', arguments: ['lineId' => 999999999]);

    expect(PartialReconcile::query()->whereKey($otherPartial->id)->exists())->toBeTrue();
});

it('lets an editor unlink the invoice\'s own payment', function () {
    $invoice = viewOnlyPaidInvoice();
    $partial = viewOnlyPartialOf($invoice);

    FilamentHelper::actingAs(editorPermissions('invoice'));

    Livewire::test(InvoiceSummary::class, ['record' => $invoice])
        ->callAction('unReconcile', arguments: ['partial_id' => $partial->id]);

    expect(PartialReconcile::query()->whereKey($partial->id)->exists())->toBeFalse()
        ->and($invoice->refresh()->payment_state)->toBe(PaymentState::NOT_PAID);
});
