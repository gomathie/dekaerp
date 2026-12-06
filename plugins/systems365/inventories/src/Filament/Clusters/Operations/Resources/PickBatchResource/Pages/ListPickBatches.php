<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Inventory\Enums\PickBatchState;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource;
use Systems365\TableViews\Filament\Components\PresetView;
use Systems365\TableViews\Filament\Concerns\HasTableViews;

class ListPickBatches extends ListRecords
{
    use HasTableViews;

    protected static string $resource = PickBatchResource::class;

    public function getPresetTableViews(): array
    {
        return [
            'draft' => PresetView::make(__('inventories::enums/pick-batch-state.draft'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('state', PickBatchState::DRAFT)),
            'in_progress' => PresetView::make(__('inventories::enums/pick-batch-state.in_progress'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('state', PickBatchState::IN_PROGRESS)),
            'done' => PresetView::make(__('inventories::enums/pick-batch-state.done'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('state', PickBatchState::DONE)),
            'cancelled' => PresetView::make(__('inventories::enums/pick-batch-state.cancelled'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('state', PickBatchState::CANCELLED)),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
