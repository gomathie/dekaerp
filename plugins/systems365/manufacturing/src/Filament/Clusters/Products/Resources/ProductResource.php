<?php

namespace Systems365\Manufacturing\Filament\Clusters\Products\Resources;

use Filament\Resources\Pages\Page;
use Systems365\Inventory\Filament\Clusters\Products\Resources\ProductResource as BaseProductResource;
use Systems365\Manufacturing\Filament\Clusters\Products;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource\Pages\CreateProduct;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource\Pages\EditProduct;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource\Pages\ListProducts;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageAttributes;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageBillsOfMaterials;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageMoves;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageQuantities;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageVariants;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource\Pages\ManageVendors;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\ProductResource\Pages\ViewProduct;
use Systems365\Manufacturing\Models\Product;
use Systems365\PluginManager\Package;

class ProductResource extends BaseProductResource
{
    protected static ?string $model = Product::class;

    protected static ?string $cluster = Products::class;

    protected static ?int $navigationSort = 1;

    public static function getRecordSubNavigation(Page $page): array
    {
        $items = [
            ViewProduct::class,
            EditProduct::class,
            ManageAttributes::class,
            ManageVariants::class,
            ManageBillsOfMaterials::class,
        ];

        if (Package::isPluginInstalled('purchases')) {
            $items[] = ManageVendors::class;
        }

        $items[] = ManageQuantities::class;
        $items[] = ManageMoves::class;

        return $page->generateNavigationItems($items);
    }

    public static function getPages(): array
    {
        $pages = [
            'index'      => ListProducts::route('/'),
            'create'     => CreateProduct::route('/create'),
            'view'       => ViewProduct::route('/{record}'),
            'edit'       => EditProduct::route('/{record}/edit'),
            'boms'       => ManageBillsOfMaterials::route('/{record}/boms'),
            'attributes' => ManageAttributes::route('/{record}/attributes'),
            'variants'   => ManageVariants::route('/{record}/variants'),
            'moves'      => ManageMoves::route('/{record}/moves'),
            'quantities' => ManageQuantities::route('/{record}/quantities'),
        ];

        if (Package::isPluginInstalled('purchases')) {
            $pages['vendors'] = ManageVendors::route('/{record}/vendors');
        }

        return $pages;
    }
}
