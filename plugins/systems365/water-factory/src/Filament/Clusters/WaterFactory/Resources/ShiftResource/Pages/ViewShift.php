<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\ShiftService;

class ViewShift extends ViewRecord
{
    protected static string $resource = ShiftResource::class;

    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/shift';

    public ?string $submissionKey = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->submissionKey = (string) Str::uuid();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('submit')
                ->label(__(static::$lang.'.actions.submit.label'))
                ->icon('heroicon-o-check')
                ->visible(fn (Shift $record): bool => $record->state === ShiftState::DRAFT
                    && (auth()->user()?->can('submit', $record) ?? false))
                ->requiresConfirmation()
                ->action(function (Shift $record): void {
                    try {
                        app(ShiftService::class)->submit($record, $this->submissionKey ?: (string) Str::uuid());
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                        return;
                    }

                    Notification::make()->success()->title(__(static::$lang.'.actions.submit.notification'))->send();
                    $this->refreshFormData(['state', 'lot_id', 'order_id']);
                }),
            Action::make('reverse')
                ->label(__(static::$lang.'.actions.reverse.label'))
                ->color('danger')
                ->visible(fn (Shift $record): bool => $record->state === ShiftState::SUBMITTED
                    && (auth()->user()?->can('reverse', $record) ?? false))
                ->schema([
                    Textarea::make('reason')
                        ->label(__(static::$lang.'.actions.reverse.reason'))
                        ->required(),
                ])
                ->action(function (Shift $record, array $data): void {
                    try {
                        app(ShiftService::class)->reverse($record, (string) $data['reason']);
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                        return;
                    }

                    Notification::make()->success()->title(__(static::$lang.'.actions.reverse.notification'))->send();
                }),
            EditAction::make()
                ->visible(fn (Shift $record): bool => $record->state === ShiftState::DRAFT),
        ];
    }
}
