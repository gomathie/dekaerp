<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\FactoryDayResource\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\FactoryDayResource;
use Systems365\WaterFactory\Models\FactoryDay;
use Systems365\WaterFactory\Services\FactoryDays;

class ManageFactoryDays extends ManageRecords
{
    protected static string $resource = FactoryDayResource::class;

    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/factory-day';

    protected function getHeaderActions(): array
    {
        $companyId = (int) app(CompanyContext::class)->currentId();

        return [
            Action::make('close')
                ->label(__(static::$lang.'.actions.close.label'))
                ->icon('heroicon-o-lock-closed')
                ->visible(fn (): bool => auth()->user()?->can('close', FactoryDay::class) ?? false)
                ->schema([
                    DatePicker::make('business_date')
                        ->label(__(static::$lang.'.columns.date'))
                        ->default(now())
                        ->maxDate(now())
                        ->live()
                        ->required(),
                    Placeholder::make('figures')
                        ->label(__(static::$lang.'.actions.close.figures'))
                        ->content(function ($get) use ($companyId): HtmlString {
                            $f = app(FactoryDays::class)->figures(Company::query()->findOrFail($companyId), $get('business_date') ?: now());
                            $rows = [
                                'opening'       => $f['opening'], 'produced' => $f['produced'], 'loaded-gate' => $f['loaded_gate'],
                                'loaded-trucks' => $f['loaded_trucks'], 'expected' => $f['expected'],
                            ];

                            // Numbers and our own labels only, escaped.
                            return new HtmlString(collect($rows)
                                ->map(fn (float $value, string $key): string => e(__(static::$lang.'.columns.'.$key)).': <strong>'.e(number_format($value)).'</strong>')
                                ->implode('<br>')
                                .($f['open_shifts'] > 0 ? '<br><span class="text-danger-600">'.e(__('water-factory::exceptions.day-has-open-shift')).'</span>' : '')
                                .(($f['unclosed_before'] ?? false) ? '<br><span class="text-warning-600">'.e(__('water-factory::exceptions.day-earlier-open')).'</span>' : ''));
                        }),
                    TextInput::make('floor_count')->label(__(static::$lang.'.columns.counted'))->integer()->minValue(0)->required(),
                ])
                ->action(function (array $data, Action $action) use ($companyId): void {
                    try {
                        $day = app(FactoryDays::class)->close(Company::query()->findOrFail($companyId), $data['business_date'], $data['floor_count']);
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();
                        $action->halt();

                        return;
                    }

                    $day->difference_id
                        ? Notification::make()->warning()->title(__(static::$lang.'.actions.close.difference', ['variance' => number_format((float) $day->variance)]))->send()
                        : Notification::make()->success()->title(__(static::$lang.'.actions.close.notification'))->send();
                }),
        ];
    }
}
