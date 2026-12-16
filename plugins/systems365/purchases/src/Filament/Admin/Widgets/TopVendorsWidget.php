<?php

namespace Systems365\Purchase\Filament\Admin\Widgets;

use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource;
use Systems365\Purchase\Filament\Admin\Widgets\Concerns\GuardsPurchaseDashboardWidget;
use Systems365\Purchase\Filament\Admin\Widgets\Concerns\HasPurchaseDashboardFilters;
use Systems365\Support\Filament\Concerns\HasDashboardEmptyState;
use Systems365\Support\Filament\DashboardCurrency;

class TopVendorsWidget extends BaseWidget
{
    // DB-4 layout on the Overview's six-column grid (2026-11-23).
    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 3];

    use GuardsPurchaseDashboardWidget, HasDashboardEmptyState, HasPurchaseDashboardFilters;

    protected static ?int $sort = 7;

    protected static bool $isLazy = true;

    public function table(Table $table): Table
    {
        return $table
            ->defaultKeySort(false)
            ->recordClasses('dashboard-table-row')
            // "View all" opens the whole list (DB-9).
            ->headerActions($this->viewAllActions(VendorResource::canViewAny() ? VendorResource::getUrl('index') : null))
            // Id 0 is orders with no vendor: nothing to open.
            ->recordUrl(fn ($record): ?string => $record->id && VendorResource::canAccess()
                ? VendorResource::getUrl('view', ['record' => $record->id])
                : null);
    }

    protected function getTableHeading(): string|Htmlable|null
    {
        return __('purchases::filament/admin/widgets/purchase-dashboard.top-vendors.heading');
    }

    protected function isTablePaginationEnabled(): bool
    {
        return false;
    }

    protected function getTableQuery(): Builder
    {
        return $this->rankingQuery(5);
    }

    /**
     * The ranking this table shows, for any period and length, with no
     * other page filters. Deka AI's top 10 answers read it (assistant
     * Rankings), so they never keep a ranking rule of their own.
     */
    public static function rankedOver(Carbon $start, Carbon $end, int $limit = 10): Collection
    {
        $widget = new static;
        $widget->pageFilters = ['start_date' => $start->toDateString(), 'end_date' => $end->toDateString()];

        return $widget->rankingQuery($limit)->get();
    }

    protected function rankingQuery(int $limit): Builder
    {
        // Spend only: a quote or a cancelled order is not money spent (DB-2).
        $query = $this->confirmedPurchaseOrders()
            ->leftJoin('partners_partners', 'partners_partners.id', '=', 'purchases_orders.partner_id');

        DashboardCurrency::joinCompany($query, 'purchases_orders');

        $amount = DashboardCurrency::storedCompanyAmountSql('purchases_orders', 'total_cc_amount');

        return $query
            ->groupBy('partners_partners.id', 'partners_partners.name')
            ->selectRaw('COALESCE(partners_partners.id, 0) as id')
            ->addSelect('partners_partners.name as name')
            ->selectRaw('COUNT(purchases_orders.id) as orders_count')
            ->selectRaw("SUM({$amount}) as total_spent")
            ->havingRaw("SUM({$amount}) > 0")
            ->orderByDesc('total_spent')
            ->limit($limit);
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('name')
                ->label(__('purchases::filament/admin/widgets/purchase-dashboard.top-vendors.columns.vendor'))
                ->weight(FontWeight::Bold)
                ->color('primary')
                ->placeholder(__('purchases::filament/admin/widgets/purchase-dashboard.unknown')),
            Tables\Columns\TextColumn::make('orders_count')
                ->label(__('purchases::filament/admin/widgets/purchase-dashboard.top-vendors.columns.orders'))
                ->numeric()
                ->alignEnd(),
            Tables\Columns\TextColumn::make('total_spent')
                ->label(__('purchases::filament/admin/widgets/purchase-dashboard.top-vendors.columns.amount'))
                ->formatStateUsing(fn ($state): string => DashboardCurrency::displayMoney((float) ($state ?? 0), $this->dashboardFilters()))
                ->weight(FontWeight::Bold)
                ->alignEnd(),
        ];
    }
}
