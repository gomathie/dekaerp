<?php

namespace Systems365\Invoice\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;
use Systems365\Invoice\Filament\Widgets\Concerns\GuardsInvoiceDashboardWidget;
use Systems365\Invoice\Filament\Widgets\Concerns\HasInvoiceDashboardFilters;

class BillStatsWidget extends BaseWidget
{
    // No 5-second refresh (Filament default): every open dashboard re-ran all
    // its queries 12 times a minute (Sentry DEKAERP-11). Filters reload it.
    protected ?string $pollingInterval = null;

    use GuardsInvoiceDashboardWidget, HasInvoiceDashboardFilters;

    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * Set when these cards sit above the vendor bill list (plan #9 R-9),
     * which has no period bar: the heading then names the period instead of
     * repeating "Vendor Bills". Locked: only the page that places it sets it.
     */
    #[Locked]
    public ?string $periodHeading = null;

    public function getHeading(): ?string
    {
        return $this->periodHeading ?? __('invoices::filament/widgets/invoice-dashboard.bill-stats.heading');
    }

    protected function getStats(): array
    {
        return [
            $this->buildStat(
                __('invoices::filament/widgets/invoice-dashboard.bill-stats.total'),
                'heroicon-o-currency-dollar',
                'info',
                fn (?Carbon $start, ?Carbon $end): Builder => $this->vendorBillsNet($start, $end),
                money: true,
                abs: true,
                // Costs: a rise is shown red (D-DB-2).
                lowerIsBetter: true,
                rateColumn: 'invoice_currency_rate',
            ),
            $this->buildStat(
                __('invoices::filament/widgets/invoice-dashboard.bill-stats.count'),
                'heroicon-o-document-text',
                'primary',
                fn (?Carbon $start, ?Carbon $end): Builder => $this->scope($start, $end),
            ),
            $this->buildStat(
                __('invoices::filament/widgets/invoice-dashboard.bill-stats.paid'),
                'heroicon-o-check-circle',
                'success',
                fn (?Carbon $start, ?Carbon $end): Builder => $this->stateScope('paid', $start, $end),
            ),
            $this->buildStat(
                __('invoices::filament/widgets/invoice-dashboard.bill-stats.unpaid'),
                'heroicon-o-exclamation-circle',
                'danger',
                fn (?Carbon $start, ?Carbon $end): Builder => $this->unpaidOnly($this->scope($start, $end)),
                lowerIsBetter: true,
            ),
        ];
    }

    protected function scope(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        return $this->vendorBills($start, $end);
    }

    protected function stateScope(string $state, ?Carbon $start = null, ?Carbon $end = null): Builder
    {
        $query = $this->scope($start, $end);

        return $query->where($query->qualifyColumn('payment_state'), $state);
    }
}
