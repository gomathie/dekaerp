<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource;
use Systems365\Inventory\Services\StockCounts;

class CreateStockCount extends CreateRecord
{
    protected static string $resource = StockCountResource::class;

    protected static bool $canCreateAnother = false;

    /**
     * Through the service: it checks the location and counter belong to the
     * company, numbers the count and lists the stock to count.
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(StockCounts::class)->create(
            companyId: (int) current_company_id(),
            locationId: (int) $data['location_id'],
            counterId: filled($data['counter_id'] ?? null) ? (int) $data['counter_id'] : null,
            scheduledAt: filled($data['scheduled_at'] ?? null) ? Carbon::parse($data['scheduled_at']) : null,
            note: $data['note'] ?? null,
        );
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
