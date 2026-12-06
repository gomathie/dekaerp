<?php

namespace Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductAttributeResource\Pages;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\ProductAttributeResource\Pages\CreateProductAttribute as BaseCreateProductAttribute;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductAttributeResource;

class CreateProductAttribute extends BaseCreateProductAttribute
{
    protected static string $resource = ProductAttributeResource::class;

    public function getSubNavigation(): array
    {
        if (filled($cluster = static::getCluster())) {
            return $this->generateNavigationItems($cluster::getClusteredComponents());
        }

        return [];
    }
}
