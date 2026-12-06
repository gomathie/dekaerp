<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Systems365\Inventory\Models\PickBatch;
use Systems365\Inventory\Services\PickBatches;

class PickBatchInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('inventories::filament/clusters/operations/resources/pick-batch.form.sections.general'))
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('state')->badge(),
                        TextEntry::make('warehouse.name')
                            ->label(__('inventories::filament/clusters/operations/resources/pick-batch.form.warehouse')),
                        TextEntry::make('picker.name')
                            ->label(__('inventories::filament/clusters/operations/resources/pick-batch.form.picker')),
                        TextEntry::make('scheduled_at')
                            ->dateTime()
                            ->label(__('inventories::filament/clusters/operations/resources/pick-batch.form.scheduled-at')),
                        TextEntry::make('note')
                            ->label(__('inventories::filament/clusters/operations/resources/pick-batch.form.note'))
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                ViewEntry::make('pick_list')
                    ->hiddenLabel()
                    ->view('inventories::pick-list')
                    ->viewData(fn ($record = null): array => [
                        'batch' => $record,
                        'rows'  => $record instanceof PickBatch
                            ? app(PickBatches::class)->pickList($record)
                            : collect(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
