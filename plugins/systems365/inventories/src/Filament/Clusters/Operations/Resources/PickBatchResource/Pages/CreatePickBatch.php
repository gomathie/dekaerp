<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource;
use Systems365\Support\Filament\Concerns\HandlesCrossCompanyException;

class CreatePickBatch extends CreateRecord
{
    use HandlesCrossCompanyException;

    protected static string $resource = PickBatchResource::class;

    protected ?bool $hasDatabaseTransactions = true;
}
