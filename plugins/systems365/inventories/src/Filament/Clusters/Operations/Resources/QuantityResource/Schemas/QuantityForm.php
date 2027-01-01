<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\QuantityResource\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\QuantityResource;
use Systems365\Inventory\Filament\Clusters\Products\Resources\LotResource;
use Systems365\Inventory\Filament\Clusters\Products\Resources\PackageResource;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\Warehouse;

class QuantityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('location_id')
                    ->label(__('inventories::filament/clusters/operations/resources/quantity.form.fields.location'))
                    ->relationship(
                        name: 'location',
                        titleAttribute: 'full_name',
                        modifyQueryUsing: fn (Builder $query) => $query->where('type', LocationType::INTERNAL),
                    )
                    ->searchable()
                    ->preload()
                    ->required()
                    ->default(fn (): ?int => Warehouse::where('company_id', current_company_id())->first()?->lot_stock_location_id)
                    ->visible(QuantityResource::getWarehouseSettings()->enable_locations),
                Select::make('product_id')
                    ->label(__('inventories::filament/clusters/operations/resources/quantity.form.fields.product'))
                    ->relationship(
                        name: 'product',
                        titleAttribute: 'name',
                        // UF-045f (upstream #1702): the relation includes archived
                        // (soft-deleted) products for old rows; never offer one for new stock.
                        modifyQueryUsing: fn (Builder $query) => $query->withoutTrashed()->where('is_storable', true)->whereNull('is_configurable'),
                    )
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Set $set, Get $get) {
                        $set('lot_id', null);
                    }),
                Select::make('lot_id')
                    ->label(__('inventories::filament/clusters/operations/resources/quantity.form.fields.lot'))
                    ->relationship(
                        name: 'lot',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query, Get $get) => $query->where('product_id', $get('product_id')),
                    )
                    ->searchable()
                    ->preload()
                    ->createOptionForm(fn (Schema $schema): Schema => LotResource::form($schema))
                    ->createOptionAction(function (Action $action, Get $get) {
                        $action
                            ->mutateDataUsing(function (array $data) use ($get): array {
                                $data['product_id'] = $get('product_id');

                                return $data;
                            });
                    })
                    ->visible(function (Get $get): bool {
                        if (! QuantityResource::getTraceabilitySettings()->enable_lots_serial_numbers) {
                            return false;
                        }

                        $product = Product::find($get('product_id'));

                        if (! $product) {
                            return false;
                        }

                        return $product->tracking === ProductTracking::LOT;
                    }),
                Select::make('package_id')
                    ->label(__('inventories::filament/clusters/operations/resources/quantity.form.fields.package'))
                    ->relationship('package', 'name')
                    ->searchable()
                    ->preload()
                    ->createOptionForm(fn (Schema $schema): Schema => PackageResource::form($schema))
                    ->visible(QuantityResource::getOperationSettings()->enable_packages),
                TextInput::make('counted_quantity')
                    ->label(__('inventories::filament/clusters/operations/resources/quantity.form.fields.counted-qty'))
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(99999999999)
                    ->default(0)
                    ->required(),
                // U58 (2026-12-01): one step for a simple stock update. On by
                // default; off keeps the old two-step count (Apply per row).
                Toggle::make('apply_now')
                    ->label(__('inventories::filament/clusters/operations/resources/quantity.form.fields.apply-now'))
                    ->helperText(__('inventories::filament/clusters/operations/resources/quantity.form.fields.apply-now-help'))
                    ->default(true)
                    ->visible(fn (string $operation): bool => $operation === 'create'),
                // Hidden on create: Add Quantity replaced it with the annual
                // inventory date before saving, so what was typed was dropped.
                DatePicker::make('scheduled_at')
                    ->label(__('inventories::filament/clusters/operations/resources/quantity.form.fields.scheduled-at'))
                    ->hidden(fn (string $operation): bool => $operation === 'create')
                    ->native(false)
                    ->default(now()->setDay(QuantityResource::getOperationSettings()->annual_inventory_day)->setMonth(QuantityResource::getOperationSettings()->annual_inventory_month)),
            ])
            ->columns(1);
    }
}
