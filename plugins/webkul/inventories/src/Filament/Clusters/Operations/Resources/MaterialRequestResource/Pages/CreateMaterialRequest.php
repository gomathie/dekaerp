<?php

namespace Webkul\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource;
use Webkul\Support\Filament\Concerns\HandlesCrossCompanyException;

class CreateMaterialRequest extends CreateRecord
{
    use HandlesCrossCompanyException;

    protected static string $resource = MaterialRequestResource::class;

    protected ?bool $hasDatabaseTransactions = true;
}
