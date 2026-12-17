<?php

use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Account\Models\Move;
use Systems365\Partner\Models\Partner;
use Systems365\Product\Enums\PriceListKind;
use Systems365\Product\Models\CustomerPriceList;
use Systems365\Product\Models\PriceList;
use Systems365\Product\Models\PriceListItem;
use Systems365\Product\Models\ProductSupplier;
use Systems365\Product\Services\PriceResolver;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource\Pages\EditQuotation;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/SaleHelper.php';

/**
 * Plan 09 PL-6: quotations and sales orders use PriceResolver. The old
 * vendor-price branch must not open a sales line at the purchase price.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('sales');
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    TestBootstrapHelper::ensurePluginInstalled('products');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

it('opens a new quotation line at the customer\'s list price', function () {
    SaleHelper::actingAsAdmin();

    $customer = SaleHelper::partner();
    $product = SaleHelper::product(['price' => 100]);
    $list = PriceList::factory()->create([
        'company_id'  => SaleHelper::company()->id,
        'currency_id' => SaleHelper::currency()->id,
        'kind'        => PriceListKind::PER_ITEM,
        'is_active'   => true,
    ]);
    CustomerPriceList::create(['partner_id' => $customer->id, 'price_list_id' => $list->id]);
    PriceListItem::create([
        'price_list_id' => $list->id,
        'product_id'    => $product->id,
        'min_quantity'  => 0,
        'fixed_price'   => 80,
    ]);

    $lines = QuotationResource::applyListPrices(
        [['product_id' => $product->id, 'product_qty' => 1, 'product_uom_id' => $product->uom_id, 'price_unit' => 100]],
        SaleHelper::company()->id,
        SaleHelper::currency()->id,
        $customer->id,
    );

    expect((float) $lines[0]['price_unit'])->toBe(80.0);
});

it('does not use a supplier price for a customer', function () {
    SaleHelper::actingAsAdmin();

    $customer = Partner::factory()->create(['company_id' => SaleHelper::company()->id]);
    $product = SaleHelper::product(['price' => 100, 'cost' => 40]);

    ProductSupplier::query()->create([
        'product_id'  => $product->id,
        'partner_id'  => $customer->id,
        'currency_id' => SaleHelper::currency()->id,
        'price'       => 12,
        'min_qty'     => 1,
        'company_id'  => SaleHelper::company()->id,
        'delay'       => 1,
    ]);

    $resolved = app(PriceResolver::class)->resolve(
        $product,
        1,
        $product->uom_id,
        SaleHelper::company()->id,
        SaleHelper::currency()->id,
        $customer->id,
    );

    $lines = QuotationResource::applyListPrices(
        [['product_id' => $product->id, 'product_qty' => 1, 'product_uom_id' => $product->uom_id, 'price_unit' => 100]],
        SaleHelper::company()->id,
        SaleHelper::currency()->id,
        $customer->id,
    );

    expect($resolved->price)->toBe(100.0)
        ->and((float) $lines[0]['price_unit'])->toBe(100.0)
        ->and((float) $lines[0]['price_unit'])->not->toBe(12.0);
});

it('keeps the list price on the invoice made from the order', function () {
    SaleHelper::actingAsAdmin();

    $customer = SaleHelper::partner();
    $product = SaleHelper::product(['price' => 100]);
    $list = PriceList::factory()->create([
        'company_id'  => SaleHelper::company()->id,
        'currency_id' => SaleHelper::currency()->id,
        'kind'        => PriceListKind::PER_ITEM,
        'is_active'   => true,
        'name'        => 'Wholesale',
    ]);
    CustomerPriceList::create(['partner_id' => $customer->id, 'price_list_id' => $list->id]);
    PriceListItem::create([
        'price_list_id' => $list->id,
        'product_id'    => $product->id,
        'min_quantity'  => 0,
        'fixed_price'   => 80,
    ]);

    $order = SaleHelper::order(['partner_id' => $customer->id, 'state' => OrderState::SALE]);
    SaleHelper::line($order, $product, qty: 2, priceUnit: 80);
    QuotationResource::stampPriceList($order);

    $invoice = SaleHelper::createInvoice($order);

    expect($order->refresh()->price_list_id)->toBe($list->id)
        ->and($invoice->price_list_id)->toBe($list->id)
        ->and((float) $invoice->invoiceLines()->where('product_id', $product->id)->value('price_unit'))->toBe(80.0);
});

it('never reprices a confirmed sales order from Apply', function () {
    FilamentHelper::actingAs(['view_any_sale_quotation', 'update_sale_quotation', 'view_sale_quotation']);

    $order = SaleHelper::order(['state' => OrderState::SALE, 'user_id' => auth()->id()]);
    SaleHelper::line($order, SaleHelper::product(), qty: 1, priceUnit: 55);

    Livewire::test(EditQuotation::class, ['record' => $order->id])
        ->assertActionHidden('applyPriceList');
});
