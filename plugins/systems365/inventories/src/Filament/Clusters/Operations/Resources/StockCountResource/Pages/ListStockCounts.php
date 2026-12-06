<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource;
use Systems365\Inventory\Services\StockCounts;

class ListStockCounts extends ListRecords
{
    protected static string $resource = StockCountResource::class;

    protected function getHeaderActions(): array
    {
        $lang = StockCountResource::LANG.'.actions';
        $mayApply = fn (): bool => app(StockCounts::class)->mayApply(auth()->user(), (int) current_company_id());

        return [
            CreateAction::make()
                ->icon('heroicon-o-plus-circle'),

            // Cycle counts by ABC class (I5-D2): the scheduled command does
            // this daily; the button does it now.
            Action::make('cycle-counts')
                ->label(__($lang.'.cycle-counts.label'))
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->visible($mayApply)
                ->requiresConfirmation()
                ->modalDescription(__($lang.'.cycle-counts.description'))
                ->action(function () use ($lang): void {
                    $made = app(StockCounts::class)->createCycleCounts((int) current_company_id());

                    Notification::make()
                        ->success()
                        ->title(trans_choice($lang.'.cycle-counts.done', $made->count(), ['count' => $made->count()]))
                        ->send();
                }),

            Action::make('frequencies')
                ->label(__($lang.'.frequencies.label'))
                ->icon('heroicon-o-calendar-days')
                ->color('gray')
                ->visible($mayApply)
                ->fillForm(function (): array {
                    $settings = app(StockCounts::class)->settings((int) current_company_id());

                    return [
                        'count_days_a' => $settings->count_days_a,
                        'count_days_b' => $settings->count_days_b,
                        'count_days_c' => $settings->count_days_c,
                    ];
                })
                ->schema([
                    TextInput::make('count_days_a')->label(__($lang.'.frequencies.a'))->integer()->minValue(1)->maxValue(3650)->required()->suffix(__($lang.'.frequencies.days')),
                    TextInput::make('count_days_b')->label(__($lang.'.frequencies.b'))->integer()->minValue(1)->maxValue(3650)->required()->suffix(__($lang.'.frequencies.days')),
                    TextInput::make('count_days_c')->label(__($lang.'.frequencies.c'))->integer()->minValue(1)->maxValue(3650)->required()->suffix(__($lang.'.frequencies.days')),
                ])
                ->modalDescription(__($lang.'.frequencies.description'))
                ->action(function (array $data) use ($lang): void {
                    app(StockCounts::class)->setFrequencies(
                        (int) current_company_id(),
                        (int) $data['count_days_a'],
                        (int) $data['count_days_b'],
                        (int) $data['count_days_c'],
                    );

                    Notification::make()->success()->title(__($lang.'.frequencies.saved'))->send();
                }),
        ];
    }
}
