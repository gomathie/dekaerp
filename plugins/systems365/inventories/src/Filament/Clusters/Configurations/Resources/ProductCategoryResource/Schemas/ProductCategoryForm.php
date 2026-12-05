<?php

namespace Systems365\Inventory\Filament\Clusters\Configurations\Resources\ProductCategoryResource\Schemas;

use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Systems365\Inventory\Models\ValuationLayer;
use Systems365\Inventory\Settings\WarehouseSettings;
use Systems365\Product\Filament\Resources\CategoryResource;

class ProductCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        $schema = CategoryResource::form($schema);

        $components = $schema->getComponents();

        $childComponents = $components[1]->getDefaultChildComponents();

        // FIFO or average cost per category (INV-D2, user 2026-12-02); empty
        // follows the parent, so the company's root category sets the default.
        $childComponents[] = Section::make(__('inventories::filament/clusters/configurations/resources/product-category.costing.title'))
            ->schema([
                Select::make('cost_method')
                    ->label(__('inventories::filament/clusters/configurations/resources/product-category.costing.cost-method'))
                    ->options([
                        ValuationLayer::AVERAGE => __('inventories::filament/clusters/configurations/resources/product-category.costing.methods.average'),
                        ValuationLayer::FIFO    => __('inventories::filament/clusters/configurations/resources/product-category.costing.methods.fifo'),
                    ])
                    ->placeholder(__('inventories::filament/clusters/configurations/resources/product-category.costing.inherited'))
                    ->helperText(__('inventories::filament/clusters/configurations/resources/product-category.costing.help'))
                    ->native(false),
            ]);

        $childComponents[] = Section::make(__('inventories::filament/clusters/configurations/resources/product-category.form.sections.inventory.title'))
            ->schema([
                Fieldset::make(__('inventories::filament/clusters/configurations/resources/product-category.form.sections.inventory.fieldsets.logistics.title'))
                    ->schema([
                        Select::make('routes')
                            ->label(__('inventories::filament/clusters/configurations/resources/product-category.form.sections.inventory.fieldsets.logistics.fields.routes'))
                            ->relationship('routes', 'name')
                            ->searchable()
                            ->preload()
                            ->multiple(),
                    ])
                    ->columns(1),
            ])
            ->visible(fn (WarehouseSettings $settings) => $settings->enable_multi_steps_routes);

        $components[1]->childComponents($childComponents);

        $schema->components($components);

        return $schema;
    }
}
