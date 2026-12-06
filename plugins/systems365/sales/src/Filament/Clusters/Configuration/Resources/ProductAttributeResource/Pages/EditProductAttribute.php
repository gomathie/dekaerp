<?php

namespace Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductAttributeResource\Pages;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\ProductAttributeResource\Pages\EditProductAttribute as BaseEditProductAttribute;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductAttributeResource;

class EditProductAttribute extends BaseEditProductAttribute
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
