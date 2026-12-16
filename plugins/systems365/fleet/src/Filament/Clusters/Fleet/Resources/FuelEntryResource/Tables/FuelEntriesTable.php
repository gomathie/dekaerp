<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\FuelEntryResource\Tables;

use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Services\FuelConsumption;
use Systems365\Fleet\Support\FleetFiles;
use Systems365\Support\Filament\Tables\PeriodFilter;

class FuelEntriesTable
{
    protected const LANG = 'fleet::records';

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('filled_at')
                    ->label(__(self::LANG.'.fields.filled-at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('vehicle.registration_no')
                    ->label(__(self::LANG.'.fields.vehicle'))
                    ->description(fn (FuelEntry $record): ?string => $record->driver?->name)
                    ->searchable(),
                TextColumn::make('litres')
                    ->label(__(self::LANG.'.fields.litres'))
                    ->numeric(decimalPlaces: 2)
                    ->description(fn (FuelEntry $record): ?string => $record->fuel_type?->getLabel())
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('amount')
                    ->label(__(self::LANG.'.fields.amount'))
                    ->money(fn (FuelEntry $record): ?string => $record->currency?->code)
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('odometer')
                    ->label(__(self::LANG.'.fields.odometer'))
                    ->numeric(decimalPlaces: 1)
                    ->placeholder('—')
                    ->alignEnd()
                    ->visibleFrom('md'),
                // WP-15: litres per 100 km since the previous reading, the
                // one rule in FuelConsumption. Exact only for full tanks, so
                // the tooltip says how it is worked out.
                TextColumn::make('consumption')
                    ->label(__(self::LANG.'.fields.consumption'))
                    ->state(fn (FuelEntry $record): ?string => ($value = app(FuelConsumption::class)->sinceLastFill($record)) !== null ? number_format($value, 1) : null)
                    ->tooltip(__(self::LANG.'.fields.consumption-help'))
                    ->placeholder('—')
                    ->alignEnd()
                    ->visibleFrom('md'),
                TextColumn::make('co2')
                    ->label(__(self::LANG.'.fields.co2'))
                    ->state(fn (FuelEntry $record): string => number_format($record->co2Kg(), 1))
                    ->alignEnd()
                    ->visibleFrom('lg'),
                TextColumn::make('station')
                    ->label(__(self::LANG.'.fields.station'))
                    ->placeholder('—')
                    ->visibleFrom('lg'),
                TextColumn::make('receipt_path')
                    ->label(__(self::LANG.'.fields.receipt'))
                    ->state(fn (FuelEntry $record): ?string => $record->receipt_path ? __(self::LANG.'.fields.open-file') : null)
                    ->url(fn (FuelEntry $record): ?string => FleetFiles::url((int) $record->company_id, $record->receipt_path), shouldOpenInNewTab: true)
                    ->placeholder('—')
                    ->visibleFrom('md'),
                IconColumn::make('expense_id')
                    ->label(__(self::LANG.'.fields.expense'))
                    ->state(fn (FuelEntry $record): bool => (bool) $record->expense_id)
                    ->boolean()
                    ->visibleFrom('lg'),
            ])
            ->filters([
                PeriodFilter::make('filled_at'),
                SelectFilter::make('vehicle')
                    ->label(__(self::LANG.'.fields.vehicle'))
                    ->relationship('vehicle', 'registration_no')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                // An entry booked as a Logistics expense stays: the model
                // refuses the delete too (IsVehicleCost).
                DeleteAction::make()
                    ->hidden(fn (FuelEntry $record): bool => (bool) $record->expense_id),
            ])
            ->defaultSort('filled_at', 'desc');
    }
}
