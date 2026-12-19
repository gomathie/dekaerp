<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\Library;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\Policies\SpacePolicy;

class SpacesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')
                    ->label(__('procedures::procedures.spaces.fields.name'))
                    ->icon(fn (Space $record): string => Library::spaceIcon($record->icon))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('folders_count')
                    ->label(__('procedures::procedures.spaces.fields.folders'))
                    ->counts('folders'),
                TextColumn::make('sort')
                    ->label(__('procedures::procedures.spaces.fields.sort'))
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                // Hidden while the space holds a procedure (SpacePolicy):
                // the database would refuse it anyway.
                DeleteAction::make()
                    ->visible(fn (Space $record): bool => (bool) auth()->user()?->can('delete', $record) && SpacePolicy::isEmpty($record)),
            ])
            ->emptyStateHeading(__('procedures::procedures.spaces.empty.title'))
            ->emptyStateDescription(__('procedures::procedures.spaces.empty.body'));
    }
}
