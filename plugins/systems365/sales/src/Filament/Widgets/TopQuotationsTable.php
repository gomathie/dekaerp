<?php

namespace Systems365\Sale\Filament\Widgets;

use BackedEnum;
use Filament\Support\Enums\FontWeight;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource;
use Systems365\Sale\Filament\Widgets\Concerns\GuardsSaleDashboardWidget;
use Systems365\Sale\Filament\Widgets\Concerns\HasSaleDashboardFilters;
use Systems365\Support\Filament\Concerns\HasDashboardEmptyState;
use Systems365\Support\Filament\DashboardCurrency;

class TopQuotationsTable extends TableWidget
{
    // DB-4 layout on the Overview's six-column grid (2026-11-23).
    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 3];

    use GuardsSaleDashboardWidget, HasSaleDashboardFilters;
    use HasDashboardEmptyState;

    protected static ?int $sort = 8;

    protected static bool $isLazy = true;

    public function table(Table $table): Table
    {
        // DB-3 (2026-11-22): an empty list offers the one next step.
        return $this->withDashboardEmptyState($table, 'quotation', QuotationResource::canCreate() ? QuotationResource::getUrl('create') : null)
            ->defaultKeySort(false)
            ->recordClasses('dashboard-table-row')
            // "View all" opens the whole list (DB-9).
            ->headerActions($this->viewAllActions(QuotationResource::canViewAny() ? QuotationResource::getUrl('index') : null))
            ->recordUrl(fn ($record): ?string => QuotationResource::canAccess()
                ? QuotationResource::getUrl('view', ['record' => $record->id])
                : null);
    }

    protected function getTableHeading(): string|Htmlable|null
    {
        return __('sales::filament/widgets/sales-dashboard.top-quotations.heading');
    }

    protected function isTablePaginationEnabled(): bool
    {
        return false;
    }

    protected function getTableQuery(): Builder
    {
        // Why: the company join below would otherwise select `*`, so the
        // company's id, name and currency_id overwrote each quotation's own
        // and a bare "id" was ambiguous on PostgreSQL.
        $query = $this->quotations()
            ->select('sales_orders.*')
            ->with(['partner', 'currency'])
            ->where('amount_total', '>', 0);

        DashboardCurrency::joinCompany($query, 'sales_orders');

        // A missing rate has no company-currency ranking, so such quotations
        // stay after rows with a usable value instead of being treated 1:1.
        return $query
            ->orderByRaw(DashboardCurrency::companyAmountSql('sales_orders', 'amount_total').' DESC NULLS LAST')
            ->limit(5);
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('name')
                ->label(__('sales::filament/widgets/sales-dashboard.top-quotations.columns.reference'))
                ->weight(FontWeight::Bold)
                ->color('primary')
                ->description(fn ($record): string => $record->partner?->name ?: '—'),
            Tables\Columns\TextColumn::make('state')
                ->label(__('sales::filament/widgets/sales-dashboard.status'))
                ->badge()
                ->formatStateUsing(fn ($state) => $state instanceof BackedEnum ? $state->getLabel() : $state)
                ->color(fn ($state): string => match ($state instanceof BackedEnum ? $state->value : $state) {
                    'sale'   => 'success',
                    'sent'   => 'info',
                    'cancel' => 'danger',
                    default  => 'gray',
                }),
            Tables\Columns\TextColumn::make('invoice_status')
                ->label(__('sales::filament/widgets/sales-dashboard.billing'))
                ->badge()
                ->formatStateUsing(fn ($state) => $state instanceof BackedEnum ? $state->getLabel() : $state)
                ->color(fn ($state): string => match ($state instanceof BackedEnum ? $state->value : $state) {
                    'invoiced'   => 'success',
                    'to_invoice' => 'warning',
                    default      => 'gray',
                }),
            Tables\Columns\TextColumn::make('amount_total')
                ->label(__('sales::filament/widgets/sales-dashboard.top-quotations.columns.amount'))
                ->money(fn ($record) => $record->currency?->name)
                ->weight(FontWeight::Bold)
                ->alignEnd(),
        ];
    }
}
