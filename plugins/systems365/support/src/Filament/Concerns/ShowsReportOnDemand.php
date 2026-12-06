<?php

namespace Systems365\Support\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Support\Filament\Actions\ExportTablePdfAction;

/**
 * A table report that runs only when asked (user, 2026-12-01: "choose the
 * report, select the group and click generate or show; then export it as
 * Excel or PDF").
 *
 * Opening a report page used to run its whole query at once, over every
 * record, before anyone had chosen a period. Now the filters sit above the
 * table, always open, their apply button reads "Generate report" (TRACE365,
 * 2026-12-02; it read "Show report" before), and until it is pressed
 * the query matches nothing: no rows, no totals, no export buttons. After
 * that the report behaves as before, and changing a filter and pressing
 * Show report again re-runs it.
 *
 * Table reports: use with InteractsWithTable and pass the finished table
 * through onDemand(). Form reports (accounting): pass the header actions
 * through onDemandActions() and wrap the report in the view with
 * `@if ($this->reportShown)` after the show-report partial. The flag is not
 * kept in the URL, so a refresh asks again.
 */
trait ShowsReportOnDemand
{
    public bool $reportShown = false;

    public function showReport(): void
    {
        $this->reportShown = true;

        if (method_exists($this, 'applyTableFilters')) {
            $this->applyTableFilters();
        }
    }

    public function reportIsShown(): bool
    {
        return $this->reportShown;
    }

    /**
     * Form-filtered reports (the accounting reports, whose filters live in
     * `$data`): changing a filter hides the figures until Show report is
     * pressed again, so the screen never shows numbers for filters other
     * than the ones above them, and each change does not re-run the report.
     */
    public function updatedData(): void
    {
        $this->reportShown = false;
    }

    /**
     * A form-filtered report's export buttons, shown only with the report:
     * an export prints what the screen shows.
     *
     * @param  array<Action>  $actions
     * @return array<Action>
     */
    protected function onDemandActions(array $actions): array
    {
        // hidden(), not visible(): an action's own visible() rule stays in force.
        foreach ($actions as $action) {
            $action->hidden(fn (): bool => ! $this->reportShown);
        }

        return $actions;
    }

    protected function onDemand(Table $table): Table
    {
        // Exports print what the screen shows, so they wait for the report too.
        foreach ($table->getHeaderActions() as $action) {
            if ($action instanceof ExportAction || $action instanceof ExportTablePdfAction) {
                $action->hidden(fn (): bool => ! $this->reportShown);
            }
        }

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $this->reportShown ? $query : $query->whereRaw('1 = 0'))
            ->deferFilters()
            // Always open (TRACE365, 2026-12-02: "the filter button is not
            // easy to find"): the filters are the first thing to fill in,
            // so they are not hidden behind a collapsed Filters toggle.
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(['md' => 2, 'xl' => 4])
            ->filtersApplyAction(fn (Action $action): Action => $action
                ->label(__('support::report-pdf.on-demand.show'))
                ->icon('heroicon-o-play')
                ->action(fn () => $this->showReport()))
            ->emptyStateIcon(fn (): string => $this->reportShown ? 'heroicon-o-magnifying-glass' : 'heroicon-o-play')
            ->emptyStateHeading(fn (): string => $this->reportShown
                ? __('support::report-pdf.empty')
                : __('support::report-pdf.on-demand.heading'))
            ->emptyStateDescription(fn (): ?string => $this->reportShown ? null : __('support::report-pdf.on-demand.description'))
            ->emptyStateActions([
                Action::make('showReport')
                    ->label(__('support::report-pdf.on-demand.show'))
                    ->icon('heroicon-o-play')
                    ->visible(fn (): bool => ! $this->reportShown)
                    ->action(fn () => $this->showReport()),
            ]);
    }
}
