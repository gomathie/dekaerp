<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\ProductAttributeResource\Pages;

use Systems365\Product\Filament\Resources\AttributeResource\Pages\ViewAttribute;
use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\ProductAttributeResource;

class ViewProductAttribute extends ViewAttribute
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
