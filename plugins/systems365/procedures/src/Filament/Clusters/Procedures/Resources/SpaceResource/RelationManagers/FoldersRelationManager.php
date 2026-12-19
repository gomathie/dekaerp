<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Policies\SpacePolicy;
use Systems365\Procedure\Support\ProceduresAccess;

/**
 * The folders of a space (D-SOP-2), nested through a parent folder. The
 * parent list offers only this space's folders; Folder's own saving hook
 * refuses a parent in another space or a loop, whatever the request says.
 */
class FoldersRelationManager extends RelationManager
{
    protected static string $relationship = 'folders';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return ProceduresAccess::mayEdit(auth()->user(), (int) $ownerRecord->getAttribute('company_id'));
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('procedures::procedures.folders.title');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('procedures::procedures.folders.fields.name'))
                    ->required()
                    ->maxLength(120),
                Select::make('parent_id')
                    ->label(__('procedures::procedures.folders.fields.parent'))
                    ->placeholder(__('procedures::procedures.folders.fields.parent-none'))
                    ->options(fn (?Folder $record): array => Folder::withoutGlobalScopes()
                        ->where('space_id', $this->getOwnerRecord()->getKey())
                        ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->native(false),
                TextInput::make('sort')
                    ->label(__('procedures::procedures.spaces.fields.sort'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(9999)
                    ->default(0),
            ])
            ->columns(3);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('name')
                    ->label(__('procedures::procedures.folders.fields.name'))
                    ->searchable(),
                TextColumn::make('parent.name')
                    ->label(__('procedures::procedures.folders.fields.parent'))
                    ->placeholder('—'),
                TextColumn::make('procedures_count')
                    ->label(__('procedures::procedures.folders.fields.procedures'))
                    ->counts('procedures'),
                TextColumn::make('sort')
                    ->label(__('procedures::procedures.spaces.fields.sort'))
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('procedures::procedures.folders.new')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (Folder $record): bool => (bool) auth()->user()?->can('delete', $record) && SpacePolicy::isEmpty($record)),
            ]);
    }
}
