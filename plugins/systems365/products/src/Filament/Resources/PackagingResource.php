<?php

namespace Systems365\Product\Filament\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Product\Filament\Resources\PackagingResource\Schemas\PackagingForm;
use Systems365\Product\Filament\Resources\PackagingResource\Schemas\PackagingInfolist;
use Systems365\Product\Filament\Resources\PackagingResource\Tables\PackagingsTable;
use Systems365\Product\Models\Packaging;

class PackagingResource extends Resource
{
    protected static ?string $model = Packaging::class;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return PackagingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PackagingsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PackagingInfolist::configure($schema);
    }
}
