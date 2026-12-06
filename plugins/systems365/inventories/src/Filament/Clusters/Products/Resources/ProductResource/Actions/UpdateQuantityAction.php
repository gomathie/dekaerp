<?php

namespace Systems365\Inventory\Filament\Clusters\Products\Resources\ProductResource\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Filament\Clusters\Products\Resources\ProductResource;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Services\ProductStock;
use Systems365\Inventory\Settings\OperationSettings;
use Systems365\Inventory\Settings\TraceabilitySettings;
use Systems365\Inventory\Settings\WarehouseSettings;
use Systems365\Product\Models\Product as BaseProduct;

class UpdateQuantityAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'updateQuantity';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('inventories::filament/clusters/products/resources/product/actions/update-quantity.label'))
            ->modalHeading(__('inventories::filament/clusters/products/resources/product/actions/update-quantity.modal-heading'))
            ->url(function (
                BaseProduct $record,
                OperationSettings $operationSettings,
                TraceabilitySettings $traceabilitySettings,
                WarehouseSettings $warehouseSettings,
            ): ?string {
                if (
                    $operationSettings->enable_packages
                    || $warehouseSettings->enable_locations
                    || (
                        $traceabilitySettings->enable_lots_serial_numbers
                        && $record->tracking != ProductTracking::QTY
                    )
                ) {
                    return ProductResource::getUrl('quantities', ['record' => $record]);
                }

                return null;
            })
            ->schema(fn (BaseProduct $record): array => [
                Select::make('product_id')
                    ->label(__('inventories::filament/clusters/products/resources/product/actions/update-quantity.form.fields.product'))
                    ->required()
                    ->options($record->variants->pluck('name', 'id'))
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        $product = Product::find($get('product_id'));

                        $set('quantity', $product?->available_qty ?? 0);
                    })
                    ->visible((bool) $record->is_configurable),
                TextInput::make('quantity')
                    ->label(__('inventories::filament/clusters/products/resources/product/actions/update-quantity.form.fields.on-hand-qty'))
                    ->numeric()
                    ->maxValue(99999999999)
                    ->required()
                    ->live()
                    ->suffix($record->uom->name)
                    ->default(fn (): int|float => ! $record->is_configurable ? (Product::find($record->getKey())?->available_qty ?? 0) : 0),
            ])
            ->modalSubmitActionLabel(__('inventories::filament/clusters/products/resources/product/actions/update-quantity.modal-submit-action-label'))
            ->visible(fn (BaseProduct $record): bool => (bool) $record->is_storable)
            ->action(function (BaseProduct $record, array $data): void {
                $record = isset($data['product_id'])
                    ? Product::find($data['product_id'])
                    : Product::find($record->getKey());

                app(ProductStock::class)->setOnHand($record, (float) $data['quantity'], $data['location_id'] ?? null, $data);
            });
    }
}
