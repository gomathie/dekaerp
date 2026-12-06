<?php

namespace Systems365\Partner\Filament\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Partner\Filament\Resources\IndustryResource\Schemas\IndustryForm;
use Systems365\Partner\Filament\Resources\IndustryResource\Tables\IndustriesTable;
use Systems365\Partner\Models\Industry;

class IndustryResource extends Resource
{
    protected static ?string $model = Industry::class;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationLabel(): string
    {
        return __('partners::filament/resources/industry.navigation.title');
    }

    public static function form(Schema $schema): Schema
    {
        return IndustryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return IndustriesTable::configure($table);
    }
}
