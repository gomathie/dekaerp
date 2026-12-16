<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Enums\DowntimeReason;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Services\VehicleAvailability;
use Systems365\Fleet\Services\VehicleDowntimeService;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ViewVehicle extends ViewRecord
{
    use HasRecordNavigationTabs;

    protected static string $resource = VehicleResource::class;

    protected static string $lang = 'fleet::filament/clusters/fleet/resources/vehicle';

    protected function getHeaderActions(): array
    {
        return [
            $this->bookAction(),
            $this->offTheRoadAction(),
            $this->backInServiceAction(),
            EditAction::make(),
            DeleteAction::make(),
        ];
    }

    /**
     * Fleet plan B3: opens Book a vehicle with this vehicle chosen. Only on a
     * bookable vehicle; the request itself is checked by the service.
     */
    protected function bookAction(): Action
    {
        return Action::make('book')
            ->label(__('fleet::bookings.vehicle.book'))
            ->icon('heroicon-o-calendar-days')
            ->color('primary')
            ->visible(fn (Vehicle $record): bool => $record->is_active
                && $record->is_bookable
                && ! $record->trashed()
                && (Auth::user()?->can('create', VehicleBooking::class) ?? false))
            ->url(fn (Vehicle $record): string => VehicleBookingResource::getUrl('create', ['vehicle' => $record->getKey()]));
    }

    /**
     * Opens an off-the-road period (WP-25). Shown to whoever may edit the
     * vehicle; VehicleDowntimeService checks again when it runs.
     */
    protected function offTheRoadAction(): Action
    {
        return Action::make('offTheRoad')
            ->label(__(static::$lang.'.downtime.actions.off-the-road.label'))
            ->icon('heroicon-o-wrench-screwdriver')
            ->color('warning')
            ->visible(fn (Vehicle $record): bool => ! $record->trashed()
                && (Auth::user()?->can('update', $record) ?? false)
                && ! app(VehicleAvailability::class)->openPeriod($record))
            ->modalHeading(__(static::$lang.'.downtime.actions.off-the-road.heading'))
            ->modalDescription(__(static::$lang.'.downtime.actions.off-the-road.description'))
            ->schema([
                DateTimePicker::make('starts_at')
                    ->label(__(static::$lang.'.downtime.actions.off-the-road.fields.starts-at'))
                    ->default(now())
                    ->maxDate(now())
                    ->seconds(false)
                    ->required(),
                Select::make('reason')
                    ->label(__(static::$lang.'.downtime.actions.off-the-road.fields.reason'))
                    ->options(DowntimeReason::class)
                    ->default(DowntimeReason::REPAIR->value)
                    ->selectablePlaceholder(false)
                    ->required(),
                Textarea::make('notes')
                    ->label(__(static::$lang.'.downtime.actions.off-the-road.fields.notes'))
                    ->maxLength(1000)
                    ->rows(3),
            ])
            ->action(function (Vehicle $record, array $data, Action $action): void {
                try {
                    app(VehicleDowntimeService::class)->takeOffTheRoad($record, $data);
                } catch (ValidationException $exception) {
                    // Most refusals are about the vehicle, not a field.
                    Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                    $action->halt();
                }

                Notification::make()->success()->title(__(static::$lang.'.downtime.actions.off-the-road.notification'))->send();
            });
    }

    protected function backInServiceAction(): Action
    {
        return Action::make('backInService')
            ->label(__(static::$lang.'.downtime.actions.back-in-service.label'))
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(fn (Vehicle $record): bool => (Auth::user()?->can('update', $record) ?? false)
                && app(VehicleAvailability::class)->openPeriod($record) !== null)
            ->modalHeading(__(static::$lang.'.downtime.actions.back-in-service.heading'))
            ->schema([
                DateTimePicker::make('ends_at')
                    ->label(__(static::$lang.'.downtime.actions.back-in-service.fields.ends-at'))
                    ->default(now())
                    ->maxDate(now())
                    ->seconds(false)
                    ->required(),
            ])
            ->action(function (Vehicle $record, array $data, Action $action): void {
                try {
                    app(VehicleDowntimeService::class)->backInService($record, $data);
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

                    $action->halt();
                }

                Notification::make()->success()->title(__(static::$lang.'.downtime.actions.back-in-service.notification'))->send();
            });
    }
}
