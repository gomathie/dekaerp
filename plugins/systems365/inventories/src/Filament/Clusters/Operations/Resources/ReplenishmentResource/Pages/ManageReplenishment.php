<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\ReplenishmentResource\Pages;

use Filament\Resources\Pages\ManageRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Inventory\Enums\OrderPointTrigger;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\ReplenishmentResource;
use Systems365\TableViews\Filament\Components\PresetView;
use Systems365\TableViews\Filament\Concerns\HasTableViews;

class ManageReplenishment extends ManageRecords
{
    use HasTableViews;

    protected static string $resource = ReplenishmentResource::class;

    /**
     * Replenishment is unfinished upstream and hidden from navigation, yet it
     * still opened by direct URL and errored there (upstream bb50e2bbc).
     */
    public function mount(): void
    {
        abort(404);
    }

    public function getTitle(): string|Htmlable
    {
        return __('inventories::filament/clusters/operations/resources/replenishment/pages/manage-replenishment.title');
    }

    public function getPresetTableViews(): array
    {
        return [
            'trigger_manual' => PresetView::make(__('inventories::filament/clusters/operations/resources/replenishment/pages/manage-replenishment.tabs.trigger-manual'))
                ->favorite()
                ->icon('heroicon-s-building-office')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('trigger', OrderPointTrigger::MANUAL)),

            'trigger_automatic' => PresetView::make(__('inventories::filament/clusters/operations/resources/replenishment/pages/manage-replenishment.tabs.trigger-automatic'))
                ->favorite()
                ->icon('heroicon-s-building-office')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('trigger', OrderPointTrigger::AUTOMATIC)),
        ];
    }
}
