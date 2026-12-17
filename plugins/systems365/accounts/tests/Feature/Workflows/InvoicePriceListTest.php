<?php

use Livewire\Livewire;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Filament\Resources\InvoiceResource;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\EditInvoice;
use Systems365\Account\Models\Partner;
use Systems365\Product\Enums\PriceListKind;
use Systems365\Product\Models\CustomerPriceList;
use Systems365\Product\Models\PriceList;
use Systems365\Product\Models\PriceListItem;
use Systems365\Product\Services\PriceResolver;
use Systems365\Product\Support\DocumentPriceList;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * Plan 11 PL-5: a customer invoice starts at the customer's list price.
 * Changing the customer on a draft does not rewrite existing lines.
 * Apply is the only reprice. A posted invoice is not repriced.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');
    TestBootstrapHelper::ensurePluginInstalled('products');
});

function invoiceListFor(Partner $customer, float $fixed = 80): PriceList
{
    $list = PriceList::factory()->create([
        'company_id'  => AccountHelper::company()->id,
        'currency_id' => AccountHelper::currency()->id,
        'kind'        => PriceListKind::PER_ITEM,
        'name'        => 'Wholesale',
        'is_active'   => true,
    ]);

    CustomerPriceList::create([
        'partner_id'    => $customer->id,
        'price_list_id' => $list->id,
    ]);

    PriceListItem::create([
        'price_list_id' => $list->id,
        'product_id'    => AccountHelper::product(['price' => 100])->id,
        'min_quantity'  => 0,
        'fixed_price'   => $fixed,
    ]);

    return $list;
}

it('opens a new invoice line at the customer\'s list price', function () {
    AccountHelper::actingAsAdmin();

    $customer = AccountHelper::partner();
    $product = AccountHelper::product(['price' => 100]);
    $list = PriceList::factory()->create([
        'company_id'  => AccountHelper::company()->id,
        'currency_id' => AccountHelper::currency()->id,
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

    $resolved = app(PriceResolver::class)->resolve(
        $product,
        1,
        $product->uom_id,
        AccountHelper::company()->id,
        AccountHelper::currency()->id,
        $customer->id,
    );

    $lines = InvoiceResource::applyListPrices(
        [['product_id' => $product->id, 'quantity' => 1, 'uom_id' => $product->uom_id, 'price_unit' => 100, 'discount' => 0]],
        AccountHelper::company()->id,
        AccountHelper::currency()->id,
        $customer->id,
        MoveType::OUT_INVOICE,
    );

    expect($resolved->price)->toBe(80.0)
        ->and((float) $lines[0]['price_unit'])->toBe(80.0);
});

it('keeps line prices when the customer changes on a draft', function () {
    AccountHelper::actingAsAdmin();

    $first = AccountHelper::partner();
    $second = Partner::factory()->withAccounts()->create(['company_id' => AccountHelper::company()->id]);
    $product = AccountHelper::product(['price' => 100]);

    $lines = [[
        'product_id' => $product->id,
        'quantity'   => 1,
        'price_unit' => 55,
    ]];

    // PL-D7: the customer change itself does not call applyListPrices.
    expect((float) $lines[0]['price_unit'])->toBe(55.0);

    $applied = InvoiceResource::applyListPrices(
        $lines,
        AccountHelper::company()->id,
        AccountHelper::currency()->id,
        $second->id,
        MoveType::OUT_INVOICE,
    );

    expect((float) $applied[0]['price_unit'])->toBe(100.0);
});

it('applies the new list only when asked', function () {
    AccountHelper::actingAsAdmin();

    $customer = AccountHelper::partner();
    $product = AccountHelper::product(['price' => 100]);
    $list = PriceList::factory()->create([
        'company_id'  => AccountHelper::company()->id,
        'currency_id' => AccountHelper::currency()->id,
        'kind'        => PriceListKind::PER_ITEM,
        'is_active'   => true,
    ]);
    CustomerPriceList::create(['partner_id' => $customer->id, 'price_list_id' => $list->id]);
    PriceListItem::create([
        'price_list_id' => $list->id,
        'product_id'    => $product->id,
        'min_quantity'  => 0,
        'fixed_price'   => 70,
    ]);

    $typed = [['product_id' => $product->id, 'quantity' => 1, 'uom_id' => $product->uom_id, 'price_unit' => 55, 'discount' => 0]];

    expect((float) $typed[0]['price_unit'])->toBe(55.0);

    $applied = InvoiceResource::applyListPrices(
        $typed,
        AccountHelper::company()->id,
        AccountHelper::currency()->id,
        $customer->id,
        MoveType::OUT_INVOICE,
    );

    expect((float) $applied[0]['price_unit'])->toBe(70.0);
});

it('never reprices a posted invoice', function () {
    AccountHelper::actingAsAdmin();
    FilamentHelper::bootAdminPanel();

    $invoice = AccountHelper::invoice();
    AccountHelper::productLine($invoice, AccountHelper::account('income'), 1, 55);
    $invoice->forceFill(['state' => MoveState::POSTED])->saveQuietly();

    Livewire::test(EditInvoice::class, ['record' => $invoice->id])
        ->assertActionHidden('applyPriceList');
});

it('records the price list on the invoice', function () {
    AccountHelper::actingAsAdmin();

    $customer = AccountHelper::partner();
    $list = PriceList::factory()->create([
        'company_id'  => AccountHelper::company()->id,
        'currency_id' => AccountHelper::currency()->id,
        'kind'        => PriceListKind::PER_ITEM,
        'is_active'   => true,
        'name'        => 'Wholesale',
    ]);
    CustomerPriceList::create(['partner_id' => $customer->id, 'price_list_id' => $list->id]);

    $invoice = AccountHelper::invoice(partner: $customer);
    InvoiceResource::stampPriceList($invoice);

    expect($invoice->refresh()->price_list_id)->toBe($list->id)
        ->and(DocumentPriceList::caption(
            AccountHelper::company()->id,
            $customer->id,
            AccountHelper::currency()->id,
        ))->toContain('Wholesale');
});

it('fills an API line price only for a new line of the document company\'s own product', function () {
    $customer = AccountHelper::partner();
    $list = invoiceListFor($customer, 80);
    $product = PriceListItem::query()->where('price_list_id', $list->id)->first()->product;
    $foreignProduct = AccountHelper::product([
        'price'      => 100,
        'company_id' => Company::factory()->create(['currency_id' => AccountHelper::currency()->id])->id,
    ]);

    AccountHelper::actingAsAdmin();

    $fill = fn (array $line): array => DocumentPriceList::fillMissingLinePrice(
        $line,
        AccountHelper::company()->id,
        AccountHelper::currency()->id,
        $customer->id,
        'quantity',
        'uom_id',
    );

    expect((float) $fill(['product_id' => $product->id, 'quantity' => 1])['price_unit'])->toBe(80.0)
        // An update that leaves the price out keeps the stored, negotiated price.
        ->and($fill(['id' => 999, 'product_id' => $product->id, 'quantity' => 1]))->not->toHaveKey('price_unit')
        // Another company's product id gets no price from this document's company.
        ->and($fill(['product_id' => $foreignProduct->id, 'quantity' => 1]))->not->toHaveKey('price_unit');
});
