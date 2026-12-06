<?php

namespace Systems365\Purchase\Filament\Admin\Widgets;

use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource;
use Systems365\Purchase\Filament\Admin\Widgets\Concerns\GuardsPurchaseDashboardWidget;
use Systems365\Purchase\Filament\Admin\Widgets\Concerns\HasPurchaseDashboardFilters;
use Systems365\Purchase\Models\PurchaseOrder;
use Systems365\Support\Filament\Concerns\HasDashboardEmptyState;

class TopOrdersWidget extends BaseWidget
{
    // DB-4 layout on the Overview's six-column grid (2026-11-23).
    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 3];

    use GuardsPurchaseDashboardWidget, HasDashboardEmptyState, HasPurchaseDashboardFilters;

    protected static ?int $sort = 4;

    protected static bool $isLazy = true;

    public function table(Table $table): Table
    {
        return $table
            ->defaultKeySort(false)
            ->recordClasses('dashboard-table-row')
            // "View all" opens the whole list (DB-9).
            ->headerActions($this->viewAllActions(PurchaseOrderResource::canViewAny() ? PurchaseOrderResource::getUrl('index') : null))
            ->recordUrl(fn ($record): ?string => PurchaseOrderResource::canAccess()
                ? PurchaseOrderResource::getUrl('view', ['record' => $record->id])
                : null);
    }

    protected function getTableHeading(): string|Htmlable|null
    {
        return __('purchases::filament/admin/widgets/purchase-dashboard.top-orders.heading');
    }

    protected function isTablePaginationEnabled(): bool
    {
        return false;
    }

    protected function getTableQuery(): Builder
    {
        // Orders, not quotes (they have Top RFQs) or cancelled ones (DB-2).
        return $this->confirmedPurchaseOrders()
            ->with(['partner', 'currency'])
            ->where('total_amount', '>', 0)
            ->orderByDesc('total_amount')
            ->limit(5);
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('name')
                ->label(__('purchases::filament/admin/widgets/purchase-dashboard.top-orders.columns.reference'))
                ->weight(FontWeight::Bold)
                ->color('primary')
                ->description(fn ($record): string => $record->partner?->name ?: '—'),
            Tables\Columns\TextColumn::make('receipt_status')
                ->label(__('purchases::filament/admin/widgets/purchase-dashboard.receipt-status'))
                ->badge()
                ->placeholder('-'),
            Tables\Columns\TextColumn::make('invoice_status')
                ->label(__('purchases::filament/admin/widgets/purchase-dashboard.top-orders.columns.billing-status'))
                ->badge()
                ->placeholder('-'),
            Tables\Columns\TextColumn::make('total_amount')
                ->label(__('purchases::filament/admin/widgets/purchase-dashboard.top-orders.columns.amount'))
                ->money(fn (PurchaseOrder $record) => $record->currency?->name ?? $this->dashboardCurrency())
                ->weight(FontWeight::Bold)
                ->alignEnd(),
        ];
    }
}
