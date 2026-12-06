<?php

namespace Systems365\Inventory\Filament\Clusters\Reporting\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\ExportAction;
use Filament\Pages\Page;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Systems365\Inventory\Filament\Clusters\Reporting;
use Systems365\Inventory\Models\Warehouse;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Product\Models\Category;
use Systems365\Support\Filament\Actions\ExportTablePdfAction;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Filament\Concerns\ShowsReportOnDemand;

/**
 * What the four stock reports share (inventory plan I4, 2026-12-01): the
 * cluster, the access rule, the export actions and the common columns.
 *
 * Access is the module switch AND the page's own Shield permission. A
 * canAccess() on a page replaces HasPageShield's, so the permission is
 * checked explicitly (AGENTS.md: the module check alone opened 13 pages to
 * every user). Rows come from Inventory\Services\StockReports, which reads
 * through company-scoped models only.
 */
abstract class StockReportPage extends Page implements HasTable
{
    use ChecksPagePermission, HasPageShield, InteractsWithTable, ShowsReportOnDemand;

    protected string $view = 'inventories::filament.clusters.reporting.pages.stock-report';

    protected static ?string $cluster = Reporting::class;

    /** The key under inventories::filament/clusters/reporting/stock-reports. */
    abstract protected static function reportKey(): string;

    /**
     * The derived table the report's rows are read from, as named by its
     * StockReports method: search and filters qualify columns with it.
     */
    protected static function rowTable(): string
    {
        return 'inventories_product_quantities';
    }

    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('inventories') && static::hasPagePermission();
    }

    public static function getNavigationLabel(): string
    {
        return static::label('title');
    }

    public function getTitle(): string
    {
        return static::label('title');
    }

    public function getSubheading(): ?string
    {
        return static::label('subheading');
    }

    protected static function label(string $key, array $replace = []): string
    {
        return __('inventories::filament/clusters/reporting/stock-reports.'.static::reportKey().'.'.$key, $replace);
    }

    protected static function common(string $key): string
    {
        return __('inventories::filament/clusters/reporting/stock-reports.common.'.$key);
    }

    protected function productColumns(): array
    {
        return [
            TextColumn::make('product_name')
                ->label(static::common('product'))
                // LOWER() LIKE, not ilike: the app also runs on MySQL.
                ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereRaw(
                    'LOWER('.static::rowTable().'.product_name) LIKE ?',
                    ['%'.mb_strtolower(addcslashes($search, '%_\\')).'%'],
                ))
                ->sortable()
                ->wrap(),
            TextColumn::make('category_name')
                ->label(static::common('category'))
                ->placeholder('—')
                ->toggleable()
                ->visibleFrom('md'),
        ];
    }

    protected function quantityColumn(string $name, string $label, bool $summed = true): TextColumn
    {
        $column = TextColumn::make($name)
            ->label($label)
            ->numeric(2)
            ->sortable()
            ->alignEnd();

        if ($summed) {
            $column->summarize(Summarizer::make()->label(static::common('total'))->numeric(2)
                ->using(fn (QueryBuilder $query): float => (float) $query->sum($name)));
        }

        return $column;
    }

    protected function valueColumn(): TextColumn
    {
        $currency = current_company()?->currency?->name;

        return TextColumn::make('stock_value')
            ->label(static::common('value'))
            ->money($currency)
            ->sortable()
            ->alignEnd()
            ->summarize(Summarizer::make()->label(static::common('total'))->money($currency)
                ->using(fn (QueryBuilder $query): float => (float) $query->sum('stock_value')));
    }

    protected function warehouseFilter(): SelectFilter
    {
        return SelectFilter::make('warehouse_id')
            ->label(static::common('warehouse'))
            ->options(fn (): array => Warehouse::query()->orderBy('name')->pluck('name', 'id')->all())
            ->query(fn (Builder $query, array $data): Builder => $query->when(
                $data['value'] ?? null,
                fn (Builder $query, $id): Builder => $query->where(static::rowTable().'.warehouse_id', $id),
            ));
    }

    protected function categoryFilter(): SelectFilter
    {
        return SelectFilter::make('category_id')
            ->label(static::common('category'))
            ->options(fn (): array => Category::query()->orderBy('name')->pluck('name', 'id')->all())
            ->searchable()
            ->query(fn (Builder $query, array $data): Builder => $query->when(
                $data['value'] ?? null,
                fn (Builder $query, $id): Builder => $query->where(static::rowTable().'.category_id', $id),
            ));
    }

    /** @param  class-string  $exporter */
    protected function exportActions(string $exporter): array
    {
        return [
            ExportAction::make()
                ->label(static::common('export'))
                ->icon('heroicon-o-arrow-up-tray')
                ->exporter($exporter),
            ExportTablePdfAction::make(),
        ];
    }
}
