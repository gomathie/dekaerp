<?php

namespace Systems365\Purchase\Filament\Admin\Widgets;

use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource as RfqResource;
use Systems365\Purchase\Filament\Admin\Widgets\Concerns\GuardsPurchaseDashboardWidget;
use Systems365\Purchase\Filament\Admin\Widgets\Concerns\HasPurchaseDashboardFilters;
use Systems365\Purchase\Models\PurchaseOrder;
use Systems365\Support\Filament\Concerns\HasDashboardEmptyState;

class TopRfqsWidget extends BaseWidget
{
    // DB-4 layout on the Overview's six-column grid (2026-11-23).
    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 3];

    use GuardsPurchaseDashboardWidget, HasPurchaseDashboardFilters;
    use HasDashboardEmptyState;

    protected static ?int $sort = 5;

    protected static bool $isLazy = true;

    public function table(Table $table): Table
    {
        // DB-3 (2026-11-22): an empty list offers the one next step.
        return $this->withDashboardEmptyState($table, 'rfq', RfqResource::canCreate() ? RfqResource::getUrl('create') : null)
            ->defaultKeySort(false)
            ->recordClasses('dashboard-table-row')
            // "View all" opens the whole list (DB-9).
            ->headerActions($this->viewAllActions(RfqResource::canViewAny() ? RfqResource::getUrl('index') : null))
            ->recordUrl(fn ($record): ?string => PurchaseOrderResource::canAccess()
                ? PurchaseOrderResource::getUrl('view', ['record' => $record->id])
                : null);
    }

    protected function getTableHeading(): string|Htmlable|null
    {
        return __('purchases::filament/admin/widgets/purchase-dashboard.top-rfqs.heading');
    }

    protected function isTablePaginationEnabled(): bool
    {
        return false;
    }

    protected function getTableQuery(): Builder
    {
        $query = $this->purchaseOrders();

        return $query
            ->with(['partner', 'currency'])
            ->whereIn($query->qualifyColumn('state'), [OrderState::DRAFT->value, OrderState::SENT->value])
            ->where('total_amount', '>', 0)
            ->orderByDesc('total_amount')
            ->limit(5);
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('name')
                ->label(__('purchases::filament/admin/widgets/purchase-dashboard.top-rfqs.columns.reference'))
                ->weight(FontWeight::Bold)
                ->color('primary')
                ->description(fn ($record): string => $record->partner?->name ?: '—'),
            Tables\Columns\TextColumn::make('state')
                ->label(__('purchases::filament/admin/widgets/purchase-dashboard.top-rfqs.columns.status'))
                ->badge(),
            Tables\Columns\TextColumn::make('total_amount')
                ->label(__('purchases::filament/admin/widgets/purchase-dashboard.top-rfqs.columns.amount'))
                ->money(fn (PurchaseOrder $record) => $record->currency?->name ?? $this->dashboardCurrency())
                ->weight(FontWeight::Bold)
                ->alignEnd(),
        ];
    }
}
