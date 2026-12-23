<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource\Tables;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Systems365\Fleet\Enums\BookingState;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource\Schemas\VehicleBookingForm;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Security\Models\User;

/**
 * My bookings and Bookings to review (Fleet plan B3). Every button asks
 * VehicleBookingService for visibility and calls it to act, so a hidden
 * button and a forged Livewire call meet the same rule.
 */
class VehicleBookingsTable
{
    protected static string $lang = 'fleet::bookings';

    public const DATE_TIME = 'd M Y, H:i';

    public static function configure(Table $table): Table
    {
        return $table
            // U151: Filament's default read "No Vehicle bookings", capital mid-sentence.
            ->emptyStateHeading(__(static::$lang.'.empty.heading'))
            ->emptyStateDescription(__(static::$lang.'.empty.description'))
            ->columns([
                // U147: the same layout as the booking notices, no seconds.
                TextColumn::make('starts_at')
                    ->label(__(static::$lang.'.table.starts-at'))
                    ->dateTime(static::DATE_TIME)
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label(__(static::$lang.'.table.ends-at'))
                    ->dateTime(static::DATE_TIME)
                    ->sortable(),
                TextColumn::make('vehicle.registration_no')
                    ->label(__(static::$lang.'.table.vehicle'))
                    ->description(fn (VehicleBooking $record): ?string => $record->vehicle?->name)
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('requester.name')
                    ->label(__(static::$lang.'.table.requester'))
                    ->searchable(),
                // The driver an approver sent; "needs a driver" until one is
                // named. Printed escaped (TextColumn's default).
                TextColumn::make('driver.name')
                    ->label(__(static::$lang.'.table.driver'))
                    ->placeholder(fn (VehicleBooking $record): string => $record->needs_driver ? __(static::$lang.'.table.driver-needed') : '—')
                    ->toggleable(),
                // U148: the reason wraps under the purpose instead of running
                // into Status, which slid off the right edge at 1440 px.
                TextColumn::make('purpose')
                    ->label(__(static::$lang.'.table.purpose'))
                    ->description(fn (VehicleBooking $record): string => str($record->reason)->limit(60)->toString())
                    ->wrap()
                    ->badge(),
                TextColumn::make('state')
                    ->label(__(static::$lang.'.table.state'))
                    ->description(fn (VehicleBooking $record): ?string => filled($record->decision_note)
                        ? str($record->decision_note)->limit(80)->toString()
                        : null)
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('state')
                    ->label(__(static::$lang.'.table.state'))
                    ->options(BookingState::class),
            ])
            ->recordActions([
                static::approveAction(),
                static::refuseAction(),
                static::changeDriverAction(),
                static::pickUpAction(),
                static::returnAction(),
                static::cancelAction(),
            ])
            ->defaultSort('starts_at', 'desc');
    }

    protected static function approveAction(): Action
    {
        return Action::make('approve')
            ->label(__(static::$lang.'.actions.approve.label'))
            ->icon('heroicon-o-check')
            ->color('success')
            ->visible(fn (VehicleBooking $record): bool => $record->state === BookingState::REQUESTED
                && static::service()->mayDecide(static::user(), $record))
            ->modalHeading(__(static::$lang.'.actions.approve.heading'))
            ->fillForm(fn (VehicleBooking $record): array => ['vehicle_id' => $record->vehicle_id])
            ->schema([
                // The vehicle asked for, or another free for the same period:
                // the approver must choose one when it was taken meanwhile.
                Select::make('vehicle_id')
                    ->label(__(static::$lang.'.form.fields.vehicle'))
                    ->options(fn (VehicleBooking $record): array => VehicleBookingForm::label(static::service()->freeVehicles(
                        (int) $record->company_id,
                        $record->starts_at,
                        $record->ends_at,
                        $record->getKey(),
                    )))
                    ->helperText(__(static::$lang.'.form.fields.vehicle-helper'))
                    ->required(),
                // Only for a booking that needs a driver, and optional: a
                // company with no driver records can still approve it. The
                // list is the same free-driver rule approve() checks again.
                Select::make('driver_id')
                    ->label(__(static::$lang.'.actions.approve.driver'))
                    ->helperText(__(static::$lang.'.actions.approve.driver-helper'))
                    ->visible(fn (VehicleBooking $record): bool => (bool) $record->needs_driver)
                    ->options(fn (VehicleBooking $record): array => static::service()->freeDrivers($record)->pluck('name', 'id')->all()),
                TextInput::make('note')
                    ->label(__(static::$lang.'.actions.approve.note'))
                    ->maxLength(2000),
            ])
            ->action(fn (VehicleBooking $record, array $data, Action $action) => static::run(
                $action,
                fn () => static::service()->approve($record, static::user(), (int) $data['vehicle_id'], $data['note'] ?? null, filled($data['driver_id'] ?? null) ? (int) $data['driver_id'] : null),
                __(static::$lang.'.actions.approve.done'),
            ));
    }

    /**
     * Name, change or clear the driver before pick-up. Shown and accepted by
     * the same rules (mayChangeDriver, mayDecide); the list is the same
     * free-driver rule approve uses, and assignDriver() checks it again.
     */
    protected static function changeDriverAction(): Action
    {
        return Action::make('changeDriver')
            ->label(__(static::$lang.'.actions.change-driver.label'))
            ->icon('heroicon-o-user')
            ->color('gray')
            ->visible(fn (VehicleBooking $record): bool => static::service()->mayChangeDriver($record)
                && static::service()->mayDecide(static::user(), $record))
            ->modalHeading(__(static::$lang.'.actions.change-driver.heading'))
            ->fillForm(fn (VehicleBooking $record): array => ['driver_id' => $record->driver_id])
            ->schema([
                Select::make('driver_id')
                    ->label(__(static::$lang.'.actions.approve.driver'))
                    ->helperText(__(static::$lang.'.actions.change-driver.helper'))
                    ->options(fn (VehicleBooking $record): array => static::service()->freeDrivers($record)->pluck('name', 'id')->all()),
            ])
            ->action(fn (VehicleBooking $record, array $data, Action $action) => static::run(
                $action,
                fn () => static::service()->assignDriver($record, static::user(), filled($data['driver_id'] ?? null) ? (int) $data['driver_id'] : null),
                __(static::$lang.'.actions.change-driver.done'),
            ));
    }

    protected static function refuseAction(): Action
    {
        return Action::make('refuse')
            ->label(__(static::$lang.'.actions.refuse.label'))
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->visible(fn (VehicleBooking $record): bool => $record->state === BookingState::REQUESTED
                && static::service()->mayDecide(static::user(), $record))
            ->modalHeading(__(static::$lang.'.actions.refuse.heading'))
            ->schema([
                // Not required() here: the service's own message names the
                // rule, and a blank reason is refused there either way.
                Textarea::make('reason')
                    ->label(__(static::$lang.'.actions.refuse.reason'))
                    ->maxLength(2000)
                    ->rows(3),
            ])
            ->action(fn (VehicleBooking $record, array $data, Action $action) => static::run(
                $action,
                fn () => static::service()->refuse($record, static::user(), $data['reason'] ?? null),
                __(static::$lang.'.actions.refuse.done'),
            ));
    }

    /**
     * B4. Odometer and fuel are typed by the person taking the vehicle;
     * the service refuses a reading below the vehicle's last return.
     */
    protected static function pickUpAction(): Action
    {
        return Action::make('pickUp')
            ->label(__(static::$lang.'.actions.pick-up.label'))
            ->icon('heroicon-o-key')
            ->color('primary')
            ->visible(fn (VehicleBooking $record): bool => $record->state === BookingState::APPROVED
                && static::service()->mayHandOver(static::user(), $record))
            ->modalHeading(__(static::$lang.'.actions.pick-up.heading'))
            ->schema([
                TextInput::make('odometer')
                    ->label(__(static::$lang.'.actions.odometer'))
                    ->numeric()
                    ->minValue(0)
                    ->suffix('km'),
                TextInput::make('fuel')
                    ->label(__(static::$lang.'.actions.fuel'))
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->suffix('%'),
                static::photosField(),
            ])
            ->action(fn (VehicleBooking $record, array $data, Action $action) => static::run(
                $action,
                fn () => static::service()->checkOut($record, static::user(), $data),
                __(static::$lang.'.actions.pick-up.done'),
            ));
    }

    protected static function returnAction(): Action
    {
        return Action::make('returnVehicle')
            ->label(__(static::$lang.'.actions.return.label'))
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('primary')
            ->visible(fn (VehicleBooking $record): bool => $record->state === BookingState::IN_USE
                && static::service()->mayHandOver(static::user(), $record))
            ->modalHeading(__(static::$lang.'.actions.return.heading'))
            ->schema([
                TextInput::make('odometer')
                    ->label(__(static::$lang.'.actions.odometer'))
                    ->numeric()
                    ->minValue(0)
                    ->suffix('km'),
                TextInput::make('fuel')
                    ->label(__(static::$lang.'.actions.fuel'))
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->suffix('%'),
                Toggle::make('damage')
                    ->label(__(static::$lang.'.actions.return.damage'))
                    ->live(),
                // Not required() here: the service names the rule (a note
                // when damage is reported) and refuses either way.
                Textarea::make('note')
                    ->label(__(static::$lang.'.actions.return.note'))
                    ->maxLength(2000)
                    ->rows(3),
                static::photosField(),
            ])
            ->action(fn (VehicleBooking $record, array $data, Action $action) => static::run(
                $action,
                fn () => static::service()->checkIn($record, static::user(), $data),
                __(static::$lang.'.actions.return.done'),
            ));
    }

    /**
     * Photos at pick-up or return (B5). Stored only by
     * VehicleBookingService::storePhoto(), which checks who may record the
     * hand-over and reads the type from the content; the browser's claim and
     * the file name are never trusted.
     */
    protected static function photosField(): FileUpload
    {
        return FileUpload::make('photos')
            ->label(__(static::$lang.'.actions.photos'))
            ->multiple()
            ->image()
            ->maxFiles(VehicleBookingService::PHOTOS_PER_STAGE)
            ->maxSize(VehicleBookingService::PHOTO_MAX_KB)
            ->acceptedFileTypes(array_keys(VehicleBookingService::PHOTO_TYPES))
            ->disk('public')
            ->directory(VehicleBookingService::PHOTO_DIRECTORY)
            ->preserveFilenames(false)
            ->preventFilePathTampering()
            ->fetchFileInformation(false)
            ->saveUploadedFileUsing(function (TemporaryUploadedFile $file, FileUpload $component, ?Model $record): string {
                if (! $record instanceof VehicleBooking) {
                    throw ValidationException::withMessages([$component->getStatePath() => [__('fleet::exceptions.booking.photo-type')]]);
                }

                try {
                    return static::service()->storePhoto($file, $record, static::user());
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages([$component->getStatePath() => $exception->errors()['photos'] ?? [$exception->getMessage()]]);
                }
            });
    }

    protected static function cancelAction(): Action
    {
        return Action::make('cancelBooking')
            ->label(__(static::$lang.'.actions.cancel.label'))
            ->icon('heroicon-o-x-mark')
            ->color('gray')
            ->visible(fn (VehicleBooking $record): bool => in_array($record->state, [BookingState::REQUESTED, BookingState::APPROVED], true)
                && static::service()->mayCancel(static::user(), $record))
            ->modalHeading(__(static::$lang.'.actions.cancel.heading'))
            ->schema(fn (VehicleBooking $record): array => static::service()->isOwnBooking(static::user(), $record)
                ? []
                : [
                    Textarea::make('reason')
                        ->label(__(static::$lang.'.actions.cancel.reason'))
                        ->maxLength(2000)
                        ->rows(3),
                ])
            ->requiresConfirmation(fn (VehicleBooking $record): bool => static::service()->isOwnBooking(static::user(), $record))
            ->action(fn (VehicleBooking $record, array $data, Action $action) => static::run(
                $action,
                fn () => static::service()->cancel($record, static::user(), $data['reason'] ?? null),
                __(static::$lang.'.actions.cancel.done'),
            ));
    }

    protected static function run(Action $action, \Closure $call, string $done): void
    {
        try {
            $call();
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();

            $action->halt();

            return;
        }

        Notification::make()->success()->title($done)->send();
    }

    protected static function service(): VehicleBookingService
    {
        return app(VehicleBookingService::class);
    }

    protected static function user(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
