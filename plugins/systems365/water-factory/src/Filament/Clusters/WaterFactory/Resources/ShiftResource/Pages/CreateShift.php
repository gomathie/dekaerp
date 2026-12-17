<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

class CreateShift extends CreateRecord
{
    protected static string $resource = ShiftResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        WaterFactoryAccess::ensureEnabled((int) ($data['company_id'] ?? current_company_id()));

        $data['state'] = ShiftState::DRAFT;
        $data['company_id'] = $data['company_id'] ?? current_company_id();
        $data['operator_id'] = auth()->id();
        $data['shift_key'] = now()->parse($data['produced_on'])->format('Ymd').'-'.$data['shift_name'];

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
