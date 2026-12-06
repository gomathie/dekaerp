<?php

namespace Systems365\Inventory\Filament\Clusters\Products\Resources\LotResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Inventory\Filament\Clusters\Products\Resources\LotResource;
use Systems365\TableViews\Filament\Components\PresetView;
use Systems365\TableViews\Filament\Concerns\HasTableViews;

class ListLots extends ListRecords
{
    use HasTableViews;

    protected static string $resource = LotResource::class;

    /**
     * I7 (user 2026-12-02): "Expiring soon" (past the alert date) and
     * "Expired" (past removal), the lists Needs attention links to. One rule
     * each, Lot::scopeExpiringSoon() and Lot::scopeExpired().
     */
    public function getPresetTableViews(): array
    {
        return [
            'expiring' => PresetView::make(__('inventories::filament/clusters/products/resources/lot.expiry.views.expiring'))
                ->favorite()
                ->icon('heroicon-s-clock')
                ->modifyQueryUsing(fn (Builder $query) => $query->expiringSoon()),
            'expired' => PresetView::make(__('inventories::filament/clusters/products/resources/lot.expiry.views.expired'))
                ->favorite()
                ->icon('heroicon-s-exclamation-triangle')
                ->modifyQueryUsing(fn (Builder $query) => $query->expired()),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('inventories::filament/clusters/products/resources/lot/pages/list-lots.header-actions.create.label'))
                ->icon('heroicon-o-plus-circle'),
        ];
    }
}
