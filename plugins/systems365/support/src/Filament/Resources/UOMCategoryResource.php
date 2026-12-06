<?php

namespace Systems365\Support\Filament\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Support\Enums\NavigationGroup;
use Systems365\Support\Enums\UOMType;
use Systems365\Support\Filament\Resources\UOMCategoryResource\Pages\CreateUOMCategory;
use Systems365\Support\Filament\Resources\UOMCategoryResource\Pages\EditUOMCategory;
use Systems365\Support\Filament\Resources\UOMCategoryResource\Pages\ListUOMCategories;
use Systems365\Support\Filament\Resources\UOMCategoryResource\Pages\ViewUOMCategory;
use Systems365\Support\Filament\Resources\UOMCategoryResource\Schemas\UOMCategoryForm;
use Systems365\Support\Filament\Resources\UOMCategoryResource\Tables\UOMCategoriesTable;
use Systems365\Support\Models\UOMCategory;

class UOMCategoryResource extends Resource
{
    protected static ?string $model = UOMCategory::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-scale';

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Setting;
    }

    public static function getNavigationLabel(): string
    {
        return __('support::filament/resources/uom-category.navigation.title');
    }

    public static function getReferenceRowAttributes(Get $get): array
    {
        return static::isReferenceType($get('type'))
            ? ['style' => 'font-weight: 700;']
            : [];
    }

    public static function isReferenceType(mixed $type): bool
    {
        if (! $type instanceof UOMType) {
            $type = UOMType::tryFrom((string) $type);
        }

        return $type === UOMType::REFERENCE;
    }

    public static function form(Schema $schema): Schema
    {
        return UOMCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UOMCategoriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListUOMCategories::route('/'),
            'create' => CreateUOMCategory::route('/create'),
            'view'   => ViewUOMCategory::route('/{record}'),
            'edit'   => EditUOMCategory::route('/{record}/edit'),
        ];
    }
}
