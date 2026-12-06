<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources;

use Filament\Resources\Pages\Page;
use Filament\Tables\Table;
use Systems365\Account\Filament\Resources\ProductResource as BaseProductResource;
use Systems365\Invoice\Filament\Clusters\Customers;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource\Pages\CreateProduct;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource\Pages\EditProduct;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource\Pages\ListProducts;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource\Pages\ManageAttributes;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource\Pages\ManageBillsOfMaterials;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource\Pages\ManageMoves;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource\Pages\ManageQuantities;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource\Pages\ManageVariants;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource\Pages\ManageVendors;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource\Pages\ViewProduct;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource\Tables\ProductsTable;
use Systems365\Invoice\Models\Product;
use Systems365\PluginManager\Package;

class ProductResource extends BaseProductResource
{
    protected static ?string $model = Product::class;

    protected static ?string $cluster = Customers::class;

    protected static bool $shouldRegisterNavigation = true;

    protected static bool $isGloballySearchable = true;

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return __('invoices::filament/clusters/customers/resources/products.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('invoices::filament/clusters/customers/resources/products.navigation.title');
    }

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

        if (Package::isPluginInstalled('purchases')) {
            $items[] = ManageVendors::class;
        }

        if (Package::isPluginInstalled('inventories')) {
            $items[] = ManageQuantities::class;
            $items[] = ManageMoves::class;
        }

        return $page->generateNavigationItems($items);
    }

    public static function table(Table $table): Table
    {
        return ProductsTable::configure(parent::table($table));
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

        if (Package::isPluginInstalled('purchases')) {
            $pages['vendors'] = ManageVendors::route('/{record}/vendors');
        }

        if (Package::isPluginInstalled('inventories')) {
            $pages['quantities'] = ManageQuantities::route('/{record}/quantities');
            $pages['moves'] = ManageMoves::route('/{record}/moves');
        }

        return $pages;
    }
}
