<?php

namespace Systems365\Inventory\Filament\Clusters\Reporting\Pages;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Systems365\Inventory\Filament\Exports\StockAgeingExporter;
use Systems365\Inventory\Services\StockReports;

/**
 * Stock ageing (I4): how long the stock on hand has been in the warehouse,
 * in 30-day buckets from each stock line's arrival. Rules in
 * StockReports::ageing().
 */
class StockAgeing extends StockReportPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?int $navigationSort = 11;

    protected static function reportKey(): string
    {
        return 'ageing';
    }

    protected static function getPagePermission(): ?string
    {
        return 'page_inventory_stock_ageing';
    }

    public function table(Table $table): Table
    {
        return $this->onDemand($table
            ->query(StockReports::ageing())
            ->columns([
                ...$this->productColumns(),
                TextColumn::make('warehouse_name')->label(static::common('warehouse'))->placeholder('—')->sortable()->visibleFrom('md'),
                $this->quantityColumn('on_hand', static::common('on-hand')),
                $this->quantityColumn('age_0_30', static::label('columns.age-0-30')),
                $this->quantityColumn('age_31_60', static::label('columns.age-31-60')),
                $this->quantityColumn('age_61_90', static::label('columns.age-61-90')),
                $this->quantityColumn('age_over_90', static::label('columns.age-over-90'))
                    ->color(fn ($state): ?string => (float) $state > 0 ? 'warning' : null),
                TextColumn::make('oldest_at')->label(static::label('columns.oldest'))->date()->placeholder('—')->sortable()->visibleFrom('lg'),
                $this->valueColumn(),
            ])
            ->filters([$this->warehouseFilter(), $this->categoryFilter()])
            ->headerActions($this->exportActions(StockAgeingExporter::class))
            ->defaultSort('age_over_90', 'desc')
            ->paginated([25, 50, 100]));
    }
}
