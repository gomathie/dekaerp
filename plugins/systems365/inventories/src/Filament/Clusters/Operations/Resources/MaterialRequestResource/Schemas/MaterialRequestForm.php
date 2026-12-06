<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Support\Filament\Forms\Components\Repeater;
use Systems365\Support\Filament\Forms\Components\Repeater\TableColumn;

class MaterialRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('inventories::filament/clusters/operations/resources/material-request.form.sections.general'))
                    ->schema([
                        Select::make('warehouse_id')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.form.warehouse'))
                            ->relationship('warehouse', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live(),
                        Select::make('location_id')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.form.location'))
                            ->options(fn (Get $get): array => static::destinations($get('warehouse_id')))
                            ->searchable()
                            ->required(),
                        DatePicker::make('needed_on')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.form.needed-on')),
                        Textarea::make('note')
                            ->label(__('inventories::filament/clusters/operations/resources/material-request.form.note'))
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Repeater::make('lines')
                    ->relationship()
                    ->label(__('inventories::filament/clusters/operations/resources/material-request.form.lines'))
                    ->table([
                        TableColumn::make(__('inventories::filament/clusters/operations/resources/material-request.form.product')),
                        TableColumn::make(__('inventories::filament/clusters/operations/resources/material-request.form.quantity')),
                        TableColumn::make(__('inventories::filament/clusters/operations/resources/material-request.form.description')),
                    ])
                    ->schema([
                        Select::make('product_id')
                            ->relationship(
                                'product',
                                'name',
                                fn (Builder $query): Builder => $query->where('is_storable', true),
                            )
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('quantity')
                            ->numeric()
                            ->minValue(0.0001)
                            ->required(),
                        TextInput::make('description')
                            ->maxLength(255),
                    ])
                    ->minItems(1)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Destinations are internal locations of the warehouse that are outside
     * its stock tree. The stock location itself is the source of the transfer.
     *
     * @return array<int, string>
     */
    public static function destinations(mixed $warehouseId): array
    {
        if (! $warehouseId) {
            return [];
        }

        $warehouse = Warehouse::query()->find($warehouseId);
        $stockPath = $warehouse?->lotStockLocation?->parent_path;

        return Location::query()
            ->where('warehouse_id', $warehouseId)
            ->where('type', LocationType::INTERNAL)
            ->get()
            ->reject(function (Location $location) use ($stockPath): bool {
                return filled($stockPath) && str_starts_with((string) $location->parent_path, (string) $stockPath);
            })
            ->mapWithKeys(fn (Location $location): array => [$location->getKey() => $location->full_name ?? $location->name])
            ->all();
    }
}
