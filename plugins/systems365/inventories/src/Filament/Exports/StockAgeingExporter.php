<?php

namespace Systems365\Inventory\Filament\Exports;

use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Systems365\Inventory\Models\ProductQuantity;

/**
 * The filtered rows of the StockAgeing report (I4), from StockReports.
 */
class StockAgeingExporter extends Exporter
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
            ExportColumn::make('age_0_30')->label(__($lang.'ageing.columns.age-0-30'))
                ->state(fn (ProductQuantity $record): float => round((float) $record->age_0_30, 2)),
            ExportColumn::make('age_31_60')->label(__($lang.'ageing.columns.age-31-60'))
                ->state(fn (ProductQuantity $record): float => round((float) $record->age_31_60, 2)),
            ExportColumn::make('age_61_90')->label(__($lang.'ageing.columns.age-61-90'))
                ->state(fn (ProductQuantity $record): float => round((float) $record->age_61_90, 2)),
            ExportColumn::make('age_over_90')->label(__($lang.'ageing.columns.age-over-90'))
                ->state(fn (ProductQuantity $record): float => round((float) $record->age_over_90, 2)),
            ExportColumn::make('oldest_at')->label(__($lang.'ageing.columns.oldest')),
            ExportColumn::make('stock_value')->label(__($lang.'common.value'))
                ->state(fn (ProductQuantity $record): float => round((float) $record->stock_value, 2)),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return __('inventories::filament/clusters/reporting/stock-reports.common.export-complete', ['count' => number_format($export->successful_rows)]);
    }
}
