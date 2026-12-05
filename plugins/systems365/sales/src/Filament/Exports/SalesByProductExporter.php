<?php

namespace Systems365\Sale\Filament\Exports;

use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Systems365\Sale\Filament\Clusters\Reporting\Pages\SalesByProduct;
use Systems365\Sale\Models\OrderLine;

/**
 * Sales by product export (reports plan R2): the filtered rows of the page.
 */
class SalesByProductExporter extends Exporter
{
    protected static ?string $model = OrderLine::class;

    public static function getColumns(): array
    {
        $lang = 'sales::filament/clusters/reporting.by-product.columns';

        return [
            // The page's rows (SalesByProduct::rowsQuery()): order lines and
            // lines of invoices made without an order, amounts already in
            // company currency.
            ExportColumn::make('product_name')->label(__($lang.'.product')),
            ExportColumn::make('sku')->label(__($lang.'.sku')),
            ExportColumn::make('category_name')->label(__($lang.'.category')),
            ExportColumn::make('document')->label(__($lang.'.order')),
            ExportColumn::make('date')->label(__($lang.'.date')),
            ExportColumn::make('customer')->label(__($lang.'.customer')),
            ExportColumn::make('country')->label(__($lang.'.country')),
            ExportColumn::make('quantity')->label(__($lang.'.quantity')),
            ExportColumn::make('unit_price')->label(__($lang.'.unit-price'))
                ->state(fn (OrderLine $record): ?float => (float) $record->quantity != 0.0 ? round((float) $record->untaxed / (float) $record->quantity, 2) : null),
            ExportColumn::make('untaxed')->label(__($lang.'.untaxed'))
                ->state(fn (OrderLine $record): float => round((float) $record->untaxed, 2)),
            // Same figures as the screen (SalesByProduct::marginOf()).
            ExportColumn::make('cost')->label(__($lang.'.cost'))
                ->state(fn (OrderLine $record): ?float => $record->cost === null ? null : round((float) $record->cost, 2)),
            ExportColumn::make('gross_margin')->label(__($lang.'.gross-margin'))
                ->state(fn (OrderLine $record): ?float => SalesByProduct::marginOf($record->untaxed, $record->cost)),
            ExportColumn::make('margin_percent')->label(__($lang.'.margin-percent'))
                ->state(fn (OrderLine $record): ?float => SalesByProduct::marginPercentOf($record->untaxed, $record->cost)),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return __('sales::filament/clusters/reporting.export-complete', ['count' => number_format($export->successful_rows)]);
    }
}
