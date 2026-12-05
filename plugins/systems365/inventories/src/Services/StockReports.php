<?php

namespace Systems365\Inventory\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\ValuationLayer;

/**
 * The stock reports (inventory plan I4, 2026-12-01): stock by warehouse,
 * stock ageing, slow movers and forecast. One class so each rule ("on hand",
 * "outgoing", "open") is written once and the four reports agree.
 *
 * On hand is the quantity in internal locations, the same stock the
 * Overview values (InventoryHeadlineWidget::stockValue()). Value is at the
 * product's cost price; only valuation() reads the valuation layers of a
 * company that values stock as it moves (I1).
 *
 * Every inner query starts from a company-scoped model (ProductQuantity,
 * Move), so the rows are the viewer's companies only. The outer query drops
 * the model's scopes because the inner ones have already applied them, as
 * Sales by product does. Never build a row source here from DB::table().
 *
 * Each report returns a ProductQuantity builder over a derived table named
 * like the model's table, so Filament's qualified columns and record keys
 * resolve. Rows carry their own `id`.
 */
class StockReports
{
    /** Move states that are planned but not done (receipts and deliveries still to come). */
    public const OPEN_MOVE_STATES = [
        MoveState::CONFIRMED,
        MoveState::WAITING,
        MoveState::ASSIGNED,
        MoveState::PARTIALLY_ASSIGNED,
    ];

    /** Age buckets in days: up to 30, 31 to 60, 61 to 90, over 90. */
    public const AGE_BUCKETS = [30, 60, 90];

    /**
     * One row per product and warehouse: on hand, reserved, available, value.
     */
    public static function byWarehouse(): Builder
    {
        $rows = static::internalQuants()
            ->leftJoin('inventories_warehouses', 'inventories_warehouses.id', '=', 'inventories_locations.warehouse_id')
            ->groupBy('inventories_product_quantities.product_id', 'inventories_locations.warehouse_id', 'products_products.name', 'products_categories.name', 'products_products.category_id', 'inventories_warehouses.name', 'products_products.cost')
            ->havingRaw('SUM(inventories_product_quantities.quantity) <> 0')
            ->toBase()
            ->selectRaw('MIN(inventories_product_quantities.id) as id, '
                .'inventories_product_quantities.product_id as product_id, '
                .'inventories_locations.warehouse_id as warehouse_id, '
                .'products_products.name as product_name, '
                .'products_categories.name as category_name, '
                .'products_products.category_id as category_id, '
                .'inventories_warehouses.name as warehouse_name, '
                .'SUM(inventories_product_quantities.quantity) as on_hand, '
                .'SUM(inventories_product_quantities.reserved_quantity) as reserved, '
                .'SUM(inventories_product_quantities.quantity) - SUM(inventories_product_quantities.reserved_quantity) as available, '
                .'COALESCE(products_products.cost, 0) as unit_cost, '
                .'SUM(inventories_product_quantities.quantity) * COALESCE(products_products.cost, 0) as stock_value');

        return static::wrap($rows);
    }

    /**
     * One row per product and warehouse: how long the stock on hand has been
     * there, from each quant's arrival (incoming_at, never null), in
     * AGE_BUCKETS. The IS NULL branch is defensive only.
     */
    public static function ageing(?Carbon $asOf = null): Builder
    {
        $asOf ??= now();
        [$first, $second, $third] = array_map(fn (int $days): Carbon => $asOf->copy()->subDays($days), static::AGE_BUCKETS);

        $arrived = 'inventories_product_quantities.incoming_at';
        $quantity = 'inventories_product_quantities.quantity';

        $rows = static::internalQuants()
            ->leftJoin('inventories_warehouses', 'inventories_warehouses.id', '=', 'inventories_locations.warehouse_id')
            ->where($quantity, '>', 0)
            ->groupBy('inventories_product_quantities.product_id', 'inventories_locations.warehouse_id', 'products_products.name', 'products_categories.name', 'products_products.category_id', 'inventories_warehouses.name', 'products_products.cost')
            ->toBase()
            ->selectRaw('MIN(inventories_product_quantities.id) as id, '
                .'inventories_product_quantities.product_id as product_id, '
                .'inventories_locations.warehouse_id as warehouse_id, '
                .'products_products.name as product_name, '
                .'products_categories.name as category_name, '
                .'products_products.category_id as category_id, '
                .'inventories_warehouses.name as warehouse_name, '
                ."SUM({$quantity}) as on_hand, "
                ."SUM(CASE WHEN {$arrived} >= ? THEN {$quantity} ELSE 0 END) as age_0_30, "
                ."SUM(CASE WHEN {$arrived} < ? AND {$arrived} >= ? THEN {$quantity} ELSE 0 END) as age_31_60, "
                ."SUM(CASE WHEN {$arrived} < ? AND {$arrived} >= ? THEN {$quantity} ELSE 0 END) as age_61_90, "
                ."SUM(CASE WHEN {$arrived} IS NULL OR {$arrived} < ? THEN {$quantity} ELSE 0 END) as age_over_90, "
                ."MIN({$arrived}) as oldest_at, "
                ."SUM({$quantity}) * COALESCE(products_products.cost, 0) as stock_value",
                [$first, $first, $second, $second, $third, $third]);

        return static::wrap($rows);
    }

    /**
     * Products in stock that have not gone out for $days days, or never have.
     * "Gone out" is a done move from an internal location to a non-internal
     * one (a customer, production, scrap); internal transfers do not count.
     */
    public static function slowMovers(int $days = 90, ?Carbon $asOf = null): Builder
    {
        $cutoff = ($asOf ?? now())->copy()->subDays(max(1, $days));

        $lastOut = Move::query()
            ->where('inventories_moves.state', MoveState::DONE)
            ->join('inventories_locations as out_source', 'out_source.id', '=', 'inventories_moves.source_location_id')
            ->join('inventories_locations as out_destination', 'out_destination.id', '=', 'inventories_moves.destination_location_id')
            ->leftJoin('inventories_operations as out_operations', 'out_operations.id', '=', 'inventories_moves.operation_id')
            ->where('out_source.type', LocationType::INTERNAL)
            ->where('out_destination.type', '!=', LocationType::INTERNAL)
            ->groupBy('inventories_moves.product_id')
            ->toBase()
            ->selectRaw('inventories_moves.product_id as product_id, '
                .'MAX(COALESCE(out_operations.closed_at, inventories_moves.scheduled_at)) as last_out_at');

        $rows = static::internalQuants()
            ->leftJoinSub($lastOut, 'last_out', 'last_out.product_id', '=', 'inventories_product_quantities.product_id')
            ->groupBy('inventories_product_quantities.product_id', 'products_products.name', 'products_categories.name', 'products_products.category_id', 'products_products.cost', 'last_out.last_out_at')
            ->havingRaw('SUM(inventories_product_quantities.quantity) > 0')
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('last_out.last_out_at')
                ->orWhere('last_out.last_out_at', '<', $cutoff))
            ->toBase()
            ->selectRaw('inventories_product_quantities.product_id as id, '
                .'inventories_product_quantities.product_id as product_id, '
                .'products_products.name as product_name, '
                .'products_categories.name as category_name, '
                .'products_products.category_id as category_id, '
                .'SUM(inventories_product_quantities.quantity) as on_hand, '
                .'last_out.last_out_at as last_out_at, '
                .'SUM(inventories_product_quantities.quantity) * COALESCE(products_products.cost, 0) as stock_value');

        return static::wrap($rows);
    }

    /**
     * One row per product: on hand, still to arrive, still to go out, and
     * what remains once all open moves are done. Incoming is an open move
     * into an internal location from outside; outgoing the reverse.
     * Internal transfers change neither.
     */
    public static function forecast(): Builder
    {
        $onHand = static::internalQuants()
            ->toBase()
            ->selectRaw('inventories_product_quantities.product_id as product_id, '
                .'inventories_product_quantities.quantity as on_hand, 0 as incoming, 0 as outgoing');

        $incoming = static::openMoves(into: true)
            ->selectRaw('inventories_moves.product_id as product_id, 0 as on_hand, inventories_moves.product_qty as incoming, 0 as outgoing');

        $outgoing = static::openMoves(into: false)
            ->selectRaw('inventories_moves.product_id as product_id, 0 as on_hand, 0 as incoming, inventories_moves.product_qty as outgoing');

        $sources = $onHand->unionAll($incoming)->unionAll($outgoing);

        $rows = ProductQuantity::query()
            ->withoutGlobalScopes()
            ->fromSub($sources, 'stock_sources')
            ->join('products_products', 'products_products.id', '=', 'stock_sources.product_id')
            ->leftJoin('products_categories', 'products_categories.id', '=', 'products_products.category_id')
            ->groupBy('stock_sources.product_id', 'products_products.name', 'products_categories.name', 'products_products.category_id')
            ->toBase()
            ->selectRaw('stock_sources.product_id as id, '
                .'stock_sources.product_id as product_id, '
                .'products_products.name as product_name, '
                .'products_categories.name as category_name, '
                .'products_products.category_id as category_id, '
                .'SUM(stock_sources.on_hand) as on_hand, '
                .'SUM(stock_sources.incoming) as incoming, '
                .'SUM(stock_sources.outgoing) as outgoing, '
                .'SUM(stock_sources.on_hand) + SUM(stock_sources.incoming) - SUM(stock_sources.outgoing) as forecast');

        return static::wrap($rows);
    }

    /**
     * Stock value over a period (I1, 2026-12-02), for a company that values
     * stock as it moves: per product, the value at the start, what came in,
     * what went out (cost of goods sold, scrap, count losses) and the value
     * at the end, all from valuation layers. Layers are the books' own
     * figures, never the product's current cost, so the report agrees with
     * the Stock Valuation account. Out quantities and values are positive.
     * A periodic company has no layers and sees no rows.
     */
    public static function valuation(Carbon $from, Carbon $until): Builder
    {
        $start = $from->copy()->startOfDay();
        $end = $until->copy()->endOfDay();

        $at = 'inventories_valuation_layers.created_at';
        $quantity = 'inventories_valuation_layers.quantity';
        $value = 'inventories_valuation_layers.value';
        // The opening layers booked at the switch are stock the company
        // already held, not goods that came in: they count as opening value
        // for any period that reaches them (TRACE365's opening layer is dated
        // the switch day, and December showed it as "In").
        $opening = "inventories_valuation_layers.kind = '".ValuationLayer::OPENING."'";
        $inPeriod = "{$at} >= ? AND {$at} <= ? AND NOT ({$opening})";

        $rows = ValuationLayer::query()
            ->join('products_products', 'products_products.id', '=', 'inventories_valuation_layers.product_id')
            ->leftJoin('products_categories', 'products_categories.id', '=', 'products_products.category_id')
            ->where($at, '<=', $end)
            ->groupBy('inventories_valuation_layers.product_id', 'products_products.name', 'products_categories.name', 'products_products.category_id')
            ->toBase()
            ->selectRaw('MIN(inventories_valuation_layers.id) as id, '
                .'inventories_valuation_layers.product_id as product_id, '
                .'products_products.name as product_name, '
                .'products_categories.name as category_name, '
                .'products_products.category_id as category_id, '
                ."SUM(CASE WHEN {$at} < ? OR {$opening} THEN {$quantity} ELSE 0 END) as opening_quantity, "
                ."SUM(CASE WHEN {$at} < ? OR {$opening} THEN {$value} ELSE 0 END) as opening_value, "
                ."SUM(CASE WHEN {$inPeriod} AND {$quantity} > 0 THEN {$quantity} ELSE 0 END) as in_quantity, "
                // A bill price difference has no quantity: it corrects the
                // cost of goods that came in, so it counts with "In", or the
                // report's opening + in - out would stop equalling closing.
                ."SUM(CASE WHEN {$inPeriod} AND {$quantity} >= 0 THEN {$value} ELSE 0 END) as in_value, "
                ."SUM(CASE WHEN {$inPeriod} AND {$quantity} < 0 THEN -{$quantity} ELSE 0 END) as out_quantity, "
                ."SUM(CASE WHEN {$inPeriod} AND {$quantity} < 0 THEN -{$value} ELSE 0 END) as out_value, "
                ."SUM({$quantity}) as closing_quantity, "
                ."SUM({$value}) as stock_value",
                [$start, $start, $start, $end, $start, $end, $start, $end, $start, $end]);

        return ValuationLayer::query()
            ->withoutGlobalScopes()
            ->fromSub($rows, 'inventories_valuation_layers')
            ->select('inventories_valuation_layers.*');
    }

    /** Quants in internal locations with their product and category (company-scoped). */
    protected static function internalQuants(): Builder
    {
        return ProductQuantity::query()
            ->join('inventories_locations', 'inventories_locations.id', '=', 'inventories_product_quantities.location_id')
            ->join('products_products', 'products_products.id', '=', 'inventories_product_quantities.product_id')
            ->leftJoin('products_categories', 'products_categories.id', '=', 'products_products.category_id')
            ->where('inventories_locations.type', LocationType::INTERNAL);
    }

    /** Open moves crossing the internal boundary, into or out of stock (company-scoped). */
    protected static function openMoves(bool $into): QueryBuilder
    {
        return Move::query()
            ->whereIn('inventories_moves.state', static::OPEN_MOVE_STATES)
            ->join('inventories_locations as move_source', 'move_source.id', '=', 'inventories_moves.source_location_id')
            ->join('inventories_locations as move_destination', 'move_destination.id', '=', 'inventories_moves.destination_location_id')
            ->where($into ? 'move_source.type' : 'move_destination.type', '!=', LocationType::INTERNAL)
            ->where($into ? 'move_destination.type' : 'move_source.type', LocationType::INTERNAL)
            ->toBase();
    }

    protected static function wrap(QueryBuilder $rows): Builder
    {
        return ProductQuantity::query()
            ->withoutGlobalScopes()
            ->fromSub($rows, 'inventories_product_quantities')
            ->select('inventories_product_quantities.*');
    }
}
