<?php

namespace Systems365\Inventory\Filament\Clusters\Reporting\Pages;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Systems365\Inventory\Filament\Exports\StockByWarehouseExporter;
use Systems365\Inventory\Services\StockReports;

/**
 * Stock by warehouse (I4): on hand, reserved, available and value per
 * product and warehouse. Rules in StockReports::byWarehouse().
 */
class StockByWarehouse extends StockReportPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?int $navigationSort = 10;

    protected static function reportKey(): string
    {
        return 'by-warehouse';
    }

    protected static function getPagePermission(): ?string
    {
        return 'page_inventory_stock_by_warehouse';
    }

    public function table(Table $table): Table
    {
        return $this->onDemand($table
            ->query(StockReports::byWarehouse())
            ->columns([
                ...$this->productColumns(),
                TextColumn::make('warehouse_name')->label(static::common('warehouse'))->placeholder('—')->sortable(),
                $this->quantityColumn('on_hand', static::common('on-hand')),
                $this->quantityColumn('reserved', static::label('columns.reserved'))->visibleFrom('lg'),
                $this->quantityColumn('available', static::label('columns.available')),
                $this->valueColumn(),
            ])
            ->filters([$this->warehouseFilter(), $this->categoryFilter()])
            ->headerActions($this->exportActions(StockByWarehouseExporter::class))
            ->defaultSort('product_name')
            ->paginated([25, 50, 100]));
    }
}
