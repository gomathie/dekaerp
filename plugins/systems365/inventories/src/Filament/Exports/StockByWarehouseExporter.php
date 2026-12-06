<?php

namespace Systems365\Inventory\Filament\Exports;

use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Systems365\Inventory\Models\ProductQuantity;

/**
 * The filtered rows of the StockByWarehouse report (I4), from StockReports.
 */
class StockByWarehouseExporter extends Exporter
{
    protected static ?string $model = ProductQuantity::class;

    public static function getColumns(): array
    {
        $lang = 'inventories::filament/clusters/reporting/stock-reports.';

        return [
            ExportColumn::make('product_name')->label(__($lang.'common.product')),
            ExportColumn::make('category_name')->label(__($lang.'common.category')),
            ExportColumn::make('warehouse_name')->label(__($lang.'common.warehouse')),
            ExportColumn::make('on_hand')->label(__($lang.'common.on-hand'))
                ->state(fn (ProductQuantity $record): float => round((float) $record->on_hand, 2)),
            ExportColumn::make('reserved')->label(__($lang.'by-warehouse.columns.reserved'))
                ->state(fn (ProductQuantity $record): float => round((float) $record->reserved, 2)),
            ExportColumn::make('available')->label(__($lang.'by-warehouse.columns.available'))
                ->state(fn (ProductQuantity $record): float => round((float) $record->available, 2)),
            ExportColumn::make('unit_cost')->label(__($lang.'common.unit-cost'))
                ->state(fn (ProductQuantity $record): float => round((float) $record->unit_cost, 2)),
            ExportColumn::make('stock_value')->label(__($lang.'common.value'))
                ->state(fn (ProductQuantity $record): float => round((float) $record->stock_value, 2)),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return __('inventories::filament/clusters/reporting/stock-reports.common.export-complete', ['count' => number_format($export->successful_rows)]);
    }
}
