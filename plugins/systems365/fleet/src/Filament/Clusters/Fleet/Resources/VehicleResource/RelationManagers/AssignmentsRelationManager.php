<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource\RelationManagers;

use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleAssignment;
use Systems365\Fleet\Services\AssignmentLog;
use Systems365\Fleet\Support\FleetAccess;

/**
 * The vehicle's driver history (Logistics plan §6b O4): who drove it when,
 * and who is planned to. Every change goes through AssignmentLog, which
 * repeats the permission and company checks; the same permission as the
 * vehicle (view to see, update to change), not a second one.
 */
class AssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'assignments';

    protected const LANG = 'fleet::records';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (bool) auth()->user()?->can('view', $ownerRecord)
            && FleetAccess::enabledFor((int) $ownerRecord->getAttribute('company_id'));
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __(self::LANG.'.assignments.title');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('driver:id,name'))
            ->columns([
                TextColumn::make('driver.name')
                    ->label(__(self::LANG.'.fields.driver')),
                TextColumn::make('started_at')
                    ->label(__(self::LANG.'.fields.started-at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('ended_at')
                    ->label(__(self::LANG.'.fields.ended-at'))
                    ->dateTime()
                    ->placeholder(fn (VehicleAssignment $record): string => $record->is_planned
                        ? __(self::LANG.'.assignments.planned')
                        : __(self::LANG.'.assignments.on-the-road')),
                IconColumn::make('is_planned')
                    ->label(__(self::LANG.'.fields.planned'))
                    ->boolean(),
                TextColumn::make('trip_id')
                    ->label(__(self::LANG.'.fields.trip'))
                    ->state(fn (VehicleAssignment $record): ?string => $record->trip_id ? '#'.$record->trip_id : null)
                    ->placeholder('—'),
            ])
            ->headerActions([
                Action::make('assign')
                    ->label(__(self::LANG.'.assignments.assign'))
                    ->icon('heroicon-o-user-plus')
                    ->visible(fn (): bool => $this->mayChange())
                    ->schema([
                        Select::make('driver_id')
                            ->label(__(self::LANG.'.fields.driver'))
                            ->options(fn (): array => $this->driverOptions())
                            ->searchable()
                            ->required(),
                        DateTimePicker::make('started_at')
                            ->label(__(self::LANG.'.fields.started-at'))
                            ->native(false)
                            ->seconds(false)
                            ->default(now())
                            ->maxDate(now())
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        app(AssignmentLog::class)->assign($this->vehicle(), $this->driver($data['driver_id']), Carbon::parse($data['started_at']));

                        Notification::make()->success()->title(__(self::LANG.'.assignments.saved'))->send();
                    }),
                Action::make('plan')
                    ->label(__(self::LANG.'.assignments.plan'))
                    ->icon('heroicon-o-calendar')
                    ->color('gray')
                    ->visible(fn (): bool => $this->mayChange())
                    ->schema([
                        Select::make('driver_id')
                            ->label(__(self::LANG.'.fields.driver'))
                            ->options(fn (): array => $this->driverOptions())
                            ->searchable()
                            ->required(),
                        DateTimePicker::make('started_at')
                            ->label(__(self::LANG.'.assignments.from'))
                            ->native(false)
                            ->seconds(false)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        app(AssignmentLog::class)->plan($this->vehicle(), $this->driver($data['driver_id']), Carbon::parse($data['started_at']));

                        Notification::make()->success()->title(__(self::LANG.'.assignments.saved'))->send();
                    }),
            ])
            ->recordActions([
                Action::make('start')
                    ->label(__(self::LANG.'.assignments.start'))
                    ->icon('heroicon-o-play')
                    ->visible(fn (VehicleAssignment $record): bool => $record->is_planned && $record->ended_at === null && $this->mayChange())
                    ->requiresConfirmation()
                    ->action(fn (VehicleAssignment $record) => app(AssignmentLog::class)->start($record)),
                Action::make('end')
                    ->label(__(self::LANG.'.assignments.end'))
                    ->icon('heroicon-o-stop')
                    ->color('danger')
                    ->visible(fn (VehicleAssignment $record): bool => $record->ended_at === null && $this->mayChange())
                    ->requiresConfirmation()
                    ->action(fn (VehicleAssignment $record) => app(AssignmentLog::class)->end($record)),
            ])
            ->defaultSort('started_at', 'desc');
    }

    protected function mayChange(): bool
    {
        return (bool) auth()->user()?->can('update', $this->getOwnerRecord());
    }

    protected function vehicle(): Vehicle
    {
        /** @var Vehicle $vehicle */
        $vehicle = $this->getOwnerRecord();

        return $vehicle;
    }

    /**
     * Scoped and held to the vehicle's company: an id typed into the request
     * for another company's driver is not found.
     */
    protected function driver(mixed $id): Driver
    {
        return Driver::query()->where('company_id', $this->vehicle()->company_id)->findOrFail((int) $id);
    }

    /**
     * @return array<int, string>
     */
    protected function driverOptions(): array
    {
        return Driver::query()
            ->where('company_id', $this->vehicle()->company_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
