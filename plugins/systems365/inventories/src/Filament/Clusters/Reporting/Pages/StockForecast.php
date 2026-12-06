<?php

namespace Systems365\Inventory\Filament\Clusters\Reporting\Pages;

use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Inventory\Filament\Exports\StockForecastExporter;
use Systems365\Inventory\Services\StockReports;

/**
 * Stock forecast (I4): on hand, plus receipts still to arrive, minus
 * deliveries still to go out. A negative forecast means the open orders
 * need more than will be there. Rules in StockReports::forecast().
 */
class StockForecast extends StockReportPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-trending-up';

    protected static ?int $navigationSort = 13;

    protected static function reportKey(): string
    {
        return 'forecast';
    }

    protected static function getPagePermission(): ?string
    {
        return 'page_inventory_stock_forecast';
    }

    public function table(Table $table): Table
    {
        return $this->onDemand($table
            ->query(StockReports::forecast())
            ->columns([
                ...$this->productColumns(),
                $this->quantityColumn('on_hand', static::common('on-hand')),
                $this->quantityColumn('incoming', static::label('columns.incoming')),
                $this->quantityColumn('outgoing', static::label('columns.outgoing')),
                $this->quantityColumn('forecast', static::label('columns.forecast'))
                    ->weight('bold')
                    ->color(fn ($state): ?string => (float) $state < 0 ? 'danger' : null),
            ])
            ->filters([
                $this->categoryFilter(),
                Filter::make('short')
                    ->label(static::label('short-only'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('inventories_product_quantities.forecast', '<', 0)),
            ])
            ->headerActions($this->exportActions(StockForecastExporter::class))
            ->defaultSort('forecast')
            ->paginated([25, 50, 100]));
    }
}
