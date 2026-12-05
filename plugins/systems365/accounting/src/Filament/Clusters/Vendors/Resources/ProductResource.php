<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources;

use Filament\Resources\Pages\Page;
use Systems365\Account\Filament\Resources\ProductResource as BaseProductResource;
use Systems365\Accounting\Filament\Clusters\Vendors;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\ProductResource\Pages\CreateProduct;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\ProductResource\Pages\EditProduct;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\ProductResource\Pages\ListProducts;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\ProductResource\Pages\ManageAttributes;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\ProductResource\Pages\ManageBillsOfMaterials;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\ProductResource\Pages\ManageVariants;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\ProductResource\Pages\ViewProduct;
use Systems365\Accounting\Models\Product;
use Systems365\Field\Filament\Traits\HasCustomFields;
use Systems365\PluginManager\Package;

class ProductResource extends BaseProductResource
{
    use HasCustomFields;

    protected static ?string $model = Product::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static bool $shouldRegisterNavigation = true;

    protected static bool $isGloballySearchable = true;

    protected static ?int $navigationSort = 5;

    protected static ?string $cluster = Vendors::class;

    public static function getRecordSubNavigation(Page $page): array
    {
        $items = [
            ViewProduct::class,
            EditProduct::class,
            ManageAttributes::class,
            ManageVariants::class,
        ];

        if (Package::isPluginInstalled('manufacturing')) {
            $items[] = ManageBillsOfMaterials::class;
        }

        return $page->generateNavigationItems($items);
    }

    public static function getPages(): array
    {
        $pages = [
            'index'      => ListProducts::route('/'),
            'create'     => CreateProduct::route('/create'),
            'view'       => ViewProduct::route('/{record}'),
            'edit'       => EditProduct::route('/{record}/edit'),
            'attributes' => ManageAttributes::route('/{record}/attributes'),
            'variants'   => ManageVariants::route('/{record}/variants'),
        ];

        if (Package::isPluginInstalled('manufacturing')) {
            $pages['boms'] = ManageBillsOfMaterials::route('/{record}/boms');
        }

        return $pages;
    }
}
