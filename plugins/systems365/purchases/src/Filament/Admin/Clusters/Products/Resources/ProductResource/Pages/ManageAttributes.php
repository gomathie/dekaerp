<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource\Pages;

use Systems365\Product\Filament\Resources\ProductResource\Pages\ManageAttributes as BaseManageAttributes;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource;
use Systems365\Purchase\Settings\ProductSettings;

class ManageAttributes extends BaseManageAttributes
{
    protected static string $resource = ProductResource::class;

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $canAccess = parent::canAccess($parameters);

        if (! $canAccess) {
            return false;
        }

        return settings(ProductSettings::class)->enable_variants;
    }
}
