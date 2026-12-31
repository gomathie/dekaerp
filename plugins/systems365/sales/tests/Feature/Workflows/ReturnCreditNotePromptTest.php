<?php

use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move as AccountMove;
use Systems365\Inventory\Enums\DeliveryStep;
use Systems365\Inventory\Enums\ReceptionStep;
use Systems365\Inventory\Facades\Inventory;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Sale\Models\Order;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/SaleHelper.php';

/**
 * UF-049b (upstream #1926, owner 2026-12-31): validating a customer return of
 * goods already invoiced offers a credit note. A prompt only: nothing is
 * credited until the person uses the invoice's own credit dialog.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('sales');
    TestBootstrapHelper::ensurePluginInstalled('invoices');

    foreach (['inventories', 'sales', 'invoices'] as $plugin) {
        DB::table('plugins')->updateOrInsert(
            ['name' => $plugin],
            ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
        );
    }

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    SaleHelper::actingAsAdmin();

    $this->warehouse = InventoryHelper::warehouse(ReceptionStep::ONE_STEP, DeliveryStep::ONE_STEP);
    $this->product = SaleHelper::product();
});

function returnHalfOfDelivery(Order $order): void
{
    $delivery = SaleHelper::customerDelivery($order);
    $move = $delivery->refresh()->moves->first();

    $return = Inventory::createReturn($delivery, [$move->id => 4]);

    Inventory::completeTransfer($return->refresh());
}

function creditNoteCount(): int
{
    return AccountMove::withoutGlobalScopes()->where('move_type', MoveType::OUT_REFUND)->count();
}

it('offers a credit note when a return of invoiced goods is validated, and credits nothing by itself', function () {
    $order = SaleHelper::confirmedOrder($this->warehouse, $this->product, 10);
    SaleHelper::deliverChain($order);
    SaleHelper::postInvoice(SaleHelper::createInvoice($order));

    $before = creditNoteCount();

    returnHalfOfDelivery($order);

    Notification::assertNotified(__('sales::app.return-credit-note.title'));

    expect(creditNoteCount())->toBe($before);
});

it('does not offer a credit note when the returned goods were never invoiced', function () {
    $order = SaleHelper::confirmedOrder($this->warehouse, $this->product, 10);
    SaleHelper::deliverChain($order);

    returnHalfOfDelivery($order);

    Notification::assertNotNotified(__('sales::app.return-credit-note.title'));
});

it('does not offer a credit note to someone who may not change the invoice', function () {
    $order = SaleHelper::confirmedOrder($this->warehouse, $this->product, 10);
    SaleHelper::deliverChain($order);
    SaleHelper::postInvoice(SaleHelper::createInvoice($order));

    $delivery = SaleHelper::customerDelivery($order);
    $return = Inventory::createReturn($delivery, [$delivery->refresh()->moves->first()->id => 4]);

    CompanyHelper::actingAsCompanyUser($order->company_id, ['view_any_inventory_operation']);

    Inventory::completeTransfer($return->refresh());

    Notification::assertNotNotified(__('sales::app.return-credit-note.title'));
});
