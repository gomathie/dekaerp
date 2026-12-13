<?php

use Livewire\Livewire;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Filament\OverviewCard;
use Systems365\Inventory\Filament\Widgets\InventoryHeadlineWidget;
use Systems365\Inventory\Filament\Widgets\OperationTypeOverviewWidget;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\OrderPoint;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Product\Models\Product;
use Systems365\Security\Enums\PermissionType;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensurePluginInstalled('inventories');
    // Shield names a page permission only once the panel is booted; without it
    // hasPagePermission() has nothing to check and allows every user.
    FilamentHelper::bootAdminPanel();
    PluginAccess::flush();
});

/**
 * Inventory on the combined Overview (user, 2026-11-11). The section follows
 * the Inventory overview page's own access (module switch plus its Shield page
 * permission), so a user who cannot open Inventory sees no inventory cards.
 */
it('shows the inventory section only to users who may open the inventory overview', function (): void {
    $company = Company::factory()->create();

    CompanyHelper::actingAsCompanyUser($company, []);
    expect(array_key_exists('inventory', OverviewRegistry::visible()))->toBeFalse();

    CompanyHelper::actingAsCompanyUser($company, ['page_inventory_overview']);
    expect(array_key_exists('inventory', OverviewRegistry::visible()))->toBeTrue()
        ->and(OverviewRegistry::visible()['inventory']['headline'])->toBe(InventoryHeadlineWidget::class);
});

/**
 * Plan 10, item 2 (2026-11-25): TRACE365 had 4 deliveries ready but never
 * validated while Needs attention said "All clear". Ready deliveries of this
 * company count, with a link to the deliveries list's Ready view; waiting
 * deliveries, ready receipts and another company's deliveries do not.
 */
it('lists the company\'s deliveries ready to validate in needs attention', function (): void {
    $warehouse = InventoryHelper::warehouse();
    $product = InventoryHelper::product();
    $other = Company::factory()->create();

    $ready = [InventoryHelper::delivery($warehouse, [[$product, 1]]), InventoryHelper::delivery($warehouse, [[$product, 2]])];
    $waiting = InventoryHelper::delivery($warehouse, [[$product, 3]]);
    $receipt = InventoryHelper::receipt($warehouse, [[$product, 4]]);
    $elsewhere = InventoryHelper::delivery($warehouse, [[$product, 5]]);

    Operation::withoutGlobalScopes()->whereKey([...array_map(fn ($op) => $op->id, $ready), $receipt->id, $elsewhere->id])
        ->update(['state' => OperationState::ASSIGNED]);
    Operation::withoutGlobalScopes()->whereKey($waiting->id)->update(['state' => OperationState::CONFIRMED]);
    Operation::withoutGlobalScopes()->whereKey($elsewhere->id)->update(['company_id' => $other->id]);

    $user = CompanyHelper::actingAsCompanyUser(InventoryHelper::company(), ['page_inventory_overview', 'view_any_inventory_delivery']);
    // The production default: everyone sees their company's records.
    $user->forceFill(['resource_permission' => PermissionType::GLOBAL])->saveQuietly();

    $items = InventoryHeadlineWidget::attention();

    // Late lines follow the ready line (I3); with nothing late they count 0
    // and Needs attention leaves them out.
    expect(collect($items)->where('count', '>', 0))->toHaveCount(1)
        ->and($items[0]['count'])->toBe(2)
        ->and((string) $items[0]['url'])->toContain('activeTableView=ready')
        ->and($items[0]['label'])->toBe(trans_choice('inventories::filament/widgets/inventory-headline.ready-deliveries', 2, ['count' => 2]))
        ->and(collect(OverviewRegistry::attentionItems())->pluck('label'))->toContain($items[0]['label']);
});

it('leaves ready deliveries out of needs attention for someone who cannot open the deliveries list', function (): void {
    CompanyHelper::actingAsCompanyUser(InventoryHelper::company(), ['page_inventory_overview']);

    expect(InventoryHeadlineWidget::attention())->toBe([]);
});

it('gives four cards with icons: receipts, deliveries, low stock and stock value', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_inventory_overview']);

    $stats = (new InventoryHeadlineWidget)->headlineStats([]);

    expect($stats)->toHaveCount(4)
        ->and((string) $stats[0]->getDescription())->toBe('None late')
        ->and((string) $stats[1]->getDescription())->toBe('None late')
        ->and((string) $stats[2]->getValue())->toBe('0');

    foreach ($stats as $stat) {
        expect($stat->getIcon())->not->toBeNull();
    }
});

/**
 * Low stock and stock value (user, 2026-11-11, recommendations accepted):
 * low stock counts products at or below their reorder minimum across internal
 * locations; stock value is on-hand quantity in internal locations times cost.
 * Stock outside internal locations, and another company's stock, count for
 * neither.
 */
it('counts low stock against the reorder minimum and values internal stock at cost', function (): void {
    $company = Company::factory()->create();
    $other = Company::factory()->create();
    // Built before signing in: since UF-025 a member of $company may not write into $other.
    $otherProduct = Product::factory()->create(['company_id' => $other->id]);
    CompanyHelper::actingAsCompanyUser($company, ['page_inventory_overview']);

    $internal = Location::factory()->internal()->create(['company_id' => $company->id]);
    // The warehouse factory cannot build one on its own here; the install seeds one, and neither card reads it.
    $warehouseId = Warehouse::withoutGlobalScopes()->value('id');
    $customer = Location::factory()->customer()->create(['company_id' => $company->id]);

    $low = Product::factory()->create(['company_id' => $company->id, 'cost' => 10]);
    $fine = Product::factory()->create(['company_id' => $company->id, 'cost' => 2]);

    ProductQuantity::factory()->create(['company_id' => $company->id, 'product_id' => $low->id, 'location_id' => $internal->id, 'quantity' => 3]);
    ProductQuantity::factory()->create(['company_id' => $company->id, 'product_id' => $fine->id, 'location_id' => $internal->id, 'quantity' => 50]);
    // Already delivered to a customer: not on hand.
    ProductQuantity::factory()->create(['company_id' => $company->id, 'product_id' => $fine->id, 'location_id' => $customer->id, 'quantity' => 999]);

    OrderPoint::factory()->create(['company_id' => $company->id, 'product_id' => $low->id, 'product_min_qty' => 5, 'warehouse_id' => $warehouseId, 'location_id' => $internal->id]);
    OrderPoint::factory()->create(['company_id' => $company->id, 'product_id' => $fine->id, 'product_min_qty' => 5, 'warehouse_id' => $warehouseId, 'location_id' => $internal->id]);

    // Another company's low rule must not count here.
    OrderPoint::withoutEvents(fn () => OrderPoint::factory()->create(['company_id' => $other->id, 'product_id' => $otherProduct->id, 'product_min_qty' => 5, 'warehouse_id' => $warehouseId, 'location_id' => $internal->id]));

    $widget = new InventoryHeadlineWidget;

    expect((fn () => $this->lowStockCount())->call($widget))->toBe(1)
        // 3 x 10 + 50 x 2; the customer location is excluded.
        ->and((fn () => $this->stockValue())->call($widget))->toBe(130.0);
});

/**
 * I3 (2026-12-01): late and backorder figures. One rule with the inventory
 * cards and the "late" list (Operation::late(), ::openBackorders()), so the
 * Overview agrees with them. Done work and another company's work count for
 * neither.
 */
it('shows late and backorder deliveries on the overview and in needs attention', function (): void {
    $warehouse = InventoryHelper::warehouse();
    $product = InventoryHelper::product();
    $other = Company::factory()->create();

    $late = InventoryHelper::delivery($warehouse, [[$product, 1]]);
    $backorder = InventoryHelper::delivery($warehouse, [[$product, 2]]);
    $doneLate = InventoryHelper::delivery($warehouse, [[$product, 3]]);
    $elsewhere = InventoryHelper::delivery($warehouse, [[$product, 4]]);

    $yesterday = now()->subDay();
    $tomorrow = now()->addDay();

    Operation::withoutGlobalScopes()->whereKey([$late->id, $backorder->id, $doneLate->id, $elsewhere->id])
        ->update(['state' => OperationState::CONFIRMED, 'scheduled_at' => $tomorrow, 'deadline' => null, 'has_deadline_issue' => false]);
    Operation::withoutGlobalScopes()->whereKey([$late->id, $doneLate->id, $elsewhere->id])->update(['scheduled_at' => $yesterday]);
    Operation::withoutGlobalScopes()->whereKey($backorder->id)->update(['back_order_id' => $doneLate->id]);
    Operation::withoutGlobalScopes()->whereKey($doneLate->id)->update(['state' => OperationState::DONE]);
    Operation::withoutGlobalScopes()->whereKey($elsewhere->id)->update(['company_id' => $other->id]);

    $user = CompanyHelper::actingAsCompanyUser(InventoryHelper::company(), ['page_inventory_overview', 'view_any_inventory_delivery']);
    $user->forceFill(['resource_permission' => PermissionType::GLOBAL])->saveQuietly();

    $stats = (new InventoryHeadlineWidget)->headlineStats([]);

    expect((string) $stats[1]->getDescription())->toBe('1 late · 1 backorder');

    $lateLine = collect(InventoryHeadlineWidget::attention())
        ->firstWhere('label', trans_choice('inventories::filament/widgets/inventory-headline.late-deliveries', 1, ['count' => 1]));

    expect($lateLine)->not->toBeNull()
        ->and($lateLine['count'])->toBe(1)
        ->and((string) $lateLine['url'])->toContain('activeTableView=late');
});

/**
 * U57 (TRACE365, 2026-11-22): a company with Inventory on but no warehouse
 * cannot record stock, and nothing said so. Needs attention says it, with a
 * link to the warehouse form, only to someone who may create a warehouse, and
 * the line goes once the company has one.
 */
it('says in needs attention that the company has no warehouse yet, with a link to create one', function (): void {
    // Built before signing in: since UF-025 a member of $company may not write into another company.
    InventoryHelper::warehouse();
    $company = Company::factory()->create();
    CompanyHelper::actingAsCompanyUser($company, ['page_inventory_overview', 'view_any_inventory_warehouse', 'create_inventory_warehouse']);

    $line = collect(InventoryHeadlineWidget::attention())
        ->firstWhere('label', __('inventories::filament/widgets/inventory-headline.no-warehouse'));

    expect(Warehouse::countForCompany($company->id))->toBe(0)
        ->and($line)->not->toBeNull()
        ->and($line['count'])->toBe(1)
        ->and((string) $line['url'])->toContain('/warehouses/create');
});

it('drops the no-warehouse line once the company has a warehouse', function (): void {
    InventoryHelper::warehouse();
    CompanyHelper::actingAsCompanyUser(InventoryHelper::company(), ['page_inventory_overview', 'view_any_inventory_warehouse', 'create_inventory_warehouse']);

    $line = collect(InventoryHeadlineWidget::attention())
        ->firstWhere('label', __('inventories::filament/widgets/inventory-headline.no-warehouse'));

    expect(Warehouse::countForCompany(InventoryHelper::company()->id))->toBeGreaterThan(0)
        ->and($line)->not->toBeNull()
        ->and($line['count'])->toBe(0);
});

it('leaves the no-warehouse line out for someone who may not create a warehouse', function (): void {
    CompanyHelper::actingAsCompanyUser(Company::factory()->create(), ['page_inventory_overview']);

    expect(collect(InventoryHeadlineWidget::attention())->pluck('label'))
        ->not->toContain(__('inventories::filament/widgets/inventory-headline.no-warehouse'));
});

it('shows only the late receipts line to someone who may open receipts but not deliveries', function (): void {
    $warehouse = InventoryHelper::warehouse();
    $product = InventoryHelper::product();

    $receipt = InventoryHelper::receipt($warehouse, [[$product, 1]]);
    Operation::withoutGlobalScopes()->whereKey($receipt->id)
        ->update(['state' => OperationState::ASSIGNED, 'scheduled_at' => now()->subDays(2)]);

    $user = CompanyHelper::actingAsCompanyUser(InventoryHelper::company(), ['page_inventory_overview', 'view_any_inventory_receipt']);
    $user->forceFill(['resource_permission' => PermissionType::GLOBAL])->saveQuietly();

    $items = InventoryHeadlineWidget::attention();

    expect($items)->toHaveCount(1)
        ->and($items[0]['label'])->toBe(trans_choice('inventories::filament/widgets/inventory-headline.late-receipts', 1, ['count' => 1]))
        ->and((string) $items[0]['url'])->toContain('activeTableView=late');
});

/**
 * CR-6 check (2026-12-04): a company with no warehouse has no receipt or
 * delivery types, so the Inventory dashboard was blank with no reason given.
 * It now says why, with a Create warehouse button for someone who may create
 * one. A company with a warehouse keeps its cards.
 */
it('explains an empty inventory dashboard when the company has no warehouse', function (): void {
    $company = Company::factory()->create();

    CompanyHelper::actingAsCompanyUser($company, ['page_inventory_overview', 'create_inventory_warehouse']);

    expect(Warehouse::countForCompany($company->id))->toBe(0);

    Livewire::test(OperationTypeOverviewWidget::class)
        ->assertSee(__('inventories::filament/widgets/operation-type-overview-widget.empty.no-warehouse.heading'))
        ->assertSee(__('inventories::filament/widgets/operation-type-overview-widget.empty.no-warehouse.action'));

    CompanyHelper::actingAsCompanyUser($company, ['page_inventory_overview']);

    Livewire::test(OperationTypeOverviewWidget::class)
        ->assertSee(__('inventories::filament/widgets/operation-type-overview-widget.empty.no-warehouse.heading'))
        ->assertDontSee(__('inventories::filament/widgets/operation-type-overview-widget.empty.no-warehouse.action'));
});

it('keeps the operation cards for a company with a warehouse', function (): void {
    InventoryHelper::warehouse();

    CompanyHelper::actingAsCompanyUser(InventoryHelper::company(), ['page_inventory_overview']);

    Livewire::test(OperationTypeOverviewWidget::class)
        ->assertDontSee(__('inventories::filament/widgets/operation-type-overview-widget.empty.no-warehouse.heading'));
});

/**
 * The Operations tab's six-month area chart for Inventory (DB-10 charts row,
 * user 2026-12-13): transfers finished each month, by the date they were
 * done. An open transfer and another company's transfer do not count.
 */
it('charts the company\'s finished transfers per month over six months', function (): void {
    $warehouse = InventoryHelper::warehouse();
    $product = InventoryHelper::product();
    $other = Company::factory()->create();

    $thisMonth = [InventoryHelper::delivery($warehouse, [[$product, 1]]), InventoryHelper::receipt($warehouse, [[$product, 2]])];
    $lastMonth = InventoryHelper::delivery($warehouse, [[$product, 3]]);
    $open = InventoryHelper::delivery($warehouse, [[$product, 4]]);
    $elsewhere = InventoryHelper::delivery($warehouse, [[$product, 5]]);

    Operation::withoutGlobalScopes()->whereKey([...array_map(fn ($op) => $op->id, $thisMonth), $elsewhere->id])
        ->update(['state' => OperationState::DONE, 'closed_at' => now()]);
    Operation::withoutGlobalScopes()->whereKey($lastMonth->id)
        ->update(['state' => OperationState::DONE, 'closed_at' => now()->startOfMonth()->subMonthsNoOverflow(1)->addDays(2)]);
    Operation::withoutGlobalScopes()->whereKey($open->id)->update(['state' => OperationState::ASSIGNED, 'closed_at' => null]);
    Operation::withoutGlobalScopes()->whereKey($elsewhere->id)->update(['company_id' => $other->id]);

    $user = CompanyHelper::actingAsCompanyUser(InventoryHelper::company(), ['page_inventory_overview']);
    $user->forceFill(['resource_permission' => PermissionType::GLOBAL])->saveQuietly();

    $chart = (OverviewCard::data()['chart'])();

    expect(array_slice($chart['values'], -2))->toBe([1.0, 2.0])
        ->and($chart['title'])->toBe(__('inventories::filament/overview-card.chart-title'));
});
