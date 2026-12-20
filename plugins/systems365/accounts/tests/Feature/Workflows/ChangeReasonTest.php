<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\CancelAction as InvoiceCancelAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\ResetToDraftAction as InvoiceResetToDraftAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ViewInvoice;
use Systems365\Account\Filament\Resources\PaymentResource\Actions\ResetToDraftAction as PaymentResetToDraftAction;
use Systems365\Account\Models\Move;
use Systems365\Chatter\Models\Message;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * Accounting plan, A2b (user, 2026-11-13, "like Zoho Books; customers ask
 * to reduce or increase a price"): reopening a confirmed document needs a
 * reason, enforced in MoveWorkflow, and the reason is kept in the
 * document's history under the document's company.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'accounts'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    AccountHelper::actingAsAdmin();

    $this->income = AccountHelper::account('income');
});

function changeReasonInvoice(): Move
{
    $move = AccountHelper::invoice(MoveType::OUT_INVOICE);

    AccountHelper::productLine($move, test()->income, qty: 1, priceUnit: 500);

    return AccountHelper::compute($move);
}

it('refuses to reset a posted invoice without a reason', function () {
    $posted = AccountHelper::post(changeReasonInvoice());

    expect(fn () => AccountFacade::resetToDraftMove($posted->refresh(), '   '))
        ->toThrow(Exception::class, 'Give a reason for changing a confirmed document.');

    expect($posted->refresh()->state)->toBe(MoveState::POSTED);
});

it('keeps the reason in the document history under the document company', function () {
    $posted = AccountHelper::post(changeReasonInvoice());

    AccountFacade::resetToDraftMove($posted->refresh(), 'Customer asked for a 10% discount');

    $message = Message::query()
        ->withoutGlobalScopes()
        ->where('messageable_id', $posted->id)
        ->where('body', 'like', '%Customer asked for a 10% discount%')
        ->first();

    expect($posted->refresh()->state)->toBe(MoveState::DRAFT)
        ->and($message)->not->toBeNull()
        ->and($message->company_id)->toBe($posted->company_id)
        ->and($message->body)->toContain('Reset to draft. Reason:');
});

it('escapes the reason, so it cannot inject markup into the history', function () {
    $posted = AccountHelper::post(changeReasonInvoice());

    AccountFacade::resetToDraftMove($posted->refresh(), '<script>alert(1)</script>');

    $body = Message::query()->withoutGlobalScopes()->where('messageable_id', $posted->id)
        ->where('body', 'like', '%Reset to draft%')->value('body');

    expect($body)->not->toContain('<script>')
        ->and($body)->toContain('&lt;script&gt;');
});

it('needs no reason for a draft or an already cancelled document', function () {
    $draft = changeReasonInvoice();

    expect(AccountFacade::cancelMove($draft->refresh())->state)->toBe(MoveState::CANCEL)
        ->and(AccountFacade::resetToDraftMove($draft->refresh())->state)->toBe(MoveState::DRAFT);
});

/**
 * UX finding 2026-12-04: cancelling a posted invoice took two steps, Reset to
 * draft and then Cancel. Cancel now does it in one, with a reason, but never
 * on a document with a payment or credit applied: the match would be left on
 * cancelled lines and the money would look spent.
 */
it('cancels a posted invoice in one step and keeps the reason', function () {
    $posted = AccountHelper::post(changeReasonInvoice());

    AccountFacade::cancelMove($posted->refresh(), 'Customer ordered twice');

    $body = Message::query()->withoutGlobalScopes()->where('messageable_id', $posted->id)
        ->where('body', 'like', '%Customer ordered twice%')->value('body');

    expect($posted->refresh()->state)->toBe(MoveState::CANCEL)
        ->and($body)->toContain('Cancelled. Reason:');
});

it('refuses to cancel a posted invoice without a reason', function () {
    $posted = AccountHelper::post(changeReasonInvoice());

    expect(fn () => AccountFacade::cancelMove($posted->refresh(), ''))
        ->toThrow(Exception::class, 'Give a reason for changing a confirmed document.');

    expect($posted->refresh()->state)->toBe(MoveState::POSTED);
});

it('refuses to cancel a posted invoice that has a payment applied', function () {
    $posted = AccountHelper::post(changeReasonInvoice());

    AccountHelper::pay($posted->refresh(), 200);

    expect(fn () => AccountFacade::cancelMove($posted->refresh(), 'Customer ordered twice'))
        ->toThrow(Exception::class, 'This document has a payment or credit applied, so it cannot be cancelled.');

    expect($posted->refresh()->state)->toBe(MoveState::POSTED);
});

it('offers Cancel on a posted invoice, asking why, and closes with Close', function () {
    $posted = AccountHelper::post(changeReasonInvoice())->refresh();
    $draft = changeReasonInvoice()->refresh();

    // Since UF-044a the button asks the page it sits on whether this person
    // may edit the document, so it needs a real page and an editor.
    FilamentHelper::actingAs(['view_any_account_invoice', 'view_account_invoice', 'update_account_invoice']);

    $onPosted = InvoiceCancelAction::make()->record($posted)
        ->livewire(Livewire::test(ViewInvoice::class, ['record' => $posted->id])->instance());
    $onDraft = InvoiceCancelAction::make()->record($draft)
        ->livewire(Livewire::test(ViewInvoice::class, ['record' => $draft->id])->instance());

    expect($onPosted->isVisible())->toBeTrue()
        ->and($onPosted->getModalHeading())->toBe(__('accounts::filament/resources/invoice/actions/cancel-action.modal.heading'))
        ->and($onPosted->getModalCancelActionLabel())->toBe(__('filament-actions::view.single.modal.actions.close.label'))
        // A draft still cancels with one click, no dialog.
        ->and($onDraft->isVisible())->toBeTrue()
        ->and($onDraft->shouldOpenModal())->toBeFalse();
});

it('closes the reset dialog with Close, not Cancel', function () {
    // UX finding 2026-12-04: the dialog's "Cancel" was read as cancelling
    // the invoice, which is the next action on the page.
    $close = __('filament-actions::view.single.modal.actions.close.label');

    expect(InvoiceResetToDraftAction::make()->getModalCancelActionLabel())->toBe($close)
        ->and(PaymentResetToDraftAction::make()->getModalCancelActionLabel())->toBe($close);
});
