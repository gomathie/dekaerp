<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\InvoicePolicy;
use Systems365\Account\Enums\MoveState;
use Systems365\Inventory\Enums\DeliveryStep;
use Systems365\Inventory\Enums\ReceptionStep;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Services\OrderWorkflow;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/SaleHelper.php';

/**
 * UF-050a (upstream #1913): cancelling a sales order left its draft invoice
 * open, so it could still be confirmed and bill the customer for a cancelled
 * order. Drafts are cancelled with the order; a posted invoice is left alone.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    TestBootstrapHelper::ensurePluginInstalled('sales');

    foreach (['inventories', 'sales', 'accounts', 'invoices'] as $plugin) {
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
    $this->product = SaleHelper::product(['invoice_policy' => InvoicePolicy::ORDER->value]);
});

it('cancels the draft invoice of a cancelled sales order', function () {
    $order = SaleHelper::confirmedOrder($this->warehouse, $this->product, 2, 50);
    $invoice = SaleHelper::createInvoice($order);

    app(OrderWorkflow::class)->cancel($order->refresh());

    expect($order->refresh()->state)->toBe(OrderState::CANCEL)
        ->and($invoice->refresh()->state)->toBe(MoveState::CANCEL);
});

it('leaves a posted invoice posted when its sales order is cancelled', function () {
    $order = SaleHelper::confirmedOrder($this->warehouse, $this->product, 2, 50);
    $invoice = SaleHelper::postInvoice(SaleHelper::createInvoice($order));

    app(OrderWorkflow::class)->cancel($order->refresh());

    expect($order->refresh()->state)->toBe(OrderState::CANCEL)
        ->and($invoice->refresh()->state)->toBe(MoveState::POSTED);
});
