<?php

namespace Systems365\Invoice\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Locked;
use Systems365\Invoice\Filament\Widgets\Concerns\GuardsInvoiceDashboardWidget;
use Systems365\Invoice\Filament\Widgets\Concerns\HasInvoiceDashboardFilters;

class InvoiceStatsWidget extends BaseWidget
{
    // No 5-second refresh (Filament default): every open dashboard re-ran all
    // its queries 12 times a minute (Sentry DEKAERP-11). Filters reload it.
    protected ?string $pollingInterval = null;

    use GuardsInvoiceDashboardWidget, HasInvoiceDashboardFilters;

    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * Set when these cards sit above the invoice list (plan #9 R-9), which
     * has no period bar: the heading then names the period instead of
     * repeating "Invoices". Locked: only the page that places it sets it.
     */
    #[Locked]
    public ?string $periodHeading = null;

    public function getHeading(): ?string
    {
        return $this->periodHeading ?? __('invoices::filament/widgets/invoice-dashboard.invoice-stats.heading');
    }

    protected function getStats(): array
    {
        return [
            $this->buildStat(
                __('invoices::filament/widgets/invoice-dashboard.invoice-stats.total'),
                'heroicon-o-currency-dollar',
                'primary',
                fn (?Carbon $start, ?Carbon $end): Builder => $this->customerInvoicesNet($start, $end),
                money: true,
                rateColumn: 'invoice_currency_rate',
            ),
            $this->buildStat(
                __('invoices::filament/widgets/invoice-dashboard.invoice-stats.count'),
                'heroicon-o-document-text',
                'info',
                fn (?Carbon $start, ?Carbon $end): Builder => $this->scope($start, $end),
            ),
            $this->buildStat(
                __('invoices::filament/widgets/invoice-dashboard.invoice-stats.paid'),
                'heroicon-o-check-circle',
                'success',
                fn (?Carbon $start, ?Carbon $end): Builder => $this->stateScope('paid', $start, $end),
            ),
            $this->buildStat(
                __('invoices::filament/widgets/invoice-dashboard.invoice-stats.unpaid'),
                'heroicon-o-exclamation-circle',
                'warning',
                fn (?Carbon $start, ?Carbon $end): Builder => $this->unpaidOnly($this->scope($start, $end)),
            ),
        ];
    }

    protected function scope(?Carbon $start = null, ?Carbon $end = null): Builder
    {
        return $this->customerInvoices($start, $end);
    }

    protected function stateScope(string $state, ?Carbon $start = null, ?Carbon $end = null): Builder
    {
        $query = $this->scope($start, $end);

        return $query->where($query->qualifyColumn('payment_state'), $state);
    }
}
