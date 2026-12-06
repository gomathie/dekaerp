<?php

namespace Systems365\Inventory\Filament\Clusters\Reporting\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Systems365\Inventory\Filament\Exports\StockValueExporter;
use Systems365\Inventory\Services\StockReports;
use Systems365\Inventory\Services\StockValuation;
use Throwable;

/**
 * Stock value over a period (I1, 2026-12-02): value at the start, in, out
 * (cost of goods sold) and value at the end, per product, from the
 * valuation layers of a company that values stock as it moves. Rules in
 * StockReports::valuation().
 *
 * The period is a pair of page properties, not a table filter, because the
 * dates sit inside the sums (as SlowMovers' period does). Kept in the URL so
 * a shared link opens the same period.
 */
class StockValue extends StockReportPage
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 14;

    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $until = null;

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
        $from = $this->parseDate($this->from) ?? now()->startOfMonth();
        $until = $this->parseDate($this->until) ?? now();

        return $from->greaterThan($until) ? [$until, $from] : [$from, $until];
    }

    protected function parseDate(?string $date): ?Carbon
    {
        if (blank($date)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        } catch (Throwable) {
            return null;
        }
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
            ->filters([$this->categoryFilter()])
            ->headerActions([
                Action::make('period')
                    ->label(static::label('period', ['from' => $from->toDateString(), 'until' => $until->toDateString()]))
                    ->icon('heroicon-o-calendar-days')
                    ->color('gray')
                    ->schema([
                        DatePicker::make('from')->label(static::label('from'))->default($from->toDateString())->required(),
                        DatePicker::make('until')->label(static::label('until'))->default($until->toDateString())->required(),
                    ])
                    ->action(function (array $data): void {
                        $this->from = Carbon::parse($data['from'])->toDateString();
                        $this->until = Carbon::parse($data['until'])->toDateString();
                        $this->resetTable();
                    }),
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
