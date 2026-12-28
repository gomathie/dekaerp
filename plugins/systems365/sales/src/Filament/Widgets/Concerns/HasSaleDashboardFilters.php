<?php

namespace Systems365\Sale\Filament\Widgets\Concerns;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Models\Order;
use Systems365\Sale\Models\OrderLine;
use Systems365\Sale\Support\DirectInvoices;
use Systems365\Support\Filament\DashboardCurrency;
use Systems365\Support\Filament\DashboardPeriod;

trait HasSaleDashboardFilters
{
    use InteractsWithPageFilters;

    /**
     * The page's filters, also read under the combined Overview's names.
     * The Overview shares one product, category and date filter across
     * sections, using the Invoices and Purchases names (product_id,
     * category_id, start_date, end_date); without this the Sales widgets
     * would ignore them there (2026-11-11).
     *
     * @return array<string, mixed>
     */
    protected function saleDashboardFilters(): array
    {
        $filters = $this->pageFilters ?? [];

        $filters['products'] = $filters['products'] ?? $filters['product_id'] ?? null;
        $filters['categories'] = $filters['categories'] ?? $filters['category_id'] ?? null;
        $filters['startDate'] = $filters['startDate'] ?? $filters['start_date'] ?? null;
        $filters['endDate'] = $filters['endDate'] ?? $filters['end_date'] ?? null;

        return $filters;
    }

    protected function applyFilters(Builder $query, ?Carbon $start = null, ?Carbon $end = null): Builder
    {
        $filters = $this->saleDashboardFilters();

        [$defaultStart, $defaultEnd] = $this->periodRange();

        $query->whereDate($query->qualifyColumn('date_order'), '>=', $start ?? $defaultStart);
        $query->whereDate($query->qualifyColumn('date_order'), '<=', $end ?? $defaultEnd);

        if (! empty($filters['countries'])) {
            $query->whereHas('partner', fn (Builder $q) => $q->whereIn('country_id', $filters['countries']));
        }

        if (! empty($filters['products'])) {
            $query->whereHas('lines', fn (Builder $q) => $q->whereIn('product_id', $filters['products']));
        }

        if (! empty($filters['categories'])) {
            $query->whereHas('lines.product', fn (Builder $q) => $q->whereIn('category_id', $filters['categories']));
        }

        if (! empty($filters['teams'])) {
            $query->whereIn($query->qualifyColumn('team_id'), $filters['teams']);
        }

        if (! empty($filters['salesPersons'])) {
            $query->whereIn($query->qualifyColumn('user_id'), $filters['salesPersons']);
        }

        return $query;
    }

    protected function applyConfirmedScope(Builder $query, ?Carbon $start = null, ?Carbon $end = null): Builder
    {
        return $this->applyFilters($query, $start, $end)
            ->where($query->qualifyColumn('state'), OrderState::SALE->value);
    }

    protected function saleOrders(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        return $this->applyConfirmedScope(Order::query(), $start, $end);
    }

    /**
     * Invoiced sales: posted customer invoices less credit notes, whether or
     * not a sales order came first (DB-8, user, 2026-11-19). TRACE365 invoices
     * straight from Invoices, so revenue read from sales orders showed nothing
     * while invoices were being paid. Dated by invoice date; the dashboard
     * filters apply, a team through the orders the invoice came from.
     */
    protected function invoicedSales(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        $filters = $this->saleDashboardFilters();

        [$defaultStart, $defaultEnd] = $this->periodRange();

        $query = Move::query();

        $query->whereIn($query->qualifyColumn('move_type'), [MoveType::OUT_INVOICE, MoveType::OUT_REFUND])
            ->where($query->qualifyColumn('state'), MoveState::POSTED)
            ->whereDate($query->qualifyColumn('invoice_date'), '>=', $start ?? $defaultStart)
            ->whereDate($query->qualifyColumn('invoice_date'), '<=', $end ?? $defaultEnd);

        if (! empty($filters['countries'])) {
            $query->whereHas('partner', fn (Builder $q) => $q->whereIn('country_id', $filters['countries']));
        }

        if (! empty($filters['products'])) {
            $query->whereHas('lines', fn (Builder $q) => $q->whereIn('product_id', $filters['products']));
        }

        if (! empty($filters['categories'])) {
            $query->whereHas('lines.product', fn (Builder $q) => $q->whereIn('category_id', $filters['categories']));
        }

        if (! empty($filters['salesPersons'])) {
            $query->whereIn($query->qualifyColumn('invoice_user_id'), $filters['salesPersons']);
        }

        if (! empty($filters['teams'])) {
            $query->whereIn($query->qualifyColumn('id'), fn ($q) => $q->select('sales_order_invoices.move_id')
                ->from('sales_order_invoices')
                ->join('sales_orders', 'sales_orders.id', '=', 'sales_order_invoices.order_id')
                ->whereIn('sales_orders.team_id', $filters['teams']));
        }

        return $query;
    }

    /**
     * Invoiced revenue in the company's currency (amount_total_signed is
     * already converted and negative on credit notes).
     */
    protected function invoicedRevenue(?Carbon $start = null, ?Carbon $end = null): float
    {
        $query = $this->invoicedRevenueDocuments($start, $end);

        return (float) $query->sum($query->qualifyColumn('amount_total_signed'));
    }

    /**
     * Invoiced revenue per calendar month ('Y-m' => amount), in one grouped
     * query over the same rows as invoicedRevenue(). The Overview's six-month
     * chart summed each month separately: six identical queries per load
     * (Sentry DEKAERP-34, N+1). The month is the invoice date's, as the
     * per-month sums used.
     *
     * @return array<string, float>
     */
    protected function invoicedRevenueByMonth(Carbon $start, Carbon $end): array
    {
        $query = $this->invoicedRevenueDocuments($start, $end);
        $month = 'TO_CHAR('.$query->qualifyColumn('invoice_date')."::date, 'YYYY-MM')";

        return $query->toBase()
            ->selectRaw($month.' as month, SUM('.$query->qualifyColumn('amount_total_signed').') as total')
            ->groupByRaw($month)
            ->pluck('total', 'month')
            ->map(fn ($total): float => (float) $total)
            ->all();
    }

    protected function invoicedRevenueDocuments(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        return DashboardCurrency::whereRateIsUsable($this->invoicedSales($start, $end), 'accounts_account_moves', 'invoice_currency_rate');
    }

    /**
     * @return list<string>
     */
    protected function revenueCurrencies(?Carbon $start = null, ?Carbon $end = null): array
    {
        $query = $this->invoicedRevenueDocuments($start, $end);

        return $query->toBase()
            ->join('currencies as dashboard_revenue_currencies', 'dashboard_revenue_currencies.id', '=', $query->qualifyColumn('currency_id'))
            ->groupBy('dashboard_revenue_currencies.name')
            ->selectRaw('dashboard_revenue_currencies.name as code, SUM(CASE WHEN '.$query->qualifyColumn('move_type')." = 'out_refund' THEN -{$query->qualifyColumn('amount_total')} ELSE {$query->qualifyColumn('amount_total')} END) as total")
            ->orderBy('dashboard_revenue_currencies.name')
            ->get()
            ->map(fn ($row): string => compact_money((float) $row->total, $row->code))
            ->all();
    }

    protected function quotations(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        $query = Order::query();

        return $this->applyFilters($query, $start, $end)
            ->whereIn($query->qualifyColumn('state'), [OrderState::DRAFT->value, OrderState::SENT->value]);
    }

    protected function confirmedLines(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        return OrderLine::query()
            ->whereHas('order', fn (Builder $query) => $this->applyConfirmedScope($query, $start, $end));
    }

    /**
     * The invoiced sales of this period that no sales order produced
     * (DirectInvoices: why, and why order invoices stay out).
     */
    protected function directInvoices(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        $query = $this->invoicedSales($start, $end);

        return DashboardCurrency::whereRateIsUsable(
            $query->whereIn($query->qualifyColumn('id'), DirectInvoices::invoices()->select('accounts_account_moves.id')),
            'accounts_account_moves',
            'invoice_currency_rate',
        );
    }

    /**
     * How many invoiced sales make up the period's revenue: posted customer
     * invoices (invoicedSales()), each sale once - the invoices of one order
     * are one sale, an invoice made without an order is one sale, and credit
     * notes are not sales.
     *
     * User decision, 2026-11-25 (TRACE365): this used to be confirmed orders
     * plus direct invoices, while Revenue beside it is invoiced (DB-8). With
     * 12 orders of which 10 were invoiced, the tile read "12 sales" and the
     * average divided invoiced revenue by 12. Every count of sales next to
     * revenue reads this; Order activity keeps counting orders.
     */
    protected function salesCount(?Carbon $start = null, ?Carbon $end = null): int
    {
        $query = $this->invoicedSoldQuery($start, $end);

        return (int) $query->toBase()
            ->selectRaw('COUNT(DISTINCT '.static::SALE_KEY_SQL.') as total')
            ->value('total');
    }

    /**
     * Invoiced sales per day over the period, by invoice date, keyed Y-m-d.
     * Same rule as salesCount().
     *
     * @return array<string, int>
     */
    protected function dailySalesCounts(?Carbon $start = null, ?Carbon $end = null): array
    {
        $query = $this->invoicedSoldQuery($start, $end);
        $day = 'CAST('.$query->qualifyColumn('invoice_date').' AS date)';

        $counts = [];

        foreach ($query->toBase()->selectRaw("{$day} as day, COUNT(DISTINCT ".static::SALE_KEY_SQL.') as total')->groupByRaw($day)->pluck('total', 'day') as $date => $total) {
            $counts[Carbon::parse($date)->toDateString()] = (int) $total;
        }

        ksort($counts);

        return $counts;
    }

    /**
     * One key per sale for the invoices of invoicedSoldQuery(): the order an
     * invoice came from, or the invoice itself (negated, so it never meets
     * an order id). Fixed SQL, never input.
     */
    protected const SALE_KEY_SQL = 'CASE WHEN sales_order_invoices.order_id IS NULL THEN -accounts_account_moves.id ELSE sales_order_invoices.order_id END';

    /**
     * Posted customer invoices of the period (no credit notes), joined to the
     * order each came from, if any.
     */
    protected function invoicedSoldQuery(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        $query = $this->invoicedSales($start, $end);

        return $query
            ->where($query->qualifyColumn('move_type'), MoveType::OUT_INVOICE)
            ->leftJoin('sales_order_invoices', 'sales_order_invoices.move_id', '=', $query->qualifyColumn('id'));
    }

    /**
     * The invoiced lines no order counts (DirectInvoices::soldLines(): every
     * line of directInvoices(), and lines without a product of any invoice),
     * joined to their invoice as `direct_moves`, with the product and
     * category filters.
     */
    protected function directInvoiceLines(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        $filters = $this->saleDashboardFilters();

        $query = DirectInvoices::soldLines(
            DashboardCurrency::whereRateIsUsable($this->invoicedSales($start, $end), 'accounts_account_moves', 'invoice_currency_rate'),
        );

        if (! empty($filters['products'])) {
            $query->whereIn('accounts_account_move_lines.product_id', $filters['products']);
        }

        if (! empty($filters['categories'])) {
            $query->whereHas('product', fn (Builder $q) => $q->whereIn('category_id', $filters['categories']));
        }

        return $query;
    }

    /**
     * Lines without a product of this period's invoices that an order goes
     * with (R-5). Figures read per order (customers, salespeople) add these:
     * the order's own total leaves them out, and directInvoices() leaves out
     * the whole invoice. See DirectInvoices::soldLines().
     */
    protected function orderInvoiceLinesWithoutProduct(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        return DirectInvoices::orderInvoiceLinesWithoutProduct(
            DashboardCurrency::whereRateIsUsable($this->invoicedSales($start, $end), 'accounts_account_moves', 'invoice_currency_rate'),
        );
    }

    /**
     * One row per sold product line, from confirmed orders and from direct
     * invoices: product_id, quantity and revenue (tax included, company
     * currency), ready to group.
     */
    protected function productSaleRows(): QueryBuilder
    {
        $orderLines = $this->confirmedLines()
            ->leftJoin('sales_orders', 'sales_orders.id', '=', 'sales_order_lines.order_id')
            ->toBase();

        DashboardCurrency::joinCompany($orderLines, 'sales_orders');

        $orderLines->selectRaw('sales_order_lines.product_id as product_id, sales_order_lines.product_uom_qty as quantity, '
            .DashboardCurrency::companyAmountSql('sales_orders', 'price_total', 'currency_rate', 'sales_order_lines').' as revenue');

        $invoiceLines = $this->directInvoiceLines()
            ->toBase()
            ->selectRaw('accounts_account_move_lines.product_id as product_id, '.DirectInvoices::LINE_QUANTITY_SQL.' as quantity, '.DirectInvoices::lineAmountSql('price_total').' as revenue');

        return $orderLines->unionAll($invoiceLines);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function periodRange(): array
    {
        $filters = $this->saleDashboardFilters();

        // No period chosen: the year to date, like every dashboard (U68).
        // It was the whole calendar year, future months included.
        [$defaultStart, $defaultEnd] = DashboardPeriod::defaultRange();

        $start = ! empty($filters['startDate'])
            ? Carbon::parse($filters['startDate'])->startOfDay()
            : $defaultStart;

        $end = ! empty($filters['endDate'])
            ? Carbon::parse($filters['endDate'])->endOfDay()
            : $defaultEnd;

        return [$start, $end];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function previousPeriodRange(): array
    {
        [$start, $end] = $this->periodRange();

        return DashboardPeriod::previous($start, $end);
    }
}
