<?php

namespace Systems365\Inventory\Filament\Clusters\Reporting\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Attributes\Url;
use Systems365\Inventory\Filament\Exports\SlowMoversExporter;
use Systems365\Inventory\Services\StockReports;

/**
 * Slow movers (I4): products in stock that have not gone out for a chosen
 * number of days, or never have. Rules in StockReports::slowMovers().
 *
 * The period is a page property, not a table filter, because it changes
 * which rows exist (the cut-off sits inside the query), not only which are
 * shown. Kept in the URL so a shared link opens the same list.
 */
class SlowMovers extends StockReportPage
{
    public const PERIODS = [30, 60, 90, 180, 365];

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-pause-circle';

    protected static ?int $navigationSort = 12;

    #[Url]
    public int $days = 90;

    protected static function reportKey(): string
    {
        return 'slow-movers';
    }

    protected static function getPagePermission(): ?string
    {
        return 'page_inventory_slow_movers';
    }

    public function updatedDays(): void
    {
        $this->resetTable();
    }

    public function table(Table $table): Table
    {
        // Only the offered periods: the value comes from the URL.
        $days = in_array($this->days, static::PERIODS, true) ? $this->days : 90;

        return $this->onDemand($table
            ->query(StockReports::slowMovers($days))
            ->columns([
                ...$this->productColumns(),
                $this->quantityColumn('on_hand', static::common('on-hand')),
                TextColumn::make('last_out_at')
                    ->label(static::label('columns.last-out'))
                    ->date()
                    ->placeholder(static::label('never'))
                    ->sortable(),
                $this->valueColumn(),
            ])
            ->filters([$this->categoryFilter()])
            ->headerActions([
                Action::make('period')
                    ->label(static::label('period', ['days' => $days]))
                    ->icon('heroicon-o-calendar-days')
                    ->color('gray')
                    ->schema([
                        Select::make('days')
                            ->label(static::label('period-field'))
                            ->options(collect(static::PERIODS)->mapWithKeys(fn (int $value): array => [$value => static::label('period', ['days' => $value])])->all())
                            ->default($days)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $this->days = (int) $data['days'];
                        $this->resetTable();
                    }),
                ...$this->exportActions(SlowMoversExporter::class),
            ])
            ->defaultSort('stock_value', 'desc')
            ->paginated([25, 50, 100]));
    }
}
