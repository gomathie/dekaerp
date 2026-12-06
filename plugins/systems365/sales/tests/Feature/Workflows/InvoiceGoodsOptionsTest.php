<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\EditInvoice;
use Systems365\Account\Models\Move;
use Systems365\Inventory\Enums\DeliveryStep;
use Systems365\Inventory\Enums\ReceptionStep;
use Systems365\Inventory\Models\CompanySetting;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Product\Enums\ProductType;
use Systems365\Sale\Services\OrderFromInvoice;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/SaleHelper.php';

/**
 * Services, not only goods (plan 10, user decision 2026-11-25): "Create
 * sales order" and "Customer has taken the goods" appear on a customer
 * invoice only while a line holds a product that makes a delivery. An
 * invoice of services only shows neither.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('sales');

    foreach (['inventories', 'sales'] as $plugin) {
        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');
    PluginAccess::flush();

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    SaleHelper::actingAsAdmin();

    $this->warehouse = InventoryHelper::warehouse(ReceptionStep::ONE_STEP, DeliveryStep::ONE_STEP);
});

/**
 * A draft customer invoice with no order, one line of this product: built
 * through an order whose links are then removed.
 */
function draftInvoiceSelling($product): Move
{
    $order = SaleHelper::order(['warehouse_id' => test()->warehouse->id]);
    SaleHelper::line($order, $product, 1, 80);
    SaleHelper::compute($order);

    $invoice = SaleHelper::createInvoice($order);

    DB::table('sales_order_invoices')->where('move_id', $invoice->id)->delete();
    DB::table('sales_order_line_invoices')
        ->whereIn('invoice_line_id', $invoice->lines()->pluck('id'))
        ->delete();
    $order->forceDelete();

    $invoice->lines()->where('display_type', 'product')->update(['quantity' => 1]);
    AccountFacade::computeAccountMove($invoice->refresh());

    return $invoice->refresh();
}

it('offers the sales order and goods boxes on an invoice that sells goods', function () {
    $invoice = draftInvoiceSelling(SaleHelper::product(['type' => ProductType::GOODS]));

    Livewire::test(EditInvoice::class, ['record' => $invoice->id])
        ->assertFormFieldVisible('create_sale_order')
        ->fillForm(['create_sale_order' => true])
        ->assertFormFieldVisible('goods_delivered_now');
});

/**
 * Sentry DEKAERP-2N (2026-12-04, CR-6 Zambia check): typing an item that is
 * not a product puts "typed:<text>" in the item box until the line becomes a
 * line without a product. The goods check sent that text to the database as
 * a product id, PostgreSQL refused it, and the whole form update failed.
 */
it('turns a typed item into a line without a product on an invoice with goods options', function () {
    $invoice = draftInvoiceSelling(SaleHelper::product(['type' => ProductType::GOODS]));

    $component = Livewire::test(EditInvoice::class, ['record' => $invoice->id]);
    $key = array_key_first($component->get('data.products'));

    $component->set("data.products.{$key}.product_id", 'typed:Consulting hours')
        ->assertOk()
        ->assertSet("data.products.{$key}.without_product", true)
        ->assertSet("data.products.{$key}.name", 'Consulting hours');
});

it('shows none of the goods options on an invoice of services only', function () {
    $invoice = draftInvoiceSelling(SaleHelper::product(['type' => ProductType::SERVICE, 'is_storable' => false]));

    Livewire::test(EditInvoice::class, ['record' => $invoice->id])
        ->assertFormFieldHidden('create_sale_order')
        ->fillForm(['create_sale_order' => true])
        ->assertFormFieldHidden('goods_delivered_now');
});

/**
 * Perpetual valuation (TRACE365, 2026-12-02): in a company that records
 * stock value as goods move, cost of goods sold comes from the delivery, so
 * a goods invoice always makes its order and delivery. The box is ticked
 * and locked, and saving with it cleared still requests the order.
 */
it('always makes the order for goods in a company that records stock value as goods move', function () {
    $invoice = draftInvoiceSelling(SaleHelper::product(['type' => ProductType::GOODS]));

    $settings = CompanySetting::forCompany((int) $invoice->company_id);
    $settings->forceFill(['stock_valuation' => CompanySetting::PERPETUAL, 'perpetual_since' => now()]);
    $settings->company_id = $invoice->company_id;
    $settings->save();

    Livewire::test(EditInvoice::class, ['record' => $invoice->id])
        ->assertFormFieldVisible('create_sale_order')
        ->assertFormFieldDisabled('create_sale_order')
        ->fillForm(['create_sale_order' => false, 'invoice_date_due' => now()->addDays(30)->toDateString()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(OrderFromInvoice::class)->link($invoice->refresh()))->not->toBeNull();
});
