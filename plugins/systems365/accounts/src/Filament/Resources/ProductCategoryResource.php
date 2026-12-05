<?php

namespace Systems365\Account\Filament\Resources;

use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Systems365\Account\Filament\Resources\ProductCategoryResource\Pages\CreateProductCategory;
use Systems365\Account\Filament\Resources\ProductCategoryResource\Pages\EditProductCategory;
use Systems365\Account\Filament\Resources\ProductCategoryResource\Pages\ListProductCategories;
use Systems365\Account\Filament\Resources\ProductCategoryResource\Pages\ManageProducts;
use Systems365\Account\Filament\Resources\ProductCategoryResource\Pages\ViewProductCategory;
use Systems365\Account\Filament\Resources\ProductCategoryResource\Schemas\ProductCategoryForm;
use Systems365\Account\Models\Category;
use Systems365\Product\Filament\Resources\CategoryResource as BaseProductCategoryResource;

class ProductCategoryResource extends BaseProductCategoryResource
{
    protected static ?string $model = Category::class;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return ProductCategoryForm::configure($schema);
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewProductCategory::class,
            EditProductCategory::class,
            ManageProducts::class,
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index'    => ListProductCategories::route('/'),
            'create'   => CreateProductCategory::route('/create'),
            'view'     => ViewProductCategory::route('/{record}'),
            'edit'     => EditProductCategory::route('/{record}/edit'),
            'products' => ManageProducts::route('/{record}/products'),
        ];
    }
}
