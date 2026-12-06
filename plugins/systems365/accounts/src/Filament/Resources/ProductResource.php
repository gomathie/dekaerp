<?php

namespace Systems365\Account\Filament\Resources;

use Filament\Resources\Pages\Page;
use Systems365\Account\Filament\Resources\ProductResource\Pages\CreateProduct;
use Systems365\Account\Filament\Resources\ProductResource\Pages\EditProduct;
use Systems365\Account\Filament\Resources\ProductResource\Pages\ListProducts;
use Systems365\Account\Filament\Resources\ProductResource\Pages\ManageAttributes;
use Systems365\Account\Filament\Resources\ProductResource\Pages\ManageVariants;
use Systems365\Account\Filament\Resources\ProductResource\Pages\ViewProduct;
use Systems365\Account\Models\Product;
use Systems365\Product\Filament\Resources\ProductResource as BaseProductResource;

class ProductResource extends BaseProductResource
{
    protected static ?string $model = Product::class;

    protected static bool $shouldRegisterNavigation = false;

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewProduct::class,
            EditProduct::class,
            ManageAttributes::class,
            ManageVariants::class,
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index'      => ListProducts::route('/'),
            'create'     => CreateProduct::route('/create'),
            'view'       => ViewProduct::route('/{record}'),
            'edit'       => EditProduct::route('/{record}/edit'),
            'attributes' => ManageAttributes::route('/{record}/attributes'),
            'variants'   => ManageVariants::route('/{record}/variants'),
        ];
    }
}
