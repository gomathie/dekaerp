<?php

namespace Systems365\Purchase\Filament\Admin\Widgets;

use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource;
use Systems365\Purchase\Filament\Admin\Widgets\Concerns\GuardsPurchaseDashboardWidget;
use Systems365\Purchase\Filament\Admin\Widgets\Concerns\HasPurchaseDashboardFilters;
use Systems365\Support\Filament\Concerns\HasDashboardEmptyState;
use Systems365\Support\Filament\DashboardCurrency;

class TopPurchasedProductsWidget extends BaseWidget
{
    // DB-4 layout on the Overview's six-column grid (2026-11-23).
    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 3];

    use GuardsPurchaseDashboardWidget, HasDashboardEmptyState, HasPurchaseDashboardFilters;

    protected const BAR_COLOR = 'var(--primary-500)';

    protected const TRACK_COLOR = 'color-mix(in srgb, var(--gray-500) 22%, transparent)';

    protected static ?int $sort = 6;

    protected static bool $isLazy = true;

    protected ?float $peak = null;

    public function table(Table $table): Table
    {
        return $table
            ->defaultKeySort(false)
            ->recordClasses('dashboard-table-row')
            // "View all" opens the whole list (DB-9).
            ->headerActions($this->viewAllActions(ProductResource::canViewAny() ? ProductResource::getUrl('index') : null))
            ->recordUrl(fn ($record): ?string => $record->id && ProductResource::canAccess()
                ? ProductResource::getUrl('view', ['record' => $record->id])
                : null);
    }

    protected function getTableHeading(): string|Htmlable|null
    {
        return __('purchases::filament/admin/widgets/purchase-dashboard.top-products.heading');
    }

    protected function isTablePaginationEnabled(): bool
    {
        return false;
    }

    protected function getTableQuery(): Builder
    {
        // Bought only: lines of quotes or cancelled orders were not purchased (DB-2).
        $query = $this->confirmedPurchaseLines()
            ->leftJoin('products_products', 'products_products.id', '=', 'purchases_order_lines.product_id')
            ->leftJoin('purchases_orders', 'purchases_orders.id', '=', 'purchases_order_lines.order_id');

        DashboardCurrency::joinCompany($query, 'purchases_orders');

        $value = 'SUM('.DashboardCurrency::companyAmountSql('purchases_orders', 'price_total', 'currency_rate', 'purchases_order_lines').')';

        return $query
            ->groupBy('products_products.id', 'products_products.name')
            ->selectRaw('COALESCE(products_products.id, 0) as id')
            ->addSelect('products_products.name as name')
            ->selectRaw('SUM(purchases_order_lines.product_qty) as total_quantity')
            ->selectRaw("{$value} as total_value")
            ->havingRaw("{$value} > 0")
            ->orderByDesc('total_value')
            ->limit(5);
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('name')
                ->label(__('purchases::filament/admin/widgets/purchase-dashboard.top-products.columns.name'))
                ->placeholder(__('purchases::filament/admin/widgets/purchase-dashboard.unknown'))
                ->wrap(),
            Tables\Columns\TextColumn::make('share')
                ->label(__('purchases::filament/admin/widgets/purchase-dashboard.share'))
                ->state(fn ($record): string => $this->shareBar((float) $record->total_value))
                ->html(),
            Tables\Columns\TextColumn::make('total_quantity')
                ->label(__('purchases::filament/admin/widgets/purchase-dashboard.top-products.columns.quantity'))
                ->numeric()
                ->alignEnd(),
            Tables\Columns\TextColumn::make('total_value')
                ->label(__('purchases::filament/admin/widgets/purchase-dashboard.top-products.columns.value'))
                ->formatStateUsing(fn ($state): string => DashboardCurrency::displayMoney((float) ($state ?? 0), $this->dashboardFilters()))
                ->alignEnd(),
        ];
    }

    protected function shareBar(float $value): string
    {
        $this->peak ??= (float) ($this->getTableQuery()->get()->max('total_value') ?? 0);

        $width = $this->peak > 0 ? max(2, min(100, (int) round($value / $this->peak * 100))) : 0;

        return '<span style="display:block;width:100%;height:6px;border-radius:3px;background:'.self::TRACK_COLOR.'">'
            .'<span style="display:block;width:'.$width.'%;height:6px;border-radius:3px;background:'.self::BAR_COLOR.'"></span>'
            .'</span>';
    }
}
