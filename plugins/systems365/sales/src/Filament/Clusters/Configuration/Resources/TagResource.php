<?php

namespace Systems365\Sale\Filament\Clusters\Configuration\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Sale\Filament\Clusters\Configuration;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\TagResource\Pages\ListTags;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\TagResource\Schemas\TagForm;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\TagResource\Schemas\TagInfolist;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\TagResource\Tables\TagsTable;
use Systems365\Sale\Models\Tag;

class TagResource extends Resource
{
    protected static ?string $model = Tag::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?int $navigationSort = 6;

    protected static ?string $cluster = Configuration::class;

    public static function getModelLabel(): string
    {
        return __('sales::filament/clusters/configurations/resources/tag.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('sales::filament/clusters/configurations/resources/tag.navigation.title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('sales::filament/clusters/configurations/resources/tag.navigation.group');
    }

    public static function form(Schema $schema): Schema
    {
        return TagForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TagsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTags::route('/'),
        ];
    }

    public static function infolist(Schema $schema): Schema
    {
        return TagInfolist::configure($schema);
    }
}
