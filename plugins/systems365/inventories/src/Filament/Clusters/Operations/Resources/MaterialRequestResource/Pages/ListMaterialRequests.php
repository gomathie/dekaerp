<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Inventory\Enums\MaterialRequestState;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource;
use Systems365\TableViews\Filament\Components\PresetView;
use Systems365\TableViews\Filament\Concerns\HasTableViews;

class ListMaterialRequests extends ListRecords
{
    use HasTableViews;

    protected static string $resource = MaterialRequestResource::class;

    public function getPresetTableViews(): array
    {
        return [
            'draft' => PresetView::make(__('inventories::enums/material-request-state.draft'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('state', MaterialRequestState::DRAFT)),
            'waiting' => PresetView::make(__('inventories::enums/material-request-state.submitted'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('state', MaterialRequestState::SUBMITTED)),
            'fulfilled' => PresetView::make(__('inventories::enums/material-request-state.fulfilled'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('state', MaterialRequestState::FULFILLED)),
            'refused' => PresetView::make(__('inventories::enums/material-request-state.refused'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('state', MaterialRequestState::REFUSED)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
