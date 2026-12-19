<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Account\Models\PaymentTerm;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages\CreateQuotation;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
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

/**
 * UF-044j (upstream #1802): changing the customer of a saved draft or sent
 * quotation kept the first customer's delivery and invoice addresses.
 * OrderFactory fills both addresses with a partner of its own, so these
 * tests set them to the first customer explicitly.
 */
it('moves the delivery and invoice addresses to the new customer of a draft quotation', function (OrderState $state) {
    FilamentHelper::actingAs(['view_any_sale_quotation', 'update_sale_quotation']);

    $first = Partner::factory()->create(['company_id' => current_company_id()]);
    $second = Partner::factory()->create(['company_id' => current_company_id()]);

    $quotation = SaleHelper::order(['partner_id' => $first->id, 'partner_shipping_id' => $first->id, 'partner_invoice_id' => $first->id, 'state' => $state]);

    expect($quotation->partner_shipping_id)->toBe($first->id);

    $quotation->update(['partner_id' => $second->id]);

    expect($quotation->refresh()->partner_shipping_id)->toBe($second->id)
        ->and($quotation->partner_invoice_id)->toBe($second->id);
})->with([
    'draft' => [OrderState::DRAFT],
    'sent'  => [OrderState::SENT],
]);

it('keeps an address set in the same save as the customer change', function () {
    FilamentHelper::actingAs(['view_any_sale_quotation', 'update_sale_quotation']);

    $first = Partner::factory()->create(['company_id' => current_company_id()]);
    $second = Partner::factory()->create(['company_id' => current_company_id()]);
    $warehouse = Partner::factory()->create(['company_id' => current_company_id(), 'parent_id' => $second->id]);

    $quotation = SaleHelper::order(['partner_id' => $first->id]);

    $quotation->update(['partner_id' => $second->id, 'partner_shipping_id' => $warehouse->id]);

    expect($quotation->refresh()->partner_shipping_id)->toBe($warehouse->id)
        ->and($quotation->partner_invoice_id)->toBe($second->id);
});

it('leaves the addresses of a confirmed order alone', function () {
    FilamentHelper::actingAs(['view_any_sale_order', 'update_sale_order']);

    $first = Partner::factory()->create(['company_id' => current_company_id()]);
    $second = Partner::factory()->create(['company_id' => current_company_id()]);

    $order = SaleHelper::order(['partner_id' => $first->id, 'partner_shipping_id' => $first->id, 'partner_invoice_id' => $first->id, 'state' => OrderState::SALE]);

    $order->update(['partner_id' => $second->id]);

    expect($order->refresh()->partner_shipping_id)->toBe($first->id)
        ->and($order->partner_invoice_id)->toBe($first->id);
});

/**
 * UF-044k (upstream #1866): choosing a customer emptied a payment term the
 * clerk had already picked whenever the customer had none of its own; the
 * term is required, so the save was refused.
 */
it('keeps the chosen payment term when the customer has none', function () {
    FilamentHelper::actingAs(['view_any_sale_quotation', 'create_sale_quotation']);

    $term = PaymentTerm::query()->firstOrFail();
    $customer = Partner::factory()->create(['company_id' => current_company_id(), 'property_payment_term_id' => null]);

    Livewire::test(CreateQuotation::class)
        ->fillForm(['payment_term_id' => $term->id])
        ->fillForm(['partner_id' => $customer->id])
        ->assertFormSet(['payment_term_id' => $term->id]);
});

it('takes the customer\'s own payment term when it has one', function () {
    FilamentHelper::actingAs(['view_any_sale_quotation', 'create_sale_quotation']);

    $terms = PaymentTerm::query()->orderBy('id')->limit(2)->get();

    expect($terms)->toHaveCount(2);

    $customer = Partner::factory()->create(['company_id' => current_company_id(), 'property_payment_term_id' => $terms[1]->id]);

    Livewire::test(CreateQuotation::class)
        ->fillForm(['payment_term_id' => $terms[0]->id])
        ->fillForm(['partner_id' => $customer->id])
        ->assertFormSet(['payment_term_id' => $terms[1]->id]);
});
