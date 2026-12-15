<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Services\AssignmentLog;
use Systems365\Fleet\Services\OdometerHistory;
use Systems365\Fleet\Services\VehicleAvailability;
use Systems365\PluginManager\Package;

class VehicleInfolist
{
    protected static string $lang = 'fleet::filament/clusters/fleet/resources/vehicle';

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__(static::$lang.'.infolist.sections.general'))
                ->columns(3)
                ->schema([
                    TextEntry::make('registration_no')->label(__(static::$lang.'.form.fields.registration-no')),
                    TextEntry::make('name')->label(__(static::$lang.'.form.fields.name'))->placeholder('—'),
                    TextEntry::make('ownership')->label(__(static::$lang.'.form.fields.ownership'))->badge(),
                    TextEntry::make('vehicleType.name')->label(__(static::$lang.'.form.fields.vehicle-type'))->placeholder('—'),
                    TextEntry::make('carrier.name')->label(__(static::$lang.'.form.fields.carrier'))->placeholder('—'),
                    TextEntry::make('defaultDriver.name')->label(__(static::$lang.'.form.fields.default-driver'))->placeholder('—'),
                    TextEntry::make('company.name')->label(__(static::$lang.'.form.fields.company')),
                    IconEntry::make('is_active')->label(__(static::$lang.'.form.fields.is-active'))->boolean(),
                    IconEntry::make('is_bookable')->label(__(static::$lang.'.form.fields.is-bookable'))->boolean(),
                ]),
            // WP-25: where the vehicle stands now, and its recent periods off
            // the road. Notes are user text: TextEntry escapes them.
            Section::make(__(static::$lang.'.downtime.section'))
                ->schema([
                    TextEntry::make('road_status')
                        ->label(__(static::$lang.'.downtime.road-status'))
                        ->state(function (Vehicle $record): string {
                            $open = app(VehicleAvailability::class)->openPeriod($record);

                            return $open
                                ? __(static::$lang.'.downtime.off-the-road-since', [
                                    'date'   => $open->starts_at->toDayDateTimeString(),
                                    'reason' => $open->reason?->getLabel() ?? '',
                                ])
                                : __(static::$lang.'.downtime.on-the-road');
                        })
                        ->badge()
                        ->color(fn (Vehicle $record): string => app(VehicleAvailability::class)->openPeriod($record) ? 'warning' : 'success'),
                    RepeatableEntry::make('recent_downtimes')
                        ->label(__(static::$lang.'.downtime.recent-periods'))
                        ->state(fn (Vehicle $record) => $record->downtimes()->latest('starts_at')->limit(10)->get())
                        ->placeholder(__(static::$lang.'.downtime.no-periods'))
                        ->columns(4)
                        ->schema([
                            TextEntry::make('starts_at')->label(__(static::$lang.'.downtime.starts-at'))->dateTime(),
                            TextEntry::make('ends_at')
                                ->label(__(static::$lang.'.downtime.ends-at'))
                                ->dateTime()
                                ->placeholder(__(static::$lang.'.downtime.still-off')),
                            TextEntry::make('reason')->label(__(static::$lang.'.downtime.reason'))->badge(),
                            TextEntry::make('notes')->label(__(static::$lang.'.downtime.notes'))->placeholder('—'),
                        ]),
                ]),
            // O3 and O4 (Logistics plan §6b): one odometer timeline and the
            // person on the road now, both read through their one service.
            Section::make(__('fleet::records.odometer.title'))
                ->schema([
                    TextEntry::make('current_driver')
                        ->label(__('fleet::records.assignments.current'))
                        ->state(fn (Vehicle $record): ?string => app(AssignmentLog::class)->openFor($record)?->driver?->name)
                        ->placeholder(__('fleet::records.assignments.nobody')),
                    RepeatableEntry::make('odometer_history')
                        ->hiddenLabel()
                        ->state(fn (Vehicle $record): array => app(OdometerHistory::class)->timeline($record, null, 15)
                            ->map(fn (array $reading): array => [
                                'at'     => $reading['at']->toDayDateTimeString(),
                                'km'     => number_format($reading['km'], 1).' km',
                                'source' => __('fleet::records.odometer.sources.'.$reading['source']),
                            ])
                            ->all())
                        ->placeholder(__('fleet::records.odometer.empty'))
                        ->columns(3)
                        ->schema([
                            TextEntry::make('at')->label(__('fleet::records.odometer.at')),
                            TextEntry::make('km')->label(__('fleet::records.fields.odometer')),
                            TextEntry::make('source')->label(__('fleet::records.odometer.source'))->badge(),
                        ]),
                ]),
            Section::make(__(static::$lang.'.infolist.sections.capacity'))
                ->columns(2)
                ->schema([
                    TextEntry::make('capacity_kg')->label(__(static::$lang.'.form.fields.capacity-kg'))->numeric()->suffix(' kg')->placeholder('—'),
                    TextEntry::make('capacity_m3')->label(__(static::$lang.'.form.fields.capacity-m3'))->numeric()->suffix(' m³')->placeholder('—'),
                ]),
            Section::make(__(static::$lang.'.infolist.sections.integrations'))
                ->columns(2)
                ->schema([
                    TextEntry::make('equipment_id')
                        ->label(__(static::$lang.'.form.fields.equipment'))
                        ->placeholder('—')
                        ->visible(fn (): bool => Package::isPluginInstalled('maintenance')),
                    TextEntry::make('telematics_device_ref')
                        ->label(__(static::$lang.'.form.fields.telematics-device-ref'))
                        ->placeholder('—'),
                    TextEntry::make('telematics_agent_id')
                        ->label(__(static::$lang.'.form.fields.telematics-agent-id'))
                        ->placeholder('—'),
                ]),
        ]);
    }
}
