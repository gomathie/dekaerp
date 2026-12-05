<?php

namespace Systems365\Inventory\Filament\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Collection;
use Systems365\Inventory\Enums\OperationType as OperationTypeEnum;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\WarehouseResource;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Models\Warehouse;

class OperationTypeOverviewWidget extends Widget
{
    protected string $view = 'inventories::filament.widgets.operation-type-overview-widget';

    protected int|string|array $columnSpan = 'full';

    public string $activeTab = 'all';

    public function getOperationTypes(): Collection
    {
        return OperationType::query()
            ->whereIn('type', static::getVisibleTypes())
            ->when(
                $this->activeTab !== 'all',
                fn ($query) => $query->where('type', $this->activeTab),
            )
            ->with('warehouse')
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }

    /**
     * A company with no warehouse has no receipt or delivery types, so this
     * dashboard used to be blank with no reason given (CR-6 check,
     * 2026-12-04). The empty state says why. Counted for the current company
     * only, read past CompanyScope by its id, as warehouseAttention() does.
     */
    public function hasNoWarehouse(): bool
    {
        $companyId = current_company_id();

        return $companyId !== null && Warehouse::countForCompany($companyId) === 0;
    }

    /**
     * The empty state's button, only for someone who may create a warehouse.
     */
    public function createWarehouseUrl(): ?string
    {
        return WarehouseResource::canCreate() ? WarehouseResource::getUrl('create') : null;
    }

    /**
     * @return array<int, OperationTypeEnum>
     */
    public static function getVisibleTypes(): array
    {
        return [
            OperationTypeEnum::INCOMING,
            OperationTypeEnum::OUTGOING,
            OperationTypeEnum::INTERNAL,
        ];
    }
}
