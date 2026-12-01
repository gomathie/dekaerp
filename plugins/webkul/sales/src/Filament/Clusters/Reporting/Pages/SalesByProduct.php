<?php

namespace Webkul\Sale\Filament\Clusters\Reporting\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\ExportAction;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Webkul\Inventory\Enums\LocationType;
use Webkul\Inventory\Models\Product as InventoryProduct;
use Webkul\Inventory\Models\ProductQuantity;
use Webkul\PluginManager\Package;
use Webkul\PluginManager\Support\PluginEntitlement;
use Webkul\Sale\Enums\OrderState;
use Webkul\Sale\Filament\Clusters\Reporting;
use Webkul\Sale\Filament\Exports\SalesByProductExporter;
use Webkul\Sale\Models\OrderLine;
use Webkul\Sale\Support\DirectInvoices;
use Webkul\Support\Filament\Actions\ExportTablePdfAction;
use Webkul\Support\Filament\Concerns\ChecksPagePermission;

/**
 * Sales by product (reports plan R2, "by product"; 2026-11-13): the lines of
 * confirmed orders, groupable by product or product category, with quantity
 * and untaxed amount totals in company currency. Same rule as Sales
 * analysis: confirmed orders only, ordered amounts.
 *
 * Lines are company-scoped by their own CompanyScope, and only lines of
 * orders the viewer may see are listed (whereHas applies the order's
 * company and ownership scopes). Notes and sections have no product and are
 * left out.
 */
class SalesByProduct extends Page implements HasTable
{
    use ChecksPagePermission, HasPageShield, InteractsWithTable;

    protected string $view = 'sales::filament.clusters.reporting.pages.sales-by-product';

    protected static ?string $cluster = Reporting::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static ?int $navigationSort = 2;

    protected static function getPagePermission(): ?string
    {
        return 'page_sale_sales_by_product';
    }

    /** Module switch and the page permission (see ChecksPagePermission). */
    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('sales') && static::hasPagePermission();
    }

    public static function getNavigationLabel(): string
    {
        return __('sales::filament/clusters/reporting.by-product.title');
    }

    public function getTitle(): string
    {
        return __('sales::filament/clusters/reporting.by-product.title');
    }

    public function getSubheading(): ?string
    {
        return __('sales::filament/clusters/reporting.by-product.subheading');
    }

    public function table(Table $table): Table
    {
        $lang = 'sales::filament/clusters/reporting.by-product';

        return $table
            ->query(static::rowsQuery())
            ->columns([
                TextColumn::make('product_name')->label(__($lang.'.columns.product'))->searchable(),
                TextColumn::make('sku')->label(__($lang.'.columns.sku'))->placeholder('—')->toggleable(),
                TextColumn::make('document')->label(__($lang.'.columns.order')),
                TextColumn::make('date')->label(__($lang.'.columns.date'))->date(),
                TextColumn::make('customer')->label(__($lang.'.columns.customer'))->toggleable(),
                TextColumn::make('country')->label(__($lang.'.columns.country'))->placeholder('—')->toggleable(),
                TextColumn::make('quantity')
                    ->label(__($lang.'.columns.quantity'))
                    ->numeric(2)
                    ->sortable()
                    ->summarize(Summarizer::make()->label(__($lang.'.sum'))->numeric(2)
                        ->using(fn (QueryBuilder $query): float => (float) $query->sum('quantity'))),
                // TRACE365 sales sheet (2026-12-01): the untaxed price per
                // unit, derived from the line itself so it can never disagree
                // with the amount beside it.
                TextColumn::make('unit_price')
                    ->label(__($lang.'.columns.unit-price'))
                    ->state(fn ($record): ?float => (float) $record->quantity != 0.0 ? (float) $record->untaxed / (float) $record->quantity : null)
                    ->numeric(2)
                    ->placeholder('—'),
                TextColumn::make('untaxed')
                    ->label(__($lang.'.columns.untaxed'))
                    ->numeric(2)
                    ->sortable()
                    ->summarize(Summarizer::make()->label(__($lang.'.sum'))->numeric(2)
                        ->using(fn (QueryBuilder $query): float => (float) $query->sum('untaxed'))),
            ])
            ->groups([
                Group::make('product_name')->label(__($lang.'.groups.product')),
                Group::make('category_name')->label(__($lang.'.groups.category')),
                Group::make('month')
                    ->label(__($lang.'.groups.month'))
                    ->getTitleFromRecordUsing(fn ($record): string => filled($record->month)
                        ? Carbon::createFromFormat('Y-m-d', $record->month.'-01')->translatedFormat('F Y')
                        : '—'),
            ])
            ->defaultGroup('product_name')
            ->filters([
                Filter::make('period')
                    ->schema([
                        DatePicker::make('from')->label(__($lang.'.filters.from')),
                        DatePicker::make('until')->label(__($lang.'.filters.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('sales_order_lines.date', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date): Builder => $q->whereDate('sales_order_lines.date', '<=', $date))),
                SelectFilter::make('product_id')
                    ->label(__($lang.'.columns.product'))
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload(false),
            ])
            ->headerActions([
                ExportAction::make()
                    ->label(__($lang.'.export'))
                    ->icon('heroicon-o-arrow-up-tray')
                    ->exporter(SalesByProductExporter::class),
                ExportTablePdfAction::make(),
            ])
            ->defaultSort('id', 'desc')
            ->paginated([25, 50, 100]);
    }

    /**
     * TRACE365 sales sheet (2026-12-01): for each product in the filtered
     * rows, how many were sold, how many are in stock now, and the average
     * sold per month over the last three full months, as a plain estimate
     * for next month. Sold follows the screen's filters; the average does
     * not, so it stays the same whatever period is on screen. Stock is
     * read only when Inventory is installed and only for stocked products.
     * Capped at 50 products, the most sold first.
     *
     * @return list<array{product: string, sold: float, on_hand: ?float, average: float}>
     */
    public function stockSummary(): array
    {
        $sold = OrderLine::query()
            ->withoutGlobalScopes()
            ->fromSub($this->getFilteredTableQuery()->reorder(), 'filtered_rows')
            ->toBase()
            ->whereNotNull('product_id')
            ->selectRaw('product_id, MAX(product_name) as product_name, SUM(quantity) as quantity')
            ->groupBy('product_id')
            ->orderByDesc('quantity')
            ->limit(50)
            ->get();

        if ($sold->isEmpty()) {
            return [];
        }

        $productIds = $sold->pluck('product_id')->all();

        $since = now()->startOfMonth()->subMonths(3);

        $averages = OrderLine::query()
            ->withoutGlobalScopes()
            ->fromSub(static::rowsQuery()->reorder(), 'recent_rows')
            ->toBase()
            ->whereIn('product_id', $productIds)
            ->where('date', '>=', $since)
            ->where('date', '<', now()->startOfMonth())
            ->selectRaw('product_id, SUM(quantity) / 3 as average')
            ->groupBy('product_id')
            ->pluck('average', 'product_id');

        // Same "on hand" as the Inventory overview: quantity in internal
        // locations, through ProductQuantity's company scope. Only stocked
        // products get a figure; a service shows a dash, not a zero.
        $stockedIds = [];
        $onHand = collect();

        if (Package::isPluginInstalled('inventories')) {
            $stockedIds = InventoryProduct::query()->whereIn('id', $productIds)->where('is_storable', true)->pluck('id')->all();

            $onHand = ProductQuantity::query()
                ->join('inventories_locations', 'inventories_locations.id', '=', 'inventories_product_quantities.location_id')
                ->where('inventories_locations.type', LocationType::INTERNAL)
                ->whereIn('inventories_product_quantities.product_id', $stockedIds)
                ->groupBy('inventories_product_quantities.product_id')
                ->selectRaw('inventories_product_quantities.product_id as product_id, SUM(inventories_product_quantities.quantity) as on_hand')
                ->pluck('on_hand', 'product_id');
        }

        return $sold->map(fn ($row): array => [
            'product' => (string) $row->product_name,
            'sold'    => (float) $row->quantity,
            'on_hand' => in_array($row->product_id, $stockedIds) ? (float) ($onHand[$row->product_id] ?? 0) : null,
            'average' => round((float) ($averages[$row->product_id] ?? 0), 1),
        ])->values()->all();
    }

    /**
     * The same summary as a second table in the PDF (ExportTablePdfAction
     * appends what this returns).
     *
     * @return list<array<string, mixed>>
     */
    public function extraPdfTables(): array
    {
        $summary = $this->stockSummary();

        if ($summary === []) {
            return [];
        }

        $lang = 'sales::filament/clusters/reporting.by-product.stock';

        return [[
            'heading' => __($lang.'.heading'),
            'columns' => [
                ['label' => __($lang.'.product'), 'end' => false],
                ['label' => __($lang.'.sold'), 'end' => true],
                ['label' => __($lang.'.on-hand'), 'end' => true],
                ['label' => __($lang.'.average'), 'end' => true],
            ],
            'rows' => array_map(fn (array $row): array => ['kind' => 'row', 'cells' => [
                $row['product'],
                number_format($row['sold'], 2),
                $row['on_hand'] === null ? '—' : number_format($row['on_hand'], 2),
                number_format($row['average'], 1),
            ]], $summary),
            'total' => null,
        ]];
    }

    /**
     * One row per product line: confirmed orders' lines, plus the lines of
     * invoices made without an order (DirectInvoices: TRACE365 invoices
     * without orders, user 2026-11-20). Untaxed amounts in company currency;
     * a credit note counts negative. Invoice rows take a negative id so the
     * two sources never share a row key.
     *
     * Each part reads through its own company and ownership scopes. The outer
     * query is named `sales_order_lines` so OrderLine's product relation and
     * Filament's qualified columns resolve, and drops the model's scopes,
     * which the parts have already applied.
     */
    public static function rowsQuery(): Builder
    {
        $orderLines = OrderLine::query()
            ->whereNotNull('sales_order_lines.product_id')
            ->whereHas('order', fn (Builder $order): Builder => $order->where('state', OrderState::SALE->value))
            ->join('sales_orders as line_orders', 'line_orders.id', '=', 'sales_order_lines.order_id')
            ->leftJoin('products_products', 'products_products.id', '=', 'sales_order_lines.product_id')
            ->leftJoin('products_categories', 'products_categories.id', '=', 'products_products.category_id')
            ->leftJoin('partners_partners', 'partners_partners.id', '=', 'line_orders.partner_id')
            ->leftJoin('countries', 'countries.id', '=', 'partners_partners.country_id')
            ->toBase()
            ->selectRaw('sales_order_lines.id as id, sales_order_lines.product_id as product_id, '
                .'products_products.name as product_name, products_products.reference as sku, products_categories.name as category_name, '
                .'line_orders.name as document, line_orders.date_order as date, '
                ."to_char(line_orders.date_order, 'YYYY-MM') as month, "
                .'partners_partners.name as customer, countries.name as country, '
                .'sales_order_lines.product_uom_qty as quantity, '
                .'sales_order_lines.price_subtotal / COALESCE(NULLIF(line_orders.currency_rate, 0), 1) as untaxed');

        // Lines without a product (R-5) are listed once, under "No product",
        // from their invoice whether or not an order goes with it (soldLines()).
        $invoiceLines = DirectInvoices::soldLines(DirectInvoices::postedInvoices())
            ->leftJoin('products_products', 'products_products.id', '=', 'accounts_account_move_lines.product_id')
            ->leftJoin('products_categories', 'products_categories.id', '=', 'products_products.category_id')
            ->leftJoin('partners_partners', 'partners_partners.id', '=', 'direct_moves.partner_id')
            ->leftJoin('countries', 'countries.id', '=', 'partners_partners.country_id')
            ->toBase()
            ->selectRaw('-accounts_account_move_lines.id as id, accounts_account_move_lines.product_id as product_id, '
                .'COALESCE(products_products.name, ?) as product_name, products_products.reference as sku, products_categories.name as category_name, '
                .'direct_moves.name as document, CAST(direct_moves.invoice_date AS timestamp) as date, '
                ."to_char(direct_moves.invoice_date, 'YYYY-MM') as month, "
                .'partners_partners.name as customer, countries.name as country, '
                .DirectInvoices::LINE_QUANTITY_SQL.' as quantity, '
                .DirectInvoices::lineAmountSql('price_subtotal').' as untaxed', [__('sales::filament/clusters/reporting.by-product.columns.none')]);

        return OrderLine::query()
            ->withoutGlobalScopes()
            ->fromSub($orderLines->unionAll($invoiceLines), 'sales_order_lines')
            ->select('sales_order_lines.*');
    }
}
