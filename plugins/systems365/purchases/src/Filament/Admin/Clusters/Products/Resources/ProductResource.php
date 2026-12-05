<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Products\Resources;

use Filament\Resources\Pages\Page;
use Filament\Tables\Filters\QueryBuilder;
use Filament\Tables\Table;
use Systems365\Account\Filament\Resources\ProductResource as BaseProductResource;
use Systems365\Field\Filament\Traits\HasCustomFields;
use Systems365\PluginManager\Package;
use Systems365\Purchase\Filament\Admin\Clusters\Products;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages\CreateProduct;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages\EditProduct;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages\ListProducts;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages\ManageAttributes;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages\ManageBillsOfMaterials;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages\ManageMoves;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages\ManageQuantities;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages\ManageVariants;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages\ManageVendors;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages\ViewProduct;
use Systems365\Purchase\Models\Product;

class ProductResource extends BaseProductResource
{
    use HasCustomFields;

    protected static ?string $model = Product::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static bool $shouldRegisterNavigation = true;

    protected static bool $isGloballySearchable = true;

    protected static ?string $cluster = Products::class;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('purchases::filament/admin/clusters/products/resources/product.navigation.title');
    }

    public static function table(Table $table): Table
    {
        $table = parent::table($table);

        $filtered = collect($table->getFilters()['queryBuilder']->getConstraints())
            ->reject(fn ($constraint) => $constraint->getName() == 'responsible')
            ->all();

        $table = $table->filters([
            QueryBuilder::make()
                ->constraints($filtered),
        ]);

        return $table;
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        $items = [
            ViewProduct::class,
            EditProduct::class,
            ManageAttributes::class,
            ManageVariants::class,
            ManageVendors::class,
        ];

        if (Package::isPluginInstalled('manufacturing')) {
            $items[] = ManageBillsOfMaterials::class;
        }

        if (Package::isPluginInstalled('inventories')) {
            $items[] = ManageQuantities::class;
            $items[] = ManageMoves::class;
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
            'vendors'    => ManageVendors::route('/{record}/vendors'),
        ];

        if (Package::isPluginInstalled('manufacturing')) {
            $pages['boms'] = ManageBillsOfMaterials::route('/{record}/boms');
        }

        if (Package::isPluginInstalled('inventories')) {
            $pages['quantities'] = ManageQuantities::route('/{record}/quantities');
            $pages['moves'] = ManageMoves::route('/{record}/moves');
        }

        return $pages;
    }
}
