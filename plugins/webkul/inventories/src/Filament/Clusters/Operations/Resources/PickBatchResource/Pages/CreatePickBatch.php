<?php

namespace Webkul\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Webkul\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource;
use Webkul\Support\Filament\Concerns\HandlesCrossCompanyException;

class CreatePickBatch extends CreateRecord
{
    use HandlesCrossCompanyException;

    protected static string $resource = PickBatchResource::class;

    protected ?bool $hasDatabaseTransactions = true;
}
