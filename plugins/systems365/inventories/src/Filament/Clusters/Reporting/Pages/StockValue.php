<?php

namespace Systems365\Inventory\Filament\Clusters\Reporting\Pages;

use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Systems365\Inventory\Filament\Exports\StockValueExporter;
use Systems365\Inventory\Services\StockReports;
use Systems365\Inventory\Services\StockValuation;
use Systems365\Support\Filament\Tables\PeriodFilter;

/**
 * Stock value over a period (I1, 2026-12-02): value at the start, in, out
 * (cost of goods sold) and value at the end, per product, from the
 * valuation layers of a company that values stock as it moves. Rules in
 * StockReports::valuation().
 *
 * The period is the shared report period filter (U112, owner 2026-12-14),
 * read by period() rather than applied as a WHERE, because the dates sit
 * inside the sums. It was a header button of its own before; every report
 * now chooses its period the same way. No period chosen: this month so far.
 */
class StockValue extends StockReportPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 14;

    protected static function reportKey(): string
    {
        return 'value';
    }

    protected static function rowTable(): string
    {
        return 'inventories_valuation_layers';
    }

    protected static function getPagePermission(): ?string
    {
        return 'page_inventory_stock_value';
    }

    public function getSubheading(): ?string
    {
        // A periodic company has no valuation layers: say why the report is
        // empty instead of showing a blank table.
        return StockValuation::isPerpetual(current_company_id())
            ? static::label('subheading')
            : static::label('periodic');
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function period(): array
    {
        $range = PeriodFilter::range($this->getTableFilterState(PeriodFilter::NAME));

        return $range === null
            ? [now()->startOfMonth(), now()]
            : [$range[0]->copy()->startOfDay(), $range[1]->copy()->startOfDay()];
    }

    public function table(Table $table): Table
    {
        [$from, $until] = $this->period();

        return $this->onDemand($table
            ->query(StockReports::valuation($from, $until))
            ->columns([
                ...$this->productColumns(),
                $this->quantityColumn('opening_quantity', static::label('columns.opening-quantity'), summed: false)->visibleFrom('lg'),
                $this->moneyColumn('opening_value', static::label('columns.opening-value')),
                $this->quantityColumn('in_quantity', static::label('columns.in-quantity'), summed: false)->visibleFrom('lg'),
                $this->moneyColumn('in_value', static::label('columns.in-value')),
                $this->quantityColumn('out_quantity', static::label('columns.out-quantity'), summed: false)->visibleFrom('lg'),
                $this->moneyColumn('out_value', static::label('columns.out-value')),
                $this->quantityColumn('closing_quantity', static::label('columns.closing-quantity'), summed: false),
                $this->moneyColumn('stock_value', static::label('columns.closing-value')),
            ])
            ->filters([PeriodFilter::make(null), $this->categoryFilter()])
            ->headerActions([
                ...$this->exportActions(StockValueExporter::class),
            ])
            ->defaultSort('stock_value', 'desc')
            ->paginated([25, 50, 100]));
    }

    protected function moneyColumn(string $name, string $label): TextColumn
    {
        $currency = current_company()?->currency?->name;

        return TextColumn::make($name)
            ->label($label)
            ->money($currency)
            ->sortable()
            ->alignEnd()
            ->summarize(Summarizer::make()->label(static::common('total'))->money($currency)
                ->using(fn (QueryBuilder $query): float => (float) $query->sum($name)));
    }
}
