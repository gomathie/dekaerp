<?php

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Services\OrderWorkflow;
use Systems365\Purchase\Settings\OrderSettings;
use Systems365\Purchase\Support\OrderApprovalAccess;
use Systems365\Security\Enums\PermissionType;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../Helpers/PurchaseHelper.php';

/**
 * UF-047 (upstream #1909; owner 2026-12-29): approval over the limit followed
 * the user's record visibility, which is Global by default, so every buyer
 * approved their own orders. It is now its own permission in the order's
 * company.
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

    $settings = app(OrderSettings::class);
    $settings->enable_order_approval = true;
    $settings->order_validation_amount = 100;
    $settings->save();

    $this->company = PurchaseHelper::company();
});

function orderOverTheLimit()
{
    $warehouse = CompanyHelper::asNobody(fn () => InventoryHelper::warehouse());

    $order = CompanyHelper::asNobody(function () use ($warehouse) {
        $order = PurchaseHelper::order(['state' => OrderState::DRAFT, 'company_id' => test()->company->id, 'operation_type_id' => $warehouse->in_type_id]);
        PurchaseHelper::line($order, PurchaseHelper::product(), qty: 10, priceUnit: 21);

        return PurchaseHelper::compute($order);
    });

    return $order->refresh();
}

it('generates the approve purchase orders permission', function () {
    FilamentHelper::bootAdminPanel();

    $generated = collect(FilamentShield::getResources())
        ->flatMap(fn (array $resource): array => array_column($resource['permissions'] ?? [], 'key'))
        ->all();

    expect($generated)->toContain(OrderApprovalAccess::PERMISSION);
});

it('parks an order over the limit for a buyer with Global visibility but no approve permission', function () {
    $buyer = CompanyHelper::actingAsCompanyUser($this->company, ['update_purchase_purchase::order']);
    $buyer->forceFill(['resource_permission' => PermissionType::GLOBAL])->saveQuietly();

    $order = app(OrderWorkflow::class)->confirm(orderOverTheLimit());

    expect($order->refresh()->state)->toBe(OrderState::TO_APPROVE);
});

it('confirms an order over the limit for someone holding approve in the order\'s company', function () {
    $approver = CompanyHelper::actingAsCompanyUser($this->company, ['update_purchase_purchase::order', OrderApprovalAccess::PERMISSION]);
    $approver->forceFill(['resource_permission' => PermissionType::GLOBAL])->saveQuietly();

    $order = app(OrderWorkflow::class)->confirm(orderOverTheLimit());

    expect($order->refresh()->state)->toBe(OrderState::PURCHASE);
});

it('does not let the approve permission count in a company the person is not a member of', function () {
    $other = CompanyHelper::asNobody(fn () => CompanyHelper::company());

    $user = CompanyHelper::actingAsCompanyUser($this->company, [OrderApprovalAccess::PERMISSION]);

    expect(app(OrderApprovalAccess::class)->allows($user, (int) $this->company->id))->toBeTrue()
        ->and(app(OrderApprovalAccess::class)->allows($user, (int) $other->id))->toBeFalse()
        ->and(app(OrderApprovalAccess::class)->allows($user, null))->toBeFalse();
});
