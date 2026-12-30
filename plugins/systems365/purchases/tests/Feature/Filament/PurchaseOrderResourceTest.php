<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Enums\OrderInvoiceStatus;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Actions\ConfirmAction;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Actions\CreateBillAction;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource\Pages\CreatePurchaseOrder;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource\Pages\ListPurchaseOrders;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource\Pages\ViewPurchaseOrder;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource\Pages\EditQuotation;
use Systems365\Purchase\Models\Order;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/PurchaseHelper.php';

beforeEach(function () {
    foreach (['inventories', 'purchases', 'accounts'] as $plugin) {
        TestBootstrapHelper::ensurePluginInstalled($plugin);

        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');
});

function purchaseOrderRecord(?int $userId = null): Order
{
    $order = PurchaseHelper::order([
        'state'          => OrderState::PURCHASE,
        'invoice_status' => OrderInvoiceStatus::TO_INVOICED,
        'user_id'        => $userId,
    ]);

    return $order->refresh();
}

it('forbids listing purchase orders without permission', function () {
    FilamentHelper::actingAs([]);

    Livewire::test(ListPurchaseOrders::class)->assertForbidden();
});

it('lists purchase orders with their key columns for authorized users', function () {
    $user = FilamentHelper::actingAs(['view_any_purchase_purchase::order']);

    $order = purchaseOrderRecord($user->id);

    Livewire::test(ListPurchaseOrders::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$order])
        ->assertCanRenderTableColumn('name')
        ->assertCanRenderTableColumn('partner.name')
        ->assertCanRenderTableColumn('state');
});

/**
 * Plan #9 R-9 (2026-11-25): two-line cells, as on the invoice list. The
 * order date under the reference, and the company a vendor contact works for
 * under their name; the separate date column is hidden by default.
 */
it('shows the order date under the reference and the vendor\'s company under the vendor', function () {
    $user = FilamentHelper::actingAs(['view_any_purchase_purchase::order']);

    $order = purchaseOrderRecord($user->id);
    $order->forceFill(['ordered_at' => '2026-07-14 09:00:00'])->saveQuietly();

    $acme = Partner::factory()->create(['company_id' => current_company_id(), 'name' => 'Acme Supplies Ltd']);
    $order->partner->forceFill(['parent_id' => $acme->getKey()])->save();

    Livewire::test(ListPurchaseOrders::class)
        ->assertCanSeeTableRecords([$order])
        ->assertSee(Carbon::parse('2026-07-14')->translatedFormat('d M Y'))
        ->assertSee('Acme Supplies Ltd')
        ->assertTableColumnExists('ordered_at', fn ($column): bool => $column->isToggledHiddenByDefault());
});

it('finds a purchase order by searching its number', function () {
    $user = FilamentHelper::actingAs(['view_any_purchase_purchase::order']);

    $order = purchaseOrderRecord($user->id);

    Livewire::test(ListPurchaseOrders::class)
        ->searchTable($order->name)
        ->assertCanSeeTableRecords([$order]);
});

it('confirms a draft RFQ into a purchase order through the action', function () {
    $user = FilamentHelper::actingAs(['view_any_purchase_quotation', 'update_purchase_quotation']);

    $warehouse = InventoryHelper::warehouse();
    $product = PurchaseHelper::product();

    $order = PurchaseHelper::order([
        'state'             => OrderState::DRAFT,
        'operation_type_id' => $warehouse->in_type_id,
        'user_id'           => $user->id,
    ]);
    PurchaseHelper::line($order, $product, qty: 2, priceUnit: 100);

    Livewire::test(EditQuotation::class, ['record' => $order->id])
        ->assertOk()
        ->callAction(ConfirmAction::class);

    expect($order->refresh()->state)->toBe(OrderState::PURCHASE);
});

it('renders the purchase order create page', function () {
    FilamentHelper::actingAs(['view_any_purchase_purchase::order', 'create_purchase_purchase::order']);

    Livewire::test(CreatePurchaseOrder::class)->assertOk();
});

it('creates a purchase order through the create form', function () {
    FilamentHelper::actingAs(['view_any_purchase_purchase::order', 'create_purchase_purchase::order']);

    $warehouse = InventoryHelper::warehouse();
    $partner = PurchaseHelper::partner();

    Livewire::test(CreatePurchaseOrder::class)
        ->fillForm([
            'partner_id'        => $partner->id,
            'ordered_at'        => now(),
            'operation_type_id' => $warehouse->in_type_id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Order::query()->where('partner_id', $partner->id)->exists())->toBeTrue();
});

it('exposes the create-bill action on a confirmed purchase order', function () {
    $user = FilamentHelper::actingAs(['view_any_purchase_purchase::order', 'view_purchase_purchase::order']);

    $order = purchaseOrderRecord($user->id);

    Livewire::test(ViewPurchaseOrder::class, ['record' => $order->id])
        ->assertOk()
        ->assertActionExists(CreateBillAction::class);
});

it('hides the create-bill action on a draft rfq', function () {
    $user = FilamentHelper::actingAs(['view_any_purchase_purchase::order', 'view_purchase_purchase::order']);

    $order = PurchaseHelper::order([
        'state'   => OrderState::DRAFT,
        'user_id' => $user->id,
    ]);

    Livewire::test(ViewPurchaseOrder::class, ['record' => $order->id])
        ->assertOk()
        ->assertActionHidden(CreateBillAction::class);
});

/**
 * Inverted 2026-12-29 (UF-046d, upstream #1887): Create bill now also needs
 * the order's update right; a view-only user no longer sees it.
 */
it('shows the create-bill action once the purchase order is done', function () {
    $user = FilamentHelper::actingAs(['view_any_purchase_purchase::order', 'view_purchase_purchase::order', 'update_purchase_purchase::order']);

    $order = PurchaseHelper::order([
        'state'   => OrderState::DONE,
        'user_id' => $user->id,
    ]);

    Livewire::test(ViewPurchaseOrder::class, ['record' => $order->id])
        ->assertOk()
        ->assertActionVisible(CreateBillAction::class);
});

it('requires a vendor to create a purchase order', function () {
    FilamentHelper::actingAs(['view_any_purchase_purchase::order', 'create_purchase_purchase::order']);

    $warehouse = InventoryHelper::warehouse();

    Livewire::test(CreatePurchaseOrder::class)
        ->fillForm([
            'partner_id'        => null,
            'ordered_at'        => now(),
            'operation_type_id' => $warehouse->in_type_id,
        ])
        ->call('create')
        ->assertHasFormErrors(['partner_id']);
});

it('lists the invoice status column of a purchase order', function () {
    $user = FilamentHelper::actingAs(['view_any_purchase_purchase::order']);

    $order = purchaseOrderRecord($user->id);

    Livewire::test(ListPurchaseOrders::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$order])
        ->assertCanRenderTableColumn('total_amount')
        ->assertTableColumnExists('invoice_status');
});

it('lists a purchase order to a user of the owning company', function () {
    FilamentHelper::actingAsCompanyUser(PurchaseHelper::company(), ['view_any_purchase_purchase::order']);

    $order = purchaseOrderRecord();

    Livewire::test(ListPurchaseOrders::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$order]);
});

it('hides a purchase order owned by another company from the list', function () {
    FilamentHelper::actingAsCompanyUser(PurchaseHelper::company(), ['view_any_purchase_purchase::order']);

    $order = purchaseOrderRecord();

    FilamentHelper::actingAsCompanyUser(CompanyHelper::company(), ['view_any_purchase_purchase::order']);

    Livewire::test(ListPurchaseOrders::class)
        ->assertOk()
        ->assertCanNotSeeTableRecords([$order]);
});

it('refuses to open a purchase order owned by another company', function () {
    FilamentHelper::actingAsCompanyUser(PurchaseHelper::company(), [
        'view_any_purchase_purchase::order',
    ]);

    $order = purchaseOrderRecord();

    FilamentHelper::actingAsCompanyUser(CompanyHelper::company(), [
        'view_any_purchase_purchase::order',
        'view_purchase_purchase::order',
    ]);

    // Livewire 4.4 answers a record outside the page's query with a 404
    // response instead of throwing; the refusal is the same.
    Livewire::test(ViewPurchaseOrder::class, ['record' => $order->id])
        ->assertNotFound();
});

it('lists a new draft beside confirmed orders in one purchase order list', function () {
    // TRACE365 (user 2026-11-30): drafts sat under Request for Quotation and
    // confirmed orders under Purchase Orders, so a new order and the old
    // ones were never on the same screen.
    $user = FilamentHelper::actingAs(['view_any_purchase_purchase::order']);

    $confirmed = purchaseOrderRecord($user->id);
    $draft = PurchaseHelper::order(['state' => OrderState::DRAFT, 'user_id' => $user->id])->refresh();

    Livewire::test(ListPurchaseOrders::class)
        ->assertCanSeeTableRecords([$confirmed, $draft]);

    expect(QuotationResource::shouldRegisterNavigation())->toBeFalse()
        ->and(PurchaseOrderResource::shouldRegisterNavigation())->toBeTrue();
});
