<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\CloneAction;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ViewInvoice;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Services\InvoiceCloner;
use Systems365\Chatter\Models\Message;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginAccess;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * IZ-7 (invoice parity plan, Zoho's "Clone"): a new draft in the source invoice's own
 * company, dated today, with the same customer and lines; never the old
 * number, payments or a rate someone confirmed.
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
});

function cloneSourceInvoice(): Move
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, overrides: ['invoice_date' => today()->subMonth(), 'date' => today()->subMonth()]);
    AccountHelper::displayLine($invoice, DisplayType::LINE_SECTION, 'Consulting');
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 3, priceUnit: 40, taxes: [AccountHelper::taxWithAccounts()]);

    return AccountHelper::post($invoice)->refresh();
}

it('makes a draft dated today with the same customer, lines and taxes', function () {
    $source = cloneSourceInvoice();

    $copy = app(InvoiceCloner::class)->clone($source);

    $sourceLine = MoveLine::withoutGlobalScopes()->where('move_id', $source->id)->where('display_type', DisplayType::PRODUCT)->first();
    $copyLine = MoveLine::withoutGlobalScopes()->where('move_id', $copy->id)->where('display_type', DisplayType::PRODUCT)->first();

    expect($copy->id)->not->toBe($source->id)
        ->and($copy->state)->toBe(MoveState::DRAFT)
        ->and($copy->move_type)->toBe(MoveType::OUT_INVOICE)
        ->and($copy->company_id)->toBe($source->company_id)
        ->and($copy->partner_id)->toBe($source->partner_id)
        ->and($copy->invoice_date->toDateString())->toBe(today()->toDateString())
        ->and($copy->currency_rate_source)->not->toBe('manual')
        ->and((float) $copy->amount_total)->toBe((float) $source->amount_total)
        ->and($copyLine->product_id)->toBe($sourceLine->product_id)
        ->and((float) $copyLine->quantity)->toBe(3.0)
        ->and($copyLine->taxes->modelKeys())->toBe($sourceLine->taxes->modelKeys())
        ->and(MoveLine::withoutGlobalScopes()->where('move_id', $copy->id)->where('display_type', DisplayType::LINE_SECTION)->value('name'))->toBe('Consulting');

    expect(Message::withoutGlobalScopes()->where('messageable_id', $copy->id)->where('messageable_type', $copy->getMorphClass())->pluck('body')->implode("\n"))
        ->toContain((string) $source->name);
});

it('refuses someone who may not create invoices, a vendor bill and an archived customer', function () {
    $source = cloneSourceInvoice();
    $bill = AccountHelper::invoice(MoveType::IN_INVOICE);

    expect(InvoiceCloner::mayClone(auth()->user(), $bill))->toBeFalse();

    $source->partner->delete();
    expect(fn () => app(InvoiceCloner::class)->clone($source->refresh()))
        ->toThrow(ValidationException::class, __(InvoiceCloner::LANG.'.clone.archived-customer'));
    $source->partner()->withTrashed()->first()->restore();

    FilamentHelper::actingAs(['view_any_account_invoice', 'view_account_invoice']);
    expect(fn () => app(InvoiceCloner::class)->clone($source))
        ->toThrow(ValidationException::class, __(InvoiceCloner::LANG.'.clone.refused'));

    expect(Move::withoutGlobalScopes()->where('move_type', MoveType::OUT_INVOICE)->count())->toBe(1);
});

it('offers Clone in the More menu and opens the new draft', function () {
    $source = cloneSourceInvoice();
    FilamentHelper::actingAs(['view_any_account_invoice', 'view_account_invoice', 'create_account_invoice', 'update_account_invoice']);

    Livewire::test(ViewInvoice::class, ['record' => $source->id])
        ->assertOk()
        ->assertActionVisible(CloneAction::class)
        ->callAction(CloneAction::class)
        ->assertHasNoActionErrors()
        ->assertRedirect();

    expect(Move::withoutGlobalScopes()->where('move_type', MoveType::OUT_INVOICE)->where('state', MoveState::DRAFT)->count())->toBe(1);
});
