<?php

namespace Systems365\Inventory\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\OperationType as OperationTypeEnum;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\WarehouseResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\DeliveryResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource;
use Systems365\Inventory\Filament\Clusters\Products\Resources\LotResource;
use Systems365\Inventory\Filament\Pages\Overview;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\OrderPoint;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\Warehouse;

/**
 * The Inventory figures on the combined Overview's "At a glance" row (user,
 * 2026-11-11: key inventory information belongs on the overview too).
 *
 * Receipts and deliveries still to be done, each with how many are late. These
 * are today's open work, not a period's totals, so the Overview's date and
 * product filters do not apply. "Open" and "late" use the same states and
 * deadline rule as the Inventory overview cards (OperationTypeCardWidget), so
 * the numbers agree with that page.
 *
 * Visible exactly when the Inventory overview page is (module switch plus its
 * Shield page permission). Not discovered on its own.
 */
class InventoryHeadlineWidget extends StatsOverviewWidget
{
    // No 5-second refresh (Filament default): every open dashboard re-ran all
    // its queries 12 times a minute (Sentry DEKAERP-11). Filters reload it.
    protected ?string $pollingInterval = null;

    protected static bool $isLazy = false;

    protected static bool $isDiscovered = false;

    public static function canView(): bool
    {
        return Overview::canAccess();
    }

    /**
     * Inventory's line in Needs attention (plan 10, item 2, 2026-11-25):
     * TRACE365 had 4 deliveries ready but never validated while the panel
     * said "All clear", and dashboards counted those sales as undelivered.
     * Ready means reserved and waiting only for Validate (the deliveries
     * list's "Ready" view). Company-scoped through Operation. Only for someone
     * who may open the deliveries list, since the line leads there.
     *
     * @return list<array{key: string, label: string, count: int, url: ?string, tone: string}>
     */
    public static function attention(): array
    {
        if (! DeliveryResource::canViewAny()) {
            return [...static::warehouseAttention(), ...static::lateAttention(), ...static::expiryAttention()];
        }

        $ready = Operation::query()
            ->where('state', OperationState::ASSIGNED)
            ->whereHas('operationType', fn (Builder $query) => $query->where('type', OperationTypeEnum::OUTGOING))
            ->count();

        $items = [[
            'key'   => 'transfers_ready',
            'label' => trans_choice('inventories::filament/widgets/inventory-headline.ready-deliveries', $ready, ['count' => $ready]),
            'count' => $ready,
            'url'   => DeliveryResource::getUrl('index', ['activeTableView' => 'ready']),
            'tone'  => 'warning',
        ]];

        return [...static::warehouseAttention(), ...$items, ...static::lateAttention(), ...static::expiryAttention()];
    }

    /**
     * Lots nearing or past expiry in Needs attention (I7, user 2026-12-02),
     * counted only where stock is still on hand, linking to the Lots list's
     * Expiring soon and Expired views. One rule each (Lot scopes). Only for
     * someone who may open the Lots list.
     *
     * @return list<array{key: string, label: string, count: int, url: ?string, tone: string}>
     */
    protected static function expiryAttention(): array
    {
        // Why: LotResource registers its routes only while lots are switched
        // on (isDiscovered()), and the route cache keeps whatever was true when
        // it was built. canViewAny() does not know that, so getUrl() threw and
        // every dashboard answered 500 (v1.18.32, Sentry DEKAERP-2J/2K). No
        // route means no Lots list to send anyone to.
        if (! Route::has(LotResource::getRouteBaseName().'.index') || ! LotResource::canViewAny()) {
            return [];
        }

        $onHand = fn (Builder $query): Builder => $query->whereHas('quantities', fn (Builder $quantities) => $quantities
            ->where('quantity', '>', 0)
            ->whereHas('location', fn (Builder $location) => $location->where('type', LocationType::INTERNAL)));

        $items = [];

        foreach ([['expiring', 'expiringSoon', 'lots-expiring', 'warning'], ['expired', 'expired', 'lots-expired', 'danger']] as [$view, $scope, $key, $tone]) {
            $count = Lot::query()->{$scope}()->where($onHand)->count();

            $items[] = [
                'key'   => str_replace('-', '_', $key),
                'label' => trans_choice("inventories::filament/widgets/inventory-headline.{$key}", $count, ['count' => $count]),
                'count' => $count,
                'url'   => LotResource::getUrl('index', ['activeTableView' => $view]),
                'tone'  => $tone,
            ];
        }

        return $items;
    }

    /**
     * "No warehouse yet" in Needs attention (U57, TRACE365, 2026-11-22): a
     * company with Inventory on but no warehouse cannot record stock, and its
     * deliveries have nowhere to come from, while nothing said so. Counted for
     * the current company only (read past CompanyScope by its id), because in
     * "All companies" mode the scope would find another company's warehouse.
     * Only for someone who may create one, since the line opens that form.
     *
     * @return list<array{key: string, label: string, count: int, url: ?string, tone: string}>
     */
    protected static function warehouseAttention(): array
    {
        $companyId = current_company_id();

        if (! $companyId || ! WarehouseResource::canCreate()) {
            return [];
        }

        return [[
            'key'   => 'no_warehouse',
            'label' => __('inventories::filament/widgets/inventory-headline.no-warehouse'),
            'count' => Warehouse::countForCompany($companyId) === 0 ? 1 : 0,
            'url'   => WarehouseResource::getUrl('create'),
            'tone'  => 'danger',
        ]];
    }

    /**
     * Late deliveries and receipts in Needs attention (I3, 2026-12-01): a
     * customer waiting past the promised date is the first thing to chase.
     * Each line only for someone who may open that list, since it leads
     * there; the receipts line needs only the receipts list.
     *
     * @return list<array{key: string, label: string, count: int, url: ?string, tone: string}>
     */
    protected static function lateAttention(): array
    {
        $items = [];

        foreach ([
            [OperationTypeEnum::OUTGOING, DeliveryResource::class, 'late-deliveries', 'danger'],
            [OperationTypeEnum::INCOMING, ReceiptResource::class, 'late-receipts', 'warning'],
        ] as [$type, $resource, $key, $tone]) {
            if (! $resource::canViewAny()) {
                continue;
            }

            $late = Operation::query()
                ->whereHas('operationType', fn (Builder $query) => $query->where('type', $type))
                ->late()
                ->count();

            $items[] = [
                'key'   => str_replace('-', '_', $key),
                'label' => trans_choice("inventories::filament/widgets/inventory-headline.{$key}", $late, ['count' => $late]),
                'count' => $late,
                'url'   => $resource::getUrl('index', ['activeTableView' => 'late']),
                'tone'  => $tone,
            ];
        }

        return $items;
    }

    /**
     * This section's figures for the Overview's "At a glance" row. Filters are
     * accepted for the shared contract and deliberately unused (open work is
     * as of today).
     *
     * @param  array<string, mixed>  $filters
     * @return array<int, Stat>
     */
    public function headlineStats(array $filters): array
    {
        return $this->getStats();
    }

    protected function getStats(): array
    {
        $receipts = $this->open(OperationTypeEnum::INCOMING);
        $deliveries = $this->open(OperationTypeEnum::OUTGOING);

        $lateReceipts = $this->late(clone $receipts);
        $lateDeliveries = $this->late(clone $deliveries);
        $receiptBackorders = $this->backorders(clone $receipts);
        $deliveryBackorders = $this->backorders(clone $deliveries);

        return [
            Stat::make(__('inventories::filament/widgets/inventory-headline.to-receive'), number_format((clone $receipts)->count()))
                ->url(ReceiptResource::canViewAny() ? ReceiptResource::getUrl('index') : null)
                ->icon('heroicon-o-inbox-arrow-down')
                ->description($this->lateAndBackorders($lateReceipts, $receiptBackorders))
                ->color($lateReceipts > 0 ? 'warning' : 'success')
                ->extraAttributes(['class' => 'overview-headline-stat']),

            Stat::make(__('inventories::filament/widgets/inventory-headline.to-deliver'), number_format((clone $deliveries)->count()))
                ->url(DeliveryResource::canViewAny() ? DeliveryResource::getUrl('index') : null)
                ->icon('heroicon-o-truck')
                ->description($this->lateAndBackorders($lateDeliveries, $deliveryBackorders))
                ->color($lateDeliveries > 0 ? 'danger' : 'success')
                ->extraAttributes(['class' => 'overview-headline-stat']),

            Stat::make(__('inventories::filament/widgets/inventory-headline.low-stock'), number_format($lowStock = $this->lowStockCount()))
                ->icon('heroicon-o-exclamation-triangle')
                ->description(__('inventories::filament/widgets/inventory-headline.low-stock-hint'))
                ->color($lowStock > 0 ? 'warning' : 'success')
                ->extraAttributes(['class' => 'overview-headline-stat']),

            Stat::make(__('inventories::filament/widgets/inventory-headline.stock-value'), compact_money($this->stockValue(), current_company()?->currency?->name))
                ->icon('heroicon-o-cube')
                ->description(__('inventories::filament/widgets/inventory-headline.stock-value-hint'))
                ->color('primary')
                ->extraAttributes(['class' => 'overview-headline-stat']),
        ];
    }

    /**
     * Reorder rules whose product is at or below the rule's minimum (user,
     * 2026-11-11, recommendation accepted). On hand is the product's quantity
     * across the company's internal locations, the same stock the rule
     * replenishes. Rules with no minimum are ignored. Company-scoped through
     * OrderPoint; the stock subquery is pinned to the rule's own company.
     */
    protected function lowStockCount(): int
    {
        $onHand = ProductQuantity::query()
            ->withoutGlobalScopes()
            ->selectRaw('COALESCE(SUM(inventories_product_quantities.quantity), 0)')
            ->join('inventories_locations', 'inventories_locations.id', '=', 'inventories_product_quantities.location_id')
            ->where('inventories_locations.type', LocationType::INTERNAL)
            ->whereColumn('inventories_product_quantities.product_id', 'inventories_order_points.product_id')
            ->whereColumn('inventories_product_quantities.company_id', 'inventories_order_points.company_id');

        return OrderPoint::query()
            ->where('product_min_qty', '>', 0)
            ->whereRaw('('.$onHand->toSql().') <= inventories_order_points.product_min_qty', $onHand->getBindings())
            ->distinct()
            ->count('product_id');
    }

    /**
     * On-hand quantity in internal locations times each product's cost price,
     * in company currency (user, 2026-11-11, recommendation accepted: cost
     * price, not a valuation layer, which this ERP does not keep yet). The card
     * says so in its description. Company-scoped through ProductQuantity.
     */
    protected function stockValue(): float
    {
        return (float) (ProductQuantity::query()
            ->join('inventories_locations', 'inventories_locations.id', '=', 'inventories_product_quantities.location_id')
            ->join('products_products', 'products_products.id', '=', 'inventories_product_quantities.product_id')
            ->where('inventories_locations.type', LocationType::INTERNAL)
            ->selectRaw('SUM(inventories_product_quantities.quantity * COALESCE(products_products.cost, 0)) as stock_value')
            ->value('stock_value') ?? 0);
    }

    /** Not done and not cancelled, of one operation type (company-scoped). */
    protected function open(OperationTypeEnum $type): Builder
    {
        return Operation::query()
            ->whereNotIn('state', [OperationState::DONE, OperationState::CANCELED])
            ->whereHas('operationType', fn (Builder $query) => $query->where('type', $type));
    }

    /**
     * "2 late · 1 backorder" (I3, 2026-12-01). The backorder part appears only
     * when there is one, so a quiet day still reads "None late".
     */
    protected function lateAndBackorders(int $late, int $backorders): string
    {
        $text = trans_choice('inventories::filament/widgets/inventory-headline.late', $late, ['count' => $late]);

        if ($backorders > 0) {
            $text .= ' · '.trans_choice('inventories::filament/widgets/inventory-headline.backorders', $backorders, ['count' => $backorders]);
        }

        return $text;
    }

    /** Operation::late(), the rule the cards and the "late" list use. */
    protected function late(Builder $query): int
    {
        return $query->late()->count();
    }

    /** Operation::openBackorders(), the rule the inventory cards use. */
    protected function backorders(Builder $query): int
    {
        return $query->openBackorders()->count();
    }
}
