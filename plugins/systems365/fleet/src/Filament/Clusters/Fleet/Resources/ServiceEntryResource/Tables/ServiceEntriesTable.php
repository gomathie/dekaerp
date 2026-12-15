<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\ServiceEntryResource\Tables;

use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Systems365\Fleet\Models\ServiceEntry;
use Systems365\Fleet\Support\FleetFiles;
use Systems365\Support\Filament\Tables\PeriodFilter;

class ServiceEntriesTable
{
    protected const LANG = 'fleet::records';

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('serviced_at')
                    ->label(__(self::LANG.'.fields.serviced-at'))
                    ->date()
                    ->sortable(),
                TextColumn::make('vehicle.registration_no')
                    ->label(__(self::LANG.'.fields.vehicle'))
                    ->searchable(),
                TextColumn::make('description')
                    ->label(__(self::LANG.'.fields.description'))
                    ->description(fn (ServiceEntry $record): ?string => $record->vendor?->name)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('amount')
                    ->label(__(self::LANG.'.fields.amount'))
                    ->money(fn (ServiceEntry $record): ?string => $record->currency?->code)
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('odometer')
                    ->label(__(self::LANG.'.fields.odometer'))
                    ->numeric(decimalPlaces: 1)
                    ->placeholder('—')
                    ->alignEnd()
                    ->visibleFrom('md'),
                TextColumn::make('receipt_path')
                    ->label(__(self::LANG.'.fields.receipt'))
                    ->state(fn (ServiceEntry $record): ?string => $record->receipt_path ? __(self::LANG.'.fields.open-file') : null)
                    ->url(fn (ServiceEntry $record): ?string => FleetFiles::url((int) $record->company_id, $record->receipt_path), shouldOpenInNewTab: true)
                    ->placeholder('—')
                    ->visibleFrom('md'),
                IconColumn::make('expense_id')
                    ->label(__(self::LANG.'.fields.expense'))
                    ->state(fn (ServiceEntry $record): bool => (bool) $record->expense_id)
                    ->boolean()
                    ->visibleFrom('lg'),
            ])
            ->filters([
                PeriodFilter::make('serviced_at'),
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
                    ->hidden(fn (ServiceEntry $record): bool => (bool) $record->expense_id),
            ])
            ->defaultSort('serviced_at', 'desc');
    }
}
