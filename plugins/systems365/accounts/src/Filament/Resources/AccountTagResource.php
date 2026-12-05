<?php

namespace Systems365\Account\Filament\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Account\Filament\Resources\AccountTagResource\Pages\ListAccountTags;
use Systems365\Account\Filament\Resources\AccountTagResource\Schemas\AccountTagForm;
use Systems365\Account\Filament\Resources\AccountTagResource\Schemas\AccountTagInfolist;
use Systems365\Account\Filament\Resources\AccountTagResource\Tables\AccountTagsTable;
use Systems365\Account\Models\Tag;

class AccountTagResource extends Resource
{
    protected static ?string $model = Tag::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return AccountTagForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AccountTagsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AccountTagInfolist::configure($schema);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAccountTags::route('/'),
        ];
    }
}
