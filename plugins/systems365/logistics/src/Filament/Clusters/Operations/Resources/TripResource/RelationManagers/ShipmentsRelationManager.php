<?php

namespace Systems365\Logistics\Filament\Clusters\Operations\Resources\TripResource\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Exceptions\DeliveryLinkRefused;
use Systems365\Logistics\Exceptions\InvalidShipmentTransition;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\DispatchService;
use Systems365\Logistics\Services\TripFromDeliveries;
use Systems365\Logistics\Support\InventoryLink;

class ShipmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'shipments';

    protected static string $lang = 'logistics::filament/clusters/operations/resources/trip';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __(static::$lang.'.relations.shipments.title');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('customer:id,name'))
            ->columns([
                // WP-17 (O7): the order the shipments go onto the vehicle.
                TextColumn::make('loading_sequence')
                    ->label(__('logistics::inventory-link.columns.loading-order'))
                    ->state(fn (Shipment $record): ?int => $record->pivot?->loading_sequence)
                    ->placeholder('—'),

                TextColumn::make('name')
                    ->label(__(static::$lang.'.relations.shipments.columns.number'))
                    ->searchable(),

                TextColumn::make('state')
                    ->label(__(static::$lang.'.relations.shipments.columns.state'))
                    ->badge(),

                TextColumn::make('customer.name')
                    ->label(__(static::$lang.'.relations.shipments.columns.customer'))
                    ->placeholder('—')
                    ->visibleFrom('sm'),

                TextColumn::make('total_weight_kg')
                    ->label(__(static::$lang.'.relations.shipments.columns.weight'))
                    ->numeric()
                    ->visibleFrom('md'),

                TextColumn::make('total_volume_m3')
                    ->label(__(static::$lang.'.relations.shipments.columns.volume'))
                    ->numeric()
                    ->visibleFrom('lg'),
            ])
            ->headerActions([
                // Attaching goes through DispatchService rather than the plain
                // relation: it schedules the stops and moves each shipment to
                // AwaitingPickup through ShipmentWorkflow. A bare attach would
                // leave the shipment confirmed and the trip without stops.
                AttachAction::make()
                    ->label(__(static::$lang.'.relations.shipments.actions.attach.label'))
                    ->visible(fn (): bool => Auth::user()?->can('update', $this->getOwnerRecord()) ?? false)
                    ->schema(fn (): array => [
                        Select::make('recordId')
                            ->label(__(static::$lang.'.relations.shipments.actions.attach.field'))
                            ->options(fn (): array => $this->attachableShipments())
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        /** @var Trip $trip */
                        $trip = $this->getOwnerRecord();

                        $shipment = Shipment::query()->findOrFail($data['recordId']);

                        $warnings = app(DispatchService::class)->assign($trip, [$shipment]);

                        Notification::make()
                            ->success()
                            ->title(__(static::$lang.'.relations.shipments.actions.attach.notification'))
                            ->body($warnings === [] ? null : implode(' ', $warnings))
                            ->send();
                    }),

                // WP-17 (G4, O7): several Inventory deliveries at once, each
                // becoming a confirmed shipment in the order picked.
                Action::make('addDeliveries')
                    ->label(__('logistics::inventory-link.actions.add-deliveries.label'))
                    ->icon('heroicon-o-truck')
                    ->visible(fn (): bool => (Auth::user()?->can('update', $this->getOwnerRecord()) ?? false)
                        && in_array($this->getOwnerRecord()->state, [TripState::PLANNED, TripState::ASSIGNED], true)
                        && InventoryLink::availableFor((int) $this->getOwnerRecord()->company_id))
                    ->schema(fn (): array => [
                        Select::make('operation_ids')
                            ->label(__('logistics::inventory-link.fields.deliveries'))
                            ->helperText(__('logistics::inventory-link.fields.deliveries-help'))
                            ->options(fn (): array => InventoryLink::deliveryOptions([(int) $this->getOwnerRecord()->company_id]))
                            ->multiple()
                            ->searchable()
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        try {
                            $warnings = app(TripFromDeliveries::class)->addToTrip($this->getOwnerRecord(), $data['operation_ids']);
                        } catch (DeliveryLinkRefused|InvalidShipmentTransition $e) {
                            Notification::make()->warning()->title(__('logistics::inventory-link.refused'))->body($e->getMessage())->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('logistics::inventory-link.actions.add-deliveries.notification'))
                            ->body($warnings === [] ? null : implode(' ', $warnings))
                            ->send();
                    }),
            ]);
    }

    /**
     * Confirmed shipments of this trip's company only.
     *
     * The company filter is the security boundary; the state filter matches
     * DispatchService, which refuses anything not confirmed.
     *
     * @return array<int, string>
     */
    protected function attachableShipments(): array
    {
        /** @var Trip $trip */
        $trip = $this->getOwnerRecord();

        return Shipment::query()
            ->where('company_id', $trip->company_id)
            ->where('state', ShipmentState::CONFIRMED)
            ->whereDoesntHave('trips', fn (Builder $query) => $query->whereKey($trip->getKey()))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
