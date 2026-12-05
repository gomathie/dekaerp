<?php

namespace Systems365\Purchase\Filament\Admin\Widgets\Concerns;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Models\OrderLine;
use Systems365\Purchase\Models\PurchaseOrder;
use Systems365\Support\Filament\DashboardCurrency;
use Systems365\Support\Filament\DashboardPeriod;

trait HasPurchaseDashboardFilters
{
    use InteractsWithPageFilters;

    /**
     * @return array<string, mixed>
     */
    protected function dashboardFilters(): array
    {
        return $this->pageFilters ?? [];
    }

    protected function applyFilters(Builder $query, ?Carbon $start = null, ?Carbon $end = null): Builder
    {
        $filters = $this->dashboardFilters();

        [$defaultStart, $defaultEnd] = $this->periodRange();

        $query->whereBetween($query->qualifyColumn('ordered_at'), [$start ?? $defaultStart, $end ?? $defaultEnd]);

        if (! empty($filters['country_id'])) {
            $query->whereHas('partner', fn (Builder $q) => $q->whereIn('country_id', (array) $filters['country_id']));
        }

        if (! empty($filters['product_id'])) {
            $query->whereHas('lines', fn (Builder $q) => $q->whereIn('product_id', (array) $filters['product_id']));
        }

        if (! empty($filters['partner_id'])) {
            $query->whereIn($query->qualifyColumn('partner_id'), (array) $filters['partner_id']);
        }

        if (! empty($filters['category_id'])) {
            $query->whereHas('lines.product', fn (Builder $q) => $q->whereIn('category_id', (array) $filters['category_id']));
        }

        if (! empty($filters['buyer_id'])) {
            $query->whereIn($query->qualifyColumn('user_id'), (array) $filters['buyer_id']);
        }

        if (! empty($filters['state'])) {
            $query->whereIn($query->qualifyColumn('state'), (array) $filters['state']);
        }

        return $query;
    }

    protected function purchaseOrders(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        return $this->applyFilters(PurchaseOrder::query(), $start, $end);
    }

    protected function purchaseLines(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        return OrderLine::query()
            ->whereHas('order', fn (Builder $query) => $this->applyFilters($query, $start, $end));
    }

    /**
     * Orders that are spend: confirmed or done (DB-2, 2026-11-23). The vendor
     * share, top vendors, top products and top orders summed every order of
     * the period, so a draft quote or a cancelled order counted as spend and
     * the vendor ring added up to more than the "Spend" figure above it.
     * Quotes keep their own list (TopRfqsWidget).
     */
    protected function confirmedPurchaseOrders(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        $query = $this->purchaseOrders($start, $end);

        return $query->whereIn($query->qualifyColumn('state'), static::spendStates());
    }

    /**
     * Lines of confirmedPurchaseOrders().
     */
    protected function confirmedPurchaseLines(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        return OrderLine::query()
            ->whereHas('order', fn (Builder $query) => $this->applyFilters($query, $start, $end)
                ->whereIn($query->qualifyColumn('state'), static::spendStates()));
    }

    /**
     * @return list<string>
     */
    protected static function spendStates(): array
    {
        return [OrderState::PURCHASE->value, OrderState::DONE->value];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function periodRange(): array
    {
        $filters = $this->dashboardFilters();

        // No period chosen: the year to date, like every dashboard (U68).
        [$defaultStart, $defaultEnd] = DashboardPeriod::defaultRange();

        $start = ! empty($filters['start_date'])
            ? Carbon::parse($filters['start_date'])->startOfDay()
            : $defaultStart;

        $end = ! empty($filters['end_date'])
            ? Carbon::parse($filters['end_date'])->endOfDay()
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

    protected function dashboardCurrency(): ?string
    {
        return DashboardCurrency::displayCurrencyName($this->pageFilters ?? []);
    }
}
