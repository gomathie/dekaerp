<?php

namespace Systems365\Sale\Filament\Clusters\Reporting\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Models\Product as InventoryProduct;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Product\Models\Product;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Filament\Clusters\Reporting;
use Systems365\Sale\Filament\Exports\SalesByProductExporter;
use Systems365\Sale\Models\OrderLine;
use Systems365\Sale\Models\ProductForecast;
use Systems365\Sale\Support\DirectInvoices;
use Systems365\Support\Filament\Actions\ExportTablePdfAction;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Filament\Concerns\ShowsReportOnDemand;
use Systems365\Support\Filament\Tables\PeriodFilter;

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
    use ChecksPagePermission, HasPageShield, InteractsWithTable, ShowsReportOnDemand;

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

    protected function getHeaderActions(): array
    {
        $lang = 'sales::filament/clusters/reporting.by-product.forecast';

        return [
            Action::make('setForecast')
                ->label(__($lang.'.action'))
                ->icon('heroicon-o-pencil-square')
                ->color('gray')
                // The page's own rule again: a Livewire request can name the
                // action directly.
                ->authorize(fn (): bool => static::canAccess() && filled(current_company_id()))
                ->modalHeading(__($lang.'.action'))
                ->schema([
                    Select::make('product_id')
                        ->label(__($lang.'.product'))
                        ->searchable()
                        ->required()
                        ->getSearchResultsUsing(fn (string $search): array => static::forecastProducts()
                            ->where(fn (Builder $query): Builder => $query
                                ->where('name', 'ilike', '%'.$search.'%')
                                ->orWhere('reference', 'ilike', '%'.$search.'%'))
                            ->limit(50)
                            ->pluck('name', 'id')
                            ->all())
                        ->getOptionLabelUsing(fn ($value): ?string => static::forecastProducts()->whereKey($value)->value('name'))
                        ->live()
                        ->afterStateUpdated(fn (Get $get, Set $set) => $set('quantity', static::forecastStartingQuantity($get('product_id'), $get('month')))),
                    Select::make('month')
                        ->label(__($lang.'.month'))
                        ->required()
                        ->options(fn (): array => collect(range(0, 6))
                            ->mapWithKeys(fn (int $offset): array => [
                                ($month = now()->startOfMonth()->addMonths($offset))->toDateString() => $month->translatedFormat('F Y'),
                            ])
                            ->all())
                        ->default(now()->startOfMonth()->addMonth()->toDateString())
                        ->live()
                        ->afterStateUpdated(fn (Get $get, Set $set) => $set('quantity', static::forecastStartingQuantity($get('product_id'), $get('month')))),
                    TextInput::make('quantity')
                        ->label(__($lang.'.quantity'))
                        ->numeric()
                        ->minValue(0)
                        ->required()
                        ->helperText(fn (Get $get): ?string => filled($get('product_id'))
                            ? __($lang.'.suggestion', ['quantity' => number_format((float) (static::suggestedForecasts([(int) $get('product_id')])->first() ?? 0))])
                            : null),
                ])
                ->action(function (array $data): void {
                    static::saveForecast((int) $data['product_id'], (string) $data['month'], (float) $data['quantity']);

                    Notification::make()->success()->title(__('sales::filament/clusters/reporting.by-product.forecast.saved'))->send();
                }),
            // User, 2026-12-15 ("for simplicity's sake ... turned on once for
            // all products so all can be projected"): one click projects every
            // product instead of one dialog per product.
            Action::make('forecastAll')
                ->label(__($lang.'.all.action'))
                ->icon('heroicon-o-sparkles')
                ->color('gray')
                ->authorize(fn (): bool => static::canAccess() && filled(current_company_id()))
                ->modalHeading(__($lang.'.all.action'))
                ->modalDescription(__($lang.'.all.description'))
                ->schema([
                    Select::make('month')
                        ->label(__($lang.'.month'))
                        ->required()
                        ->options(fn (): array => collect(range(0, 6))
                            ->mapWithKeys(fn (int $offset): array => [
                                ($month = now()->startOfMonth()->addMonths($offset))->toDateString() => $month->translatedFormat('F Y'),
                            ])
                            ->all())
                        ->default(now()->startOfMonth()->addMonth()->toDateString()),
                ])
                ->action(function (array $data) use ($lang): void {
                    ['set' => $set, 'kept' => $kept] = static::forecastAllProducts((string) $data['month']);

                    Notification::make()->success()
                        ->title(__($lang.'.all.done', ['count' => $set]))
                        ->body($kept > 0 ? __($lang.'.all.kept', ['count' => $kept]) : null)
                        ->send();
                }),
        ];
    }

    /**
     * Forecast all products: every product sold in the last three full months
     * gets its suggested figure for the month, through saveForecast() (same
     * company re-read and month check). A figure already saved for that month
     * is kept, never overwritten: it may be one the person typed. Products
     * with no recent sales get nothing, so none is projected at zero.
     *
     * @return array{set: int, kept: int}
     */
    public static function forecastAllProducts(string $month): array
    {
        $monthStart = Carbon::parse($month)->startOfMonth();

        $suggested = static::suggestedForecasts(null)->filter(fn (float $quantity): bool => $quantity > 0);

        // Read through Product's company scope: only this company's own and
        // shared products, whatever the sales rows hold.
        $productIds = static::forecastProducts()->whereIn('id', $suggested->keys()->all())->pluck('id')->all();

        $existing = ProductForecast::query()
            ->where('company_id', current_company_id())
            ->whereIn('product_id', $productIds)
            ->whereDate('month', $monthStart->toDateString())
            ->pluck('product_id')
            ->all();

        $set = 0;

        DB::transaction(function () use ($productIds, $existing, $suggested, $monthStart, &$set): void {
            foreach ($productIds as $productId) {
                if (in_array($productId, $existing)) {
                    continue;
                }

                static::saveForecast((int) $productId, $monthStart->toDateString(), (float) $suggested[$productId]);
                $set++;
            }
        });

        return ['set' => $set, 'kept' => count($existing)];
    }

    /**
     * What the dialog's quantity starts at: the forecast already saved for
     * that product and month, otherwise the suggestion, so keeping the
     * suggestion is one click and typing over it is the other choice.
     */
    public static function forecastStartingQuantity(mixed $productId, mixed $month): ?float
    {
        if (blank($productId) || blank($month)) {
            return null;
        }

        $saved = ProductForecast::query()
            ->where('company_id', current_company_id())
            ->where('product_id', (int) $productId)
            ->whereDate('month', Carbon::parse($month)->startOfMonth()->toDateString())
            ->value('quantity');

        return $saved !== null ? (float) $saved : (float) (static::suggestedForecasts([(int) $productId])->first() ?? 0);
    }

    /** Products this company may forecast: its own and shared ones, through Product's company scope. */
    protected static function forecastProducts(): Builder
    {
        return Product::query()->whereNull('parent_id');
    }

    /**
     * One figure per company, product and month; saving again replaces it.
     * The product is re-read through its company scope, and the month must
     * be one the form offers, whatever the request says.
     */
    public static function saveForecast(int $productId, string $month, float $quantity): ProductForecast
    {
        $product = static::forecastProducts()->findOrFail($productId);
        $month = Carbon::parse($month)->startOfMonth();

        if ($month->lt(now()->startOfMonth()) || $month->gt(now()->startOfMonth()->addMonths(6)) || $quantity < 0) {
            throw ValidationException::withMessages(['month' => __('sales::filament/clusters/reporting.by-product.forecast.invalid')]);
        }

        $forecast = ProductForecast::query()
            ->where('company_id', current_company_id())
            ->where('product_id', $product->getKey())
            ->whereDate('month', $month->toDateString())
            ->first() ?? new ProductForecast(['product_id' => $product->getKey(), 'month' => $month->toDateString()]);

        $forecast->quantity = $quantity;
        $forecast->creator_id ??= auth()->id();
        $forecast->save();

        return $forecast;
    }

    public function table(Table $table): Table
    {
        $lang = 'sales::filament/clusters/reporting.by-product';

        return $this->onDemand($table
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
                // Gross margin (I1 reports, 2026-12-02): cost from the
                // deliveries' booked cost, else the product's cost price
                // (rowsQuery()). A row without a cost shows "—" and is left
                // out of the margin totals rather than counted as pure profit.
                TextColumn::make('cost')
                    ->label(__($lang.'.columns.cost'))
                    ->numeric(2)
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable()
                    ->summarize(Summarizer::make()->label(__($lang.'.sum'))->numeric(2)
                        ->using(fn (QueryBuilder $query): float => (float) $query->sum('cost'))),
                TextColumn::make('gross_margin')
                    ->label(__($lang.'.columns.gross-margin'))
                    ->state(fn ($record): ?float => static::marginOf($record->untaxed, $record->cost))
                    ->numeric(2)
                    ->placeholder('—')
                    ->toggleable()
                    ->summarize(Summarizer::make()->label(__($lang.'.sum'))->numeric(2)
                        ->using(fn (QueryBuilder $query): float => (float) (clone $query)->whereNotNull('cost')->sum('untaxed')
                            - (float) (clone $query)->whereNotNull('cost')->sum('cost'))),
                TextColumn::make('margin_percent')
                    ->label(__($lang.'.columns.margin-percent'))
                    ->state(fn ($record): ?float => static::marginPercentOf($record->untaxed, $record->cost))
                    ->numeric(1)
                    ->suffix('%')
                    ->placeholder('—')
                    ->toggleable()
                    ->summarize(Summarizer::make()->label(__($lang.'.average'))->numeric(1)->suffix('%')
                        ->using(fn (QueryBuilder $query): ?float => static::marginPercentOf(
                            (clone $query)->whereNotNull('cost')->sum('untaxed'),
                            (clone $query)->whereNotNull('cost')->sum('cost'),
                        ))),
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
                PeriodFilter::make('sales_order_lines.date'),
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
            ->paginated([25, 50, 100]));
    }

    /**
     * TRACE365 sales sheet (2026-12-01): for each product in the filtered
     * rows, how many were sold, how many are in stock now, the suggested
     * forecast for next month (suggestedForecasts()) and the company's own
     * forecast for next month, if one was set. Sold follows the screen's
     * filters; the suggestion does not, so it stays the same whatever period
     * is on screen. Stock is read only when Inventory is installed and only
     * for stocked products. Capped at 50 products, the most sold first.
     *
     * @return list<array{product: string, sold: float, on_hand: ?float, suggested: float, forecast: ?float}>
     */
    public function stockSummary(): array
    {
        // Runs with the report (ShowsReportOnDemand), not on opening the page.
        if (! $this->reportShown) {
            return [];
        }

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

        $suggested = static::suggestedForecasts($productIds);

        $nextMonth = now()->startOfMonth()->addMonth()->toDateString();

        $forecasts = ProductForecast::query()
            ->where('company_id', current_company_id())
            ->whereIn('product_id', $productIds)
            ->whereDate('month', $nextMonth)
            ->pluck('quantity', 'product_id');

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
            'product'   => (string) $row->product_name,
            'sold'      => (float) $row->quantity,
            'on_hand'   => in_array($row->product_id, $stockedIds) ? (float) ($onHand[$row->product_id] ?? 0) : null,
            'suggested' => (float) ($suggested[$row->product_id] ?? 0),
            'forecast'  => isset($forecasts[$row->product_id]) ? (float) $forecasts[$row->product_id] : null,
        ])->values()->all();
    }

    /**
     * The suggested forecast for next month (user, 2026-12-01: "calculate
     * the suggested forecast so they decide to use it or add their own"):
     * the average sold per month over the last three full months, rounded up
     * to whole units. Read through the report's own rows, so it counts sales
     * exactly as the report does, whatever period the screen shows.
     *
     * Null asks for every product sold in those three months (Forecast all
     * products), so the bulk action uses this same rule, not a copy.
     *
     * @param  list<int>|null  $productIds
     * @return Collection<int, float>
     */
    public static function suggestedForecasts(?array $productIds): Collection
    {
        if ($productIds === []) {
            return collect();
        }

        return OrderLine::query()
            ->withoutGlobalScopes()
            ->fromSub(static::rowsQuery()->reorder(), 'recent_rows')
            ->toBase()
            ->whereNotNull('product_id')
            ->when($productIds !== null, fn ($query) => $query->whereIn('product_id', $productIds))
            ->where('date', '>=', now()->startOfMonth()->subMonths(3))
            ->where('date', '<', now()->startOfMonth())
            ->selectRaw('product_id, SUM(quantity) / 3 as average')
            ->groupBy('product_id')
            ->pluck('average', 'product_id')
            ->map(fn ($average): float => (float) max(0, ceil(round((float) $average, 4))));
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
                ['label' => __($lang.'.suggested'), 'end' => true],
                ['label' => __($lang.'.forecast'), 'end' => true],
            ],
            'rows' => array_map(fn (array $row): array => ['kind' => 'row', 'cells' => [
                $row['product'],
                number_format($row['sold'], 2),
                $row['on_hand'] === null ? '—' : number_format($row['on_hand'], 2),
                number_format($row['suggested']),
                $row['forecast'] === null ? '—' : number_format($row['forecast'], 2),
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
                .'sales_order_lines.price_subtotal / COALESCE(NULLIF(line_orders.currency_rate, 0), 1) as untaxed, '
                .'sales_order_lines.product_uom_qty * COALESCE('.static::deliveredUnitCostSql().', products_products.cost) as cost');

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
                .DirectInvoices::lineAmountSql('price_subtotal').' as untaxed, '
                // No delivery goes with these lines: the product's cost
                // price. A line without a product has no cost (null).
                .DirectInvoices::LINE_QUANTITY_SQL.' * products_products.cost as cost', [__('sales::filament/clusters/reporting.by-product.columns.none')]);

        return OrderLine::query()
            ->withoutGlobalScopes()
            ->fromSub($orderLines->unionAll($invoiceLines), 'sales_order_lines')
            ->select('sales_order_lines.*');
    }

    /** Sales less cost, or null when the cost is unknown. */
    public static function marginOf(mixed $untaxed, mixed $cost): ?float
    {
        return $cost === null ? null : round((float) $untaxed - (float) $cost, 2);
    }

    /** Margin as a share of sales, or null when either is missing or sales are zero. */
    public static function marginPercentOf(mixed $untaxed, mixed $cost): ?float
    {
        if ($cost === null || (float) $untaxed == 0.0) {
            return null;
        }

        return round(((float) $untaxed - (float) $cost) / (float) $untaxed * 100, 1);
    }

    /**
     * Gross margin (I1 reports, 2026-12-02): the unit cost an order line's
     * deliveries were booked at, from the valuation layers of the order's own
     * company (perpetual companies), net of customer returns. Null when
     * nothing was valued (periodic companies, sales before the switch,
     * Inventory not installed); the caller then uses the product's cost
     * price. Applied to the ordered quantity, so a part-delivered line is
     * costed at what its deliveries cost so far.
     */
    protected static function deliveredUnitCostSql(): string
    {
        if (! Schema::hasTable('inventories_valuation_layers') || ! Schema::hasColumn('inventories_moves', 'sale_order_line_id')) {
            return 'NULL';
        }

        return '(SELECT SUM(-sale_layers.value) / NULLIF(SUM(-sale_layers.quantity), 0) '
            .'FROM inventories_valuation_layers sale_layers '
            .'JOIN inventories_moves sale_moves ON sale_moves.id = sale_layers.move_id '
            .'WHERE sale_moves.sale_order_line_id = sales_order_lines.id '
            .'AND sale_layers.company_id = line_orders.company_id '
            ."AND sale_layers.kind IN ('delivery', 'return_in'))";
    }
}
