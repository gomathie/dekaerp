<?php

namespace Systems365\Inventory\Filament\Clusters\Products\Resources\LotResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Systems365\Inventory\Filament\Clusters\Products\Resources\LotResource;
use Systems365\Support\Filament\Concerns\HandlesCrossCompanyException;

class CreateLot extends CreateRecord
{
    use HandlesCrossCompanyException;

    protected static string $resource = LotResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    public function getSubNavigation(): array
    {
        if (filled($cluster = static::getCluster())) {
            return $this->generateNavigationItems($cluster::getClusteredComponents());
        }

        return [];
    }
}
