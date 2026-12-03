<?php

namespace Webkul\Inventory\Filament\Clusters\Operations\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Webkul\Inventory\Filament\Clusters\Operations;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Pages\CreateMaterialRequest;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Pages\EditMaterialRequest;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Pages\ListMaterialRequests;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Pages\ViewMaterialRequest;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Schemas\MaterialRequestForm;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Schemas\MaterialRequestInfolist;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Tables\MaterialRequestsTable;
use Webkul\Inventory\Models\MaterialRequest;

class MaterialRequestResource extends Resource
{
    protected static ?string $model = MaterialRequest::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 6;

    protected static ?string $cluster = Operations::class;

    public static function getModelLabel(): string
    {
        return __('inventories::filament/clusters/operations/resources/material-request.navigation.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('inventories::filament/clusters/operations/resources/material-request.navigation.title');
    }

    public static function getNavigationGroup(): string
    {
        return __('inventories::filament/clusters/operations/resources/delivery.navigation.group');
    }

    public static function form(Schema $schema): Schema
    {
        return MaterialRequestForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MaterialRequestInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MaterialRequestsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListMaterialRequests::route('/'),
            'create' => CreateMaterialRequest::route('/create'),
            'view'   => ViewMaterialRequest::route('/{record}'),
            'edit'   => EditMaterialRequest::route('/{record}/edit'),
        ];
    }
}
