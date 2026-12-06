<?php

namespace Systems365\Inventory\Filament\Exports;

use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Systems365\Inventory\Models\ProductQuantity;

/**
 * The filtered rows of the StockForecast report (I4), from StockReports.
 */
class StockForecastExporter extends Exporter
{
    protected static ?string $model = ProductQuantity::class;

    public static function getColumns(): array
    {
        $lang = 'inventories::filament/clusters/reporting/stock-reports.';

        return [
            ExportColumn::make('product_name')->label(__($lang.'common.product')),
            ExportColumn::make('category_name')->label(__($lang.'common.category')),
            ExportColumn::make('on_hand')->label(__($lang.'common.on-hand'))
                ->state(fn (ProductQuantity $record): float => round((float) $record->on_hand, 2)),
            ExportColumn::make('incoming')->label(__($lang.'forecast.columns.incoming'))
                ->state(fn (ProductQuantity $record): float => round((float) $record->incoming, 2)),
            ExportColumn::make('outgoing')->label(__($lang.'forecast.columns.outgoing'))
                ->state(fn (ProductQuantity $record): float => round((float) $record->outgoing, 2)),
            ExportColumn::make('forecast')->label(__($lang.'forecast.columns.forecast'))
                ->state(fn (ProductQuantity $record): float => round((float) $record->forecast, 2)),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return __('inventories::filament/clusters/reporting/stock-reports.common.export-complete', ['count' => number_format($export->successful_rows)]);
    }
}
