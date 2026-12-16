<?php

namespace Systems365\Logistics\Filament\Clusters\Operations\Resources\TripResource\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Services\OdometerHistory;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\DispatchService;

class TripInfolist
{
    protected static string $lang = 'logistics::filament/clusters/operations/resources/trip';

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__(static::$lang.'.infolist.summary'))
                ->columns(3)
                ->schema([
                    TextEntry::make('name')->label(__(static::$lang.'.form.fields.number')),
                    TextEntry::make('state')->label(__(static::$lang.'.table.columns.state'))->badge(),
                    TextEntry::make('company.name')->label(__(static::$lang.'.form.fields.company')),
                    TextEntry::make('vehicle.registration_no')->label(__(static::$lang.'.form.fields.vehicle'))->placeholder('—'),
                    TextEntry::make('trailer.registration_no')->label(__('logistics::trailers.fields.trailer'))->placeholder('—'),
                    TextEntry::make('driver.name')->label(__(static::$lang.'.form.fields.driver'))->placeholder('—'),
                    TextEntry::make('loading_dock')->label(__('logistics::trailers.fields.loading-dock'))->placeholder('—'),
                    TextEntry::make('dispatcher.name')->label(__(static::$lang.'.form.fields.dispatcher'))->placeholder('—'),
                ]),

            Section::make(__(static::$lang.'.infolist.schedule'))
                ->columns(3)
                ->schema([
                    TextEntry::make('planned_start_at')->label(__(static::$lang.'.form.fields.planned-start-at'))->dateTime()->placeholder('—'),
                    TextEntry::make('actual_start_at')->label(__(static::$lang.'.infolist.actual-start-at'))->dateTime()->placeholder('—'),
                    TextEntry::make('planned_end_at')->label(__(static::$lang.'.form.fields.planned-end-at'))->dateTime()->placeholder('—'),
                    TextEntry::make('actual_end_at')->label(__(static::$lang.'.infolist.actual-end-at'))->dateTime()->placeholder('—'),
                    TextEntry::make('odometer_start')->label(__(static::$lang.'.form.fields.odometer-start'))->numeric()->placeholder('—'),
                    TextEntry::make('odometer_end')->label(__(static::$lang.'.form.fields.odometer-end'))->numeric()->placeholder('—'),
                    // WP-18: the plan; the distance driven comes from GPS (D18).
                    TextEntry::make('planned_distance_km')->label(__('logistics::routing.fields.planned-distance'))->numeric(2)->suffix(' km')->placeholder('—'),
                    TextEntry::make('planned_duration_minutes')->label(__('logistics::routing.fields.planned-duration'))->numeric()->suffix(' min')->placeholder('—'),
                    TextEntry::make('routing_source')->label(__('logistics::routing.fields.routing-source'))->badge()->placeholder('—'),
                    // O3: a trip reading is warned about, not refused: the
                    // driver reads it off the dashboard after the fact, and
                    // refusing would block closing the trip. Fuel and service
                    // entries refuse (Fleet OdometerHistory::assertNotBelow).
                    TextEntry::make('odometer_warning')
                        ->hiddenLabel()
                        ->columnSpanFull()
                        ->color('warning')
                        ->icon('heroicon-o-exclamation-triangle')
                        ->state(fn (Trip $record): ?string => static::odometerWarning($record))
                        ->visible(fn (Trip $record): bool => static::odometerWarning($record) !== null),
                ]),

            // WP-15, O14: fuel bought on the road and its CO2.
            Section::make(__('logistics::vehicle-costs.trip.section'))
                ->columns(2)
                ->visible(fn (Trip $record): bool => $record->fuelEntries()->exists())
                ->schema([
                    TextEntry::make('fuel_litres')
                        ->label(__('logistics::vehicle-costs.trip.litres'))
                        ->state(fn (Trip $record): string => number_format((float) FuelEntry::withoutGlobalScopes()
                            ->where('trip_id', $record->getKey())
                            ->where('company_id', $record->company_id)
                            ->sum('litres'), 2)),
                    TextEntry::make('co2')
                        ->label(__('logistics::vehicle-costs.trip.co2'))
                        ->state(fn (Trip $record): string => number_format($record->co2Kg(), 1).' kg'),
                ]),

            Section::make(__(static::$lang.'.infolist.load'))
                ->columns(2)
                ->schema([
                    TextEntry::make('shipments_count')
                        ->label(__(static::$lang.'.table.columns.shipments'))
                        ->state(fn (Trip $record): int => $record->shipments()->count()),

                    // Shown, not enforced. Over capacity is a warning here and
                    // in DispatchService: it never blocks a dispatch (D5).
                    TextEntry::make('capacity_warnings')
                        ->label(__(static::$lang.'.infolist.capacity'))
                        ->state(fn (Trip $record): string => implode(' ', app(DispatchService::class)->capacityWarnings($record))
                            ?: __(static::$lang.'.infolist.capacity-ok'))
                        ->color(fn (Trip $record): string => app(DispatchService::class)->capacityWarnings($record) === [] ? 'success' : 'warning'),
                ]),
        ]);
    }

    /**
     * The trip's start reading against the vehicle's highest reading before
     * the trip left (its own readings excluded by looking one second
     * earlier).
     */
    public static function odometerWarning(Trip $trip): ?string
    {
        if ($trip->odometer_start === null || ! $trip->actual_start_at || ! $trip->vehicle) {
            return null;
        }

        $highest = app(OdometerHistory::class)->highestUntil($trip->vehicle, $trip->actual_start_at->copy()->subSecond());

        if (! $highest || (float) $trip->odometer_start >= $highest['km']) {
            return null;
        }

        return __('logistics::vehicle-costs.trip.odometer-lower', [
            'reading' => number_format((float) $trip->odometer_start, 1),
            'last'    => number_format($highest['km'], 1),
            'date'    => $highest['at']->toFormattedDateString(),
        ]);
    }
}
