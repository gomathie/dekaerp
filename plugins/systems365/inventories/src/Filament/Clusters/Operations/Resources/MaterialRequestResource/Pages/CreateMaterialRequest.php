<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource;
use Systems365\Support\Filament\Concerns\HandlesCrossCompanyException;

class CreateMaterialRequest extends CreateRecord
{
    use HandlesCrossCompanyException;

    protected static string $resource = MaterialRequestResource::class;

    protected ?bool $hasDatabaseTransactions = true;
}
