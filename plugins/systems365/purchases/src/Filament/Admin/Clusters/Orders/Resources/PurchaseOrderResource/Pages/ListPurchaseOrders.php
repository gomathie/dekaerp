<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource\Pages;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Systems365\Purchase\Enums\OrderInvoiceStatus;
use Systems365\Purchase\Enums\OrderReceiptStatus;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Pages\ListOrders;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource;
use Systems365\Purchase\Filament\Admin\Widgets\PurchaseStatsWidget;
use Systems365\Support\Filament\DashboardAccess;
use Systems365\TableViews\Filament\Components\PresetView;

class ListPurchaseOrders extends ListOrders
{
    protected static string $resource = PurchaseOrderResource::class;

    /**
     * This month's purchase figures above the list (plan #9 R-9, TRACE365's
     * reference screens). It is the Purchases dashboard's own widget and
     * queries, so the list and the dashboard cannot disagree, and its guard
     * (widget permission, module, "See dashboard") decides who sees it.
     *
     * The money-figures switch is checked here because the widget's guard
     * does not: only the dashboard pages read it, so without this line a
     * user with money figures off saw the month's purchase value here.
     */
    public function getHeaderWidgets(): array
    {
        if (! DashboardAccess::mayViewMoney()) {
            return [];
        }

        return [
            PurchaseStatsWidget::make([
                'pageFilters'   => ['start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->toDateString()],
                'periodHeading' => __('purchases::filament/admin/widgets/purchase-dashboard.stats.this-month'),
            ]),
        ];
    }

    /**
     * Every order is in this one list, drafts included (TRACE365, user
     * 2026-11-30); the tabs split it by where the order stands. "All" opens
     * first, so a new draft and last month's confirmed orders are both in
     * front of the person who made them.
     */
    public function getPresetTableViews(): array
    {
        return [
            'all' => PresetView::make(__('purchases::filament/admin/clusters/orders/resources/purchase-order/pages/list-purchase-orders.tabs.all'))
                ->icon('heroicon-o-queue-list')
                ->favorite()
                ->setAsDefault(),

            'draft' => PresetView::make(__('purchases::filament/admin/clusters/orders/resources/purchase-order/pages/list-purchase-orders.tabs.draft'))
                ->icon('heroicon-o-pencil-square')
                ->favorite()
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('state', [OrderState::DRAFT, OrderState::SENT, OrderState::TO_APPROVE])),

            'confirmed' => PresetView::make(__('purchases::filament/admin/clusters/orders/resources/purchase-order/pages/list-purchase-orders.tabs.confirmed'))
                ->icon('heroicon-o-document-check')
                ->favorite()
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('state', [OrderState::PURCHASE, OrderState::DONE])),

            'to-receive' => PresetView::make(__('purchases::filament/admin/clusters/orders/resources/purchase-order/pages/list-purchase-orders.tabs.to-receive'))
                ->icon('heroicon-o-truck')
                ->favorite()
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->whereIn('state', [OrderState::PURCHASE, OrderState::DONE])
                    ->whereIn('receipt_status', [OrderReceiptStatus::PENDING, OrderReceiptStatus::PARTIAL])),

            'to-bill' => PresetView::make(__('purchases::filament/admin/clusters/orders/resources/purchase-order/pages/list-purchase-orders.tabs.to-bill'))
                ->icon('heroicon-o-banknotes')
                ->favorite()
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->whereIn('state', [OrderState::PURCHASE, OrderState::DONE])
                    ->where('invoice_status', OrderInvoiceStatus::TO_INVOICED)),

            'my_orders' => PresetView::make(__('purchases::filament/admin/clusters/orders/resources/purchase-order/pages/list-purchase-orders.tabs.my-orders'))
                ->icon('heroicon-o-shopping-cart')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('user_id', Auth::id())),

            'starred_orders' => PresetView::make(__('purchases::filament/admin/clusters/orders/resources/purchase-order/pages/list-purchase-orders.tabs.starred'))
                ->icon('heroicon-s-star')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('priority', true)),
        ];
    }
}
