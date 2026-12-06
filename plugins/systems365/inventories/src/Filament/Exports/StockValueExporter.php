<?php

namespace Systems365\Inventory\Filament\Exports;

use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Systems365\Inventory\Models\ValuationLayer;

/**
 * The filtered rows of the StockValue report (I1), from StockReports.
 */
class StockValueExporter extends Exporter
{
    protected static ?string $model = ValuationLayer::class;

    public static function getColumns(): array
    {
        $lang = 'inventories::filament/clusters/reporting/stock-reports.';

        $number = fn (string $name, string $label): ExportColumn => ExportColumn::make($name)->label(__($lang.$label))
            ->state(fn (ValuationLayer $record): float => round((float) $record->{$name}, 2));

        return [
            ExportColumn::make('product_name')->label(__($lang.'common.product')),
            ExportColumn::make('category_name')->label(__($lang.'common.category')),
            $number('opening_quantity', 'value.columns.opening-quantity'),
            $number('opening_value', 'value.columns.opening-value'),
            $number('in_quantity', 'value.columns.in-quantity'),
            $number('in_value', 'value.columns.in-value'),
            $number('out_quantity', 'value.columns.out-quantity'),
            $number('out_value', 'value.columns.out-value'),
            $number('closing_quantity', 'value.columns.closing-quantity'),
            $number('stock_value', 'value.columns.closing-value'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return __('inventories::filament/clusters/reporting/stock-reports.common.export-complete', ['count' => number_format($export->successful_rows)]);
    }
}
