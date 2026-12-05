<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxGroupResource\Pages;

use Systems365\Account\Filament\Resources\TaxGroupResource\Pages\CreateTaxGroup as BaseCreateTaxGroup;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxGroupResource;

class CreateTaxGroup extends BaseCreateTaxGroup
{
    protected static string $resource = TaxGroupResource::class;

    public function getSubNavigation(): array
    {
        if (filled($cluster = static::getCluster())) {
            return $this->generateNavigationItems($cluster::getClusteredComponents());
        }

        return [];
    }
}
