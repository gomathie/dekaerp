<?php

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Systems365\Partner\Models\Partner;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Models\Requisition;
use Systems365\Purchase\Services\DocumentGenerator;
use Systems365\Purchase\Support\PurchaseDocument;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/PurchaseHelper.php';

/**
 * Purchase documents print on the shared layout, with the company logo
 * (user, 2026-12-03: "company logos on documents, like Zoho"). Tax per
 * document is kept (TRACE365, user 2026-11-30): the Taxes column and the tax
 * rows only when a line carries a tax.
 */
beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('purchases');

    PurchaseHelper::actingAsAdmin();
});

/**
 * A confirmed order needs a receipt type: with Inventory installed, adding a
 * line to it plans the receipt, which reads the order's operation type.
 */
function purchaseDocumentConfirmedOrder(): Order
{
    return PurchaseHelper::order([
        'state'             => OrderState::PURCHASE,
        'operation_type_id' => InventoryHelper::warehouse()->in_type_id,
    ]);
}

/** A 1×1 PNG, so the logo check reads a real image type from the bytes. */
function purchaseDocumentLogo(Company $company): void
{
    Storage::fake('public');
    Storage::disk('public')->put('company-logos/logo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));

    Partner::withoutGlobalScopes()->whereKey($company->partner_id)->update(['avatar' => 'company-logos/logo.png']);
}

it('prints a purchase order with a Taxes column and the tax rows when a line carries a tax', function (): void {
    $tax = PurchaseHelper::tax(15);
    $order = purchaseDocumentConfirmedOrder();
    PurchaseHelper::line($order, PurchaseHelper::product(), qty: 2, priceUnit: 100, taxes: [$tax]);
    $order = PurchaseHelper::compute($order)->refresh();

    $document = PurchaseDocument::order($order);
    $labels = collect($document['totals'])->pluck('label')->all();

    expect($document['title'])->toBe(__('support::documents.titles.purchase-order'))
        ->and($document['party_label'])->toBe(__('support::documents.vendor'))
        ->and($document['show_taxes'])->toBeTrue()
        ->and($document['lines'][0]['taxes'])->toBe($tax->refresh()->name)
        ->and($labels)->toBe([__('support::documents.subtotal'), __('support::documents.tax'), __('support::documents.total')]);

    $html = view('purchases::filament.admin.clusters.orders.orders.actions.print-purchase-order', ['records' => [$order]])->render();

    expect($html)->toContain($order->name)
        ->and($html)->toContain(__('support::documents.columns.taxes'))
        ->and(Pdf::loadHTML($html)->output())->toStartWith('%PDF');
});

it('prints a purchase order without tax as the total alone and no Taxes column', function (): void {
    $order = purchaseDocumentConfirmedOrder();
    PurchaseHelper::line($order, PurchaseHelper::product(), qty: 1, priceUnit: 500);
    $order = PurchaseHelper::compute($order)->refresh();

    $document = PurchaseDocument::order($order);
    $html = view('purchases::filament.admin.clusters.orders.orders.actions.print-purchase-order', ['records' => [$order]])->render();

    expect($document['show_taxes'])->toBeFalse()
        ->and(collect($document['totals'])->pluck('label')->all())->toBe([__('support::documents.total')])
        ->and($html)->not->toContain(__('support::documents.columns.taxes'));
});

it('titles the request for quotation print as a request for quotation', function (): void {
    $order = PurchaseHelper::order();
    PurchaseHelper::line($order, PurchaseHelper::product(), qty: 1, priceUnit: 50);

    $html = view('purchases::filament.admin.clusters.orders.orders.actions.print-quotation', ['records' => [$order->refresh()]])->render();

    expect($html)->toContain(__('support::documents.titles.request-for-quotation'))
        ->and($html)->toContain($order->name);
});

it('prints the company logo of the order\'s own company', function (): void {
    $order = purchaseDocumentConfirmedOrder();
    PurchaseHelper::line($order, PurchaseHelper::product(), qty: 1, priceUnit: 50);

    $html = view('purchases::filament.admin.clusters.orders.orders.actions.print-purchase-order', ['records' => [$order->refresh()]])->render();
    expect($html)->not->toContain('src="data:image/');

    purchaseDocumentLogo(Company::query()->findOrFail($order->company_id));

    $html = view('purchases::filament.admin.clusters.orders.orders.actions.print-purchase-order', ['records' => [$order->refresh()->unsetRelation('company')]])->render();
    expect($html)->toContain('src="data:image/png;base64,');
});

it('renders the order PDF again when sending, never reusing an older file', function (): void {
    Storage::fake('public');
    Storage::fake(config('filesystems.default'));

    $order = purchaseDocumentConfirmedOrder();
    PurchaseHelper::line($order, PurchaseHelper::product(), qty: 1, priceUnit: 50);

    $path = app(DocumentGenerator::class)->purchaseOrderPdf($order->refresh());

    Storage::disk('public')->put($path, 'stale');
    Storage::disk(config('filesystems.default'))->put($path, 'stale');

    expect(app(DocumentGenerator::class)->purchaseOrderPdf($order))->toBe($path)
        ->and(Storage::disk('public')->get($path))->toStartWith('%PDF');
});

it('prints a purchase agreement with its agreed prices', function (): void {
    $company = PurchaseHelper::company();
    $product = PurchaseHelper::product();

    $agreement = Requisition::factory()->create([
        'partner_id'  => PurchaseHelper::partner()->id,
        'currency_id' => PurchaseHelper::currency()->id,
        'company_id'  => $company->id,
        'starts_at'   => '2026-01-01',
        'ends_at'     => '2026-12-31',
    ]);
    $agreement->lines()->create(['product_id' => $product->id, 'uom_id' => $product->uom_id, 'qty' => 3, 'price_unit' => 20, 'company_id' => $company->id]);

    $document = PurchaseDocument::agreement($agreement->refresh());
    $html = view('purchases::filament.admin.clusters.orders.purchase-agreements.print', ['records' => collect([$agreement])])->render();

    expect($document['title'])->toBe(__('support::documents.titles.purchase-agreement'))
        ->and($document['lines'][0]['amount'])->toBe(money(60, $agreement->currency->name))
        ->and($document['totals'])->toBe([])
        ->and($html)->toContain($agreement->name)
        ->and(Pdf::loadHTML($html)->output())->toStartWith('%PDF');
});
