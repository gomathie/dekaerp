<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\Pages;

use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Systems365\Inventory\Enums\StockCountState;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource;
use Systems365\Inventory\Models\StockCount;
use Systems365\Inventory\Services\StockCounts;

class ViewStockCount extends ViewRecord
{
    protected static string $resource = StockCountResource::class;

    protected function getHeaderActions(): array
    {
        $lang = StockCountResource::LANG.'.actions';
        $record = fn (): StockCount => $this->getRecord();

        return [
            Action::make('start')
                ->label(__($lang.'.start.label'))
                ->icon('heroicon-o-play')
                ->visible(fn (): bool => $record()->state === StockCountState::DRAFT && auth()->user()->can('update', $record()))
                ->action(function () use ($record, $lang): void {
                    app(StockCounts::class)->start($record());
                    Notification::make()->success()->title(__($lang.'.start.done'))->send();
                    $this->refreshFormData(['state']);
                }),

            // Blind count sheet: what to count and where, never the
            // expected quantity, so counters write what they see.
            Action::make('print')
                ->label(__($lang.'.print.label'))
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->action(function () use ($record) {
                    $count = $record()->load(['location', 'counter', 'lines.product', 'lines.location', 'lines.lot', 'lines.package']);

                    $pdf = Pdf::loadView('inventories::filament.clusters.operations.stock-counts.count-sheet', ['count' => $count])
                        ->setPaper('a4', 'portrait');

                    return response()->streamDownload(fn () => print ($pdf->output()), 'Count sheet-'.str_replace('/', '_', (string) $count->name).'.pdf');
                }),

            Action::make('submit')
                ->label(__($lang.'.submit.label'))
                ->icon('heroicon-o-paper-airplane')
                ->visible(fn (): bool => $record()->state->isCounting() && auth()->user()->can('update', $record()))
                ->requiresConfirmation()
                ->modalDescription(__($lang.'.submit.description'))
                ->action(function () use ($record, $lang): void {
                    app(StockCounts::class)->submit($record());
                    Notification::make()->success()->title(__($lang.'.submit.done'))->send();
                    $this->refreshFormData(['state']);
                }),

            Action::make('apply')
                ->label(__($lang.'.apply.label'))
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn (): bool => $record()->state === StockCountState::SUBMITTED
                    && app(StockCounts::class)->mayApply(auth()->user(), (int) $record()->company_id))
                ->requiresConfirmation()
                ->modalDescription(__($lang.'.apply.description'))
                ->action(function () use ($record, $lang): void {
                    app(StockCounts::class)->apply($record());
                    Notification::make()->success()->title(__($lang.'.apply.done'))->send();
                    $this->refreshFormData(['state', 'applied_at']);
                }),

            Action::make('cancel')
                ->label(__($lang.'.cancel.label'))
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn (): bool => ! in_array($record()->state, [StockCountState::APPLIED, StockCountState::CANCELLED], true)
                    && auth()->user()->can('update', $record()))
                ->requiresConfirmation()
                ->action(function () use ($record, $lang): void {
                    app(StockCounts::class)->cancel($record());
                    Notification::make()->success()->title(__($lang.'.cancel.done'))->send();
                    $this->refreshFormData(['state']);
                }),

            DeleteAction::make(),
        ];
    }
}
