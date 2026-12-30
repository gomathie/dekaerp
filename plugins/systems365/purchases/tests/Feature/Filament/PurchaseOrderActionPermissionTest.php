<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Actions\CancelAction;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Actions\ConfirmAction;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource\Pages\ViewQuotation;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/PurchaseHelper.php';

/**
 * UF-046d (upstream #1887): the purchase order buttons checked only the
 * order's state, so a user who may only view RFQs could confirm or cancel one.
 * Each now asks `OrderEditAccess::mayChange()` when shown and when it runs.
 */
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

function permissionDraftOrder(int $userId)
{
    $warehouse = InventoryHelper::warehouse();

    $order = PurchaseHelper::order([
        'state'             => OrderState::DRAFT,
        'operation_type_id' => $warehouse->in_type_id,
        'user_id'           => $userId,
    ]);
    PurchaseHelper::line($order, PurchaseHelper::product(), qty: 2, priceUnit: 100);

    return $order->refresh();
}

it('hides and refuses confirm and cancel for a view-only user', function () {
    $user = FilamentHelper::actingAs(['view_any_purchase_quotation', 'view_purchase_quotation']);

    $order = permissionDraftOrder($user->id);

    Livewire::test(ViewQuotation::class, ['record' => $order->id])
        ->assertOk()
        ->assertActionHidden(ConfirmAction::class)
        ->assertActionHidden(CancelAction::class)
        // What a crafted request sends; callAction() would stop at "hidden".
        ->call('mountAction', ConfirmAction::getDefaultName())
        ->call('mountAction', CancelAction::getDefaultName());

    expect($order->refresh()->state)->toBe(OrderState::DRAFT);
});

it('still shows confirm and cancel to a user who may edit the order', function () {
    $user = FilamentHelper::actingAs(['view_any_purchase_quotation', 'view_purchase_quotation', 'update_purchase_quotation']);

    $order = permissionDraftOrder($user->id);

    Livewire::test(ViewQuotation::class, ['record' => $order->id])
        ->assertOk()
        ->assertActionVisible(ConfirmAction::class)
        ->assertActionVisible(CancelAction::class);
});
