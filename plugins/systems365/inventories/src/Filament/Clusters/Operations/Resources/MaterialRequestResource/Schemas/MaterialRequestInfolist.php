<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MaterialRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('inventories::filament/clusters/operations/resources/material-request.form.sections.general'))
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('state')->badge(),
                        TextEntry::make('warehouse.name')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.form.warehouse')),
                        TextEntry::make('location.full_name')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.form.location')),
                        TextEntry::make('needed_on')
                            ->date()
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.form.needed-on')),
                        TextEntry::make('requester.name')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.infolist.requester')),
                        TextEntry::make('decider.name')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.infolist.decider')),
                        TextEntry::make('operation.name')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.infolist.transfer')),
                        TextEntry::make('purchase_order_id')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.infolist.purchase')),
                        TextEntry::make('refusal_reason')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.infolist.refusal')),
                        TextEntry::make('unordered_reason')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.infolist.unordered')),
                        TextEntry::make('note')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.form.note'))
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                RepeatableEntry::make('lines')
                    ->label(__('inventories::filament/clusters/operations/resources/material-request.form.lines'))
                    ->schema([
                        TextEntry::make('product.name')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.form.product')),
                        TextEntry::make('quantity')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.form.quantity')),
                        TextEntry::make('transfer_quantity')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.infolist.transfer-quantity')),
                        TextEntry::make('purchase_quantity')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.infolist.purchase-quantity')),
                        TextEntry::make('description')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.form.description')),
                    ])
                    ->columns(5)
                    ->columnSpanFull(),
            ]);
    }
}
