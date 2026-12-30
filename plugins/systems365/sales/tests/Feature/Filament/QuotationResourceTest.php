<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Account\Models\PaymentTerm;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions\BackToQuotationAction;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions\CancelQuotationAction;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions\ConfirmAction;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions\LockAndUnlockAction;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Actions\SendByEmailAction;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages\CreateQuotation;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages\EditQuotation;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages\ListQuotations;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages\ViewQuotation;
use Systems365\Sale\Models\Order;
use Systems365\Support\Models\Currency;
use Systems365\Support\Models\CurrencyRate;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../Helpers/SaleHelper.php';

beforeEach(function () {
    foreach (['inventories', 'sales', 'accounts'] as $plugin) {
        TestBootstrapHelper::ensurePluginInstalled($plugin);

        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

function quotationRecord(?int $userId = null, OrderState $state = OrderState::DRAFT): Order
{
    $order = SaleHelper::order([
        'state'   => $state,
        'user_id' => $userId,
    ]);

    SaleHelper::line($order, SaleHelper::product(), qty: 2, priceUnit: 100);

    return $order->refresh();
}

it('forbids listing quotations without permission', function () {
    FilamentHelper::actingAs([]);

    Livewire::test(ListQuotations::class)->assertForbidden();
});

it('lists quotations with their key columns for authorized users', function () {
    $user = FilamentHelper::actingAs(['view_any_sale_quotation']);

    $quotation = quotationRecord($user->id);

    Livewire::test(ListQuotations::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$quotation])
        ->assertCanRenderTableColumn('name')
        ->assertCanRenderTableColumn('partner.name')
        ->assertCanRenderTableColumn('state');
});

/**
 * Plan #9 R-9 (2026-11-25): the company a customer works for under their
 * name, as on the invoice list. The order date stays its own visible column
 * (user, 2026-11-22; OrderResourceTest pins it), so it is not repeated under
 * the number.
 */
it('shows the customer\'s company under the customer and keeps the order date column', function () {
    $user = FilamentHelper::actingAs(['view_any_sale_quotation']);

    $quotation = quotationRecord($user->id);

    $acme = Partner::factory()->create(['company_id' => current_company_id(), 'name' => 'Acme Holdings Ltd']);
    $quotation->partner->forceFill(['parent_id' => $acme->getKey()])->save();

    Livewire::test(ListQuotations::class)
        ->assertCanSeeTableRecords([$quotation])
        ->assertSee('Acme Holdings Ltd')
        ->assertCanRenderTableColumn('date_order');
});

it('finds a quotation by searching its number', function () {
    $user = FilamentHelper::actingAs(['view_any_sale_quotation']);

    $quotation = quotationRecord($user->id);

    Livewire::test(ListQuotations::class)
        ->searchTable($quotation->name)
        ->assertCanSeeTableRecords([$quotation]);
});

it('renders the quotation create page', function () {
    FilamentHelper::actingAs(['view_any_sale_quotation', 'create_sale_quotation']);

    Livewire::test(CreateQuotation::class)->assertOk();
});

it('creates a quotation through the create form', function () {
    FilamentHelper::actingAs(['view_any_sale_quotation', 'create_sale_quotation']);

    $partner = SaleHelper::partner();

    Livewire::test(CreateQuotation::class)
        ->fillForm([
            'partner_id'      => $partner->id,
            'date_order'      => now(),
            'validity_date'   => now()->addDays(30),
            'payment_term_id' => PaymentTerm::query()->value('id'),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Order::query()->where('partner_id', $partner->id)->exists())->toBeTrue();
});

it('requires a customer to create a quotation', function () {
    FilamentHelper::actingAs(['view_any_sale_quotation', 'create_sale_quotation']);

    Livewire::test(CreateQuotation::class)
        ->fillForm([
            'partner_id' => null,
            'date_order' => now(),
        ])
        ->call('create')
        ->assertHasFormErrors(['partner_id']);
});

it('renders the quotation edit page', function () {
    $user = FilamentHelper::actingAs(['view_any_sale_quotation', 'update_sale_quotation']);

    $quotation = quotationRecord($user->id);

    Livewire::test(EditQuotation::class, ['record' => $quotation->id])->assertOk();
});

it('shows the expiration date on the edit page so it can be moved', function () {
    $user = FilamentHelper::actingAs(['view_any_sale_quotation', 'update_sale_quotation']);

    $quotation = quotationRecord($user->id);

    Livewire::test(EditQuotation::class, ['record' => $quotation->id])
        ->assertFormFieldIsVisible('validity_date')
        ->assertFormFieldIsEnabled('validity_date');
});

it('offers the confirm action on a draft quotation', function () {
    $user = FilamentHelper::actingAs(['view_any_sale_quotation', 'update_sale_quotation']);

    $quotation = quotationRecord($user->id);

    Livewire::test(EditQuotation::class, ['record' => $quotation->id])
        ->assertOk()
        ->assertActionVisible(ConfirmAction::class)
        ->assertActionHidden(LockAndUnlockAction::class);
});

it('confirms a draft quotation into a sale order through the action', function () {
    $user = FilamentHelper::actingAs(['view_any_sale_quotation', 'update_sale_quotation']);

    $quotation = quotationRecord($user->id);

    Livewire::test(EditQuotation::class, ['record' => $quotation->id])
        ->assertOk()
        ->callAction(ConfirmAction::class);

    expect($quotation->refresh()->state)->toBe(OrderState::SALE);
});

/**
 * User, 2026-11-26: Confirm changes the quotation, so it needs the right to
 * edit it. The view page used to offer it to anyone who could open the
 * quotation; a call of the hidden action must not confirm it either.
 */
it('hides confirm from a user who may not edit the quotation', function () {
    $user = FilamentHelper::actingAs(['view_any_sale_quotation', 'view_sale_quotation']);

    $quotation = quotationRecord($user->id);

    Livewire::test(ViewQuotation::class, ['record' => $quotation->id])
        ->assertOk()
        ->assertActionHidden(ConfirmAction::class)
        // What a crafted request sends; callAction() would stop at "hidden".
        ->call('mountAction', ConfirmAction::getDefaultName());

    expect($quotation->refresh()->state)->toBe(OrderState::DRAFT);
});

it('hides cancel, email and lock from a user who may only view the quotation', function () {
    $user = FilamentHelper::actingAs(['view_any_sale_quotation', 'view_sale_quotation']);

    $draft = quotationRecord($user->id);

    Livewire::test(ViewQuotation::class, ['record' => $draft->id])
        ->assertOk()
        ->assertActionHidden(CancelQuotationAction::class)
        ->assertActionHidden(SendByEmailAction::class)
        ->call('mountAction', CancelQuotationAction::getDefaultName());

    expect($draft->refresh()->state)->toBe(OrderState::DRAFT);

    $confirmed = quotationRecord($user->id, OrderState::SALE);

    Livewire::test(ViewQuotation::class, ['record' => $confirmed->id])
        ->assertOk()
        ->assertActionHidden(LockAndUnlockAction::class)
        ->assertActionHidden(CancelQuotationAction::class);
});

it('hides the confirm action and offers lock once the quotation is confirmed', function () {
    $user = FilamentHelper::actingAs(['view_any_sale_quotation', 'update_sale_quotation']);

    $quotation = quotationRecord($user->id, OrderState::SALE);

    Livewire::test(EditQuotation::class, ['record' => $quotation->id])
        ->assertOk()
        ->assertActionHidden(ConfirmAction::class)
        ->assertActionVisible(LockAndUnlockAction::class);
});

it('offers the cancel action on a draft quotation', function () {
    $user = FilamentHelper::actingAs(['view_any_sale_quotation', 'update_sale_quotation']);

    $quotation = quotationRecord($user->id);

    Livewire::test(EditQuotation::class, ['record' => $quotation->id])
        ->assertOk()
        ->assertActionVisible(CancelQuotationAction::class)
        ->assertActionHidden(BackToQuotationAction::class);
});

it('offers the back to quotation action only on a cancelled quotation', function () {
    $user = FilamentHelper::actingAs(['view_any_sale_quotation', 'update_sale_quotation']);

    $quotation = quotationRecord($user->id, OrderState::CANCEL);

    Livewire::test(EditQuotation::class, ['record' => $quotation->id])
        ->assertOk()
        ->assertActionVisible(BackToQuotationAction::class)
        ->assertActionHidden(CancelQuotationAction::class)
        ->assertActionHidden(ConfirmAction::class);
});

it('returns a cancelled quotation to draft through the back to quotation action', function () {
    $user = FilamentHelper::actingAs(['view_any_sale_quotation', 'update_sale_quotation']);

    $quotation = quotationRecord($user->id, OrderState::CANCEL);

    Livewire::test(EditQuotation::class, ['record' => $quotation->id])
        ->assertOk()
        ->callAction(BackToQuotationAction::class);

    expect($quotation->refresh()->state)->toBe(OrderState::DRAFT);
});

it('lists a quotation to a user of the owning company', function () {
    FilamentHelper::actingAsCompanyUser(SaleHelper::company(), ['view_any_sale_quotation']);

    $quotation = quotationRecord();

    Livewire::test(ListQuotations::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$quotation]);
});

it('hides a quotation owned by another company from the list', function () {
    FilamentHelper::actingAsCompanyUser(SaleHelper::company(), ['view_any_sale_quotation']);

    $quotation = quotationRecord();

    FilamentHelper::actingAsCompanyUser(CompanyHelper::company(), ['view_any_sale_quotation']);

    Livewire::test(ListQuotations::class)
        ->assertOk()
        ->assertCanNotSeeTableRecords([$quotation]);
});

it('refuses to open a quotation owned by another company', function () {
    FilamentHelper::actingAsCompanyUser(SaleHelper::company(), ['view_any_sale_quotation']);

    $quotation = quotationRecord();

    FilamentHelper::actingAsCompanyUser(CompanyHelper::company(), [
        'view_any_sale_quotation',
        'update_sale_quotation',
    ]);

    // Livewire 4.4 answers a record outside the page's query with a 404
    // response instead of throwing; the refusal is the same.
    Livewire::test(EditQuotation::class, ['record' => $quotation->id])
        ->assertNotFound();
});

/**
 * User, 2026-11-19: currency conversion on quotations, as on invoices
 * (v1.12.2). Switching the currency converts every line at the company's
 * rate; without a rate the lines stay and the user is warned.
 */
it('converts every quotation line when the currency is switched', function () {
    $user = FilamentHelper::actingAs(['view_any_sale_quotation', 'update_sale_quotation']);

    $company = SaleHelper::company();
    $foreign = Currency::query()->whereKeyNot($company->currency_id)->firstOrFail();
    $foreign->forceFill(['active' => true])->save();
    $foreign->rates()->delete();
    CurrencyRate::factory()->create([
        'currency_id' => $foreign->id,
        'company_id'  => $company->id,
        'rate'        => 2.0,
        'name'        => now()->subYears(5)->toDateString(),
    ]);

    $quotation = quotationRecord($user->id);
    SaleHelper::line($quotation, SaleHelper::product(), qty: 1, priceUnit: 100);
    SaleHelper::compute($quotation);

    $component = Livewire::test(EditQuotation::class, ['record' => $quotation->id]);

    expect((float) collect($component->get('data.products'))->first()['price_unit'])->toBe(100.0);

    $component->set('data.currency_id', $foreign->id);

    $line = collect($component->get('data.products'))->first();

    // quotationRecord() brings its own line (quantity 2): the subtotal is the
    // converted price times that quantity.
    expect((float) $line['price_unit'])->toBe(200.0)
        ->and((float) $line['price_subtotal'])->toBe(200.0 * (float) $line['product_qty']);
});
