<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\InternalResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\InternalResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\OperationResource;
use Systems365\TableViews\Filament\Concerns\HasTableViews;

class ListInternals extends ListRecords
{
    use HasTableViews;

    protected static string $resource = InternalResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('inventories::filament/clusters/operations/resources/internal.navigation.title');
    }

    public function getPresetTableViews(): array
    {
        return OperationResource::getPresetTableViews();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('inventories::filament/clusters/operations/resources/internal/pages/list-internals.header-actions.create.label'))
                ->icon('heroicon-o-plus-circle'),
        ];
    }
}
