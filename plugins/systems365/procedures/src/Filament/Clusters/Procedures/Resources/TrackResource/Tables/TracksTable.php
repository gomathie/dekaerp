<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Tracks of the current company (TrackResource::getEloquentQuery). No bulk
 * delete: a track is deleted from its own page, through Training.
 */
class TracksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('procedures::training.table.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('items_count')
                    ->label(__('procedures::training.table.procedures'))
                    ->counts('items'),
                TextColumn::make('assignees_count')
                    ->label(__('procedures::training.table.people'))
                    ->counts('assignees'),
            ])
            ->defaultSort('name')
            ->emptyStateHeading(__('procedures::training.table.empty'))
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
