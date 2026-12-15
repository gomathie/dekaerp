<?php

namespace Systems365\Logistics\Filament\Clusters\Operations\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Exceptions\DeliveryLinkRefused;
use Systems365\Logistics\Exceptions\InvalidShipmentTransition;
use Systems365\Logistics\Filament\Clusters\Operations;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\TripResource;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\TripFromDeliveries;
use Systems365\Logistics\Support\InventoryLink;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Support\Services\CompanyContext;

/**
 * One screen for the dispatcher: what still needs a trip, what is moving, and
 * what is late.
 *
 * Deliberately a paginated table per tab rather than a drag-and-drop board.
 * A company with thousands of open shipments cannot render them all, and the
 * plan rules drag and drop out for this package.
 *
 * Rows are company-scoped by CompanyScope on the model; nothing here removes
 * that scope.
 */
class DispatchBoard extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-group';

    protected static ?int $navigationSort = 3;

    protected static ?string $cluster = Operations::class;

    protected static string $lang = 'logistics::filament/clusters/operations/pages/dispatch-board';

    protected string $view = 'logistics::filament.pages.dispatch-board';

    public ?string $activeTab = 'unassigned';

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.title');
    }

    public function getTitle(): string
    {
        return __(static::$lang.'.title');
    }

    /**
     * Both permissions, not either.
     *
     * Shield generates `page_logistics_dispatch_board` automatically, and that
     * is what grants the screen. But the board renders shipment data, so a user
     * who may open the page still must be allowed to see shipments - otherwise
     * the page permission alone would leak customer names and destinations to
     * someone denied the shipment list. The per-company switch hides it like
     * every other Logistics screen.
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return ($user?->can('page_logistics_dispatch_board') ?? false)
            && ($user?->can('view_any_logistics_shipment') ?? false)
            && LogisticsAccess::enabledForCurrent();
    }

    /**
     * WP-17 (G4, O7): a trip from several Inventory deliveries at once, with
     * vehicle, trailer, driver and loading dock; the capacity check runs as
     * for any trip. TripFromDeliveries checks every rule again.
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('tripFromDeliveries')
                ->label(__('logistics::inventory-link.actions.trip-from-deliveries.label'))
                ->icon('heroicon-o-truck')
                ->visible(fn (): bool => $this->deliveryCompanyId() !== null
                    && (auth()->user()?->can('create', Trip::class) ?? false)
                    && (auth()->user()?->can('create', Shipment::class) ?? false))
                ->schema(fn (): array => [
                    Select::make('operation_ids')
                        ->label(__('logistics::inventory-link.fields.deliveries'))
                        ->helperText(__('logistics::inventory-link.fields.deliveries-help'))
                        ->options(fn (): array => InventoryLink::deliveryOptions([(int) $this->deliveryCompanyId()]))
                        ->multiple()
                        ->searchable()
                        ->required(),
                    Select::make('vehicle_id')
                        ->label(__('logistics::filament/clusters/operations/resources/trip.form.fields.vehicle'))
                        ->options(fn (): array => $this->vehicleOptions(trailers: false))
                        ->searchable(),
                    Select::make('trailer_id')
                        ->label(__('logistics::trailers.fields.trailer'))
                        ->options(fn (): array => $this->vehicleOptions(trailers: true))
                        ->searchable(),
                    Select::make('driver_id')
                        ->label(__('logistics::filament/clusters/operations/resources/trip.form.fields.driver'))
                        ->options(fn (): array => Driver::query()
                            ->where('company_id', $this->deliveryCompanyId())
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable(),
                    DateTimePicker::make('planned_start_at')
                        ->label(__('logistics::filament/clusters/operations/resources/trip.form.fields.planned-start-at'))
                        ->native(false),
                    TextInput::make('loading_dock')
                        ->label(__('logistics::trailers.fields.loading-dock'))
                        ->maxLength(255),
                ])
                ->action(function (array $data): void {
                    try {
                        $result = app(TripFromDeliveries::class)->build($data['operation_ids'], null, [
                            'vehicle_id'       => $data['vehicle_id'] ?? null,
                            'trailer_id'       => $data['trailer_id'] ?? null,
                            'driver_id'        => $data['driver_id'] ?? null,
                            'planned_start_at' => $data['planned_start_at'] ?? null,
                            'loading_dock'     => $data['loading_dock'] ?? null,
                        ]);
                    } catch (DeliveryLinkRefused|InvalidShipmentTransition $e) {
                        Notification::make()->warning()->title(__('logistics::inventory-link.refused'))->body($e->getMessage())->send();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__('logistics::inventory-link.actions.trip-from-deliveries.notification'))
                        ->body($result['warnings'] === [] ? null : implode(' ', $result['warnings']))
                        ->send();

                    $this->redirect(TripResource::getUrl('view', ['record' => $result['trip']]));
                }),
        ];
    }

    /**
     * The one company a trip from deliveries is built in: the current one,
     * when it has both Logistics and Inventory.
     */
    protected function deliveryCompanyId(): ?int
    {
        $companyId = app(CompanyContext::class)->currentId();

        return $companyId && LogisticsAccess::enabledFor((int) $companyId) && InventoryLink::availableFor((int) $companyId)
            ? (int) $companyId
            : null;
    }

    /**
     * Active vehicles of that company: powered ones, or trailers.
     *
     * @return array<int, string>
     */
    protected function vehicleOptions(bool $trailers): array
    {
        return Vehicle::query()
            ->where('company_id', $this->deliveryCompanyId())
            ->where('is_active', true)
            ->when(
                $trailers,
                fn (Builder $query) => $query->whereHas('vehicleType', fn (Builder $type) => $type->where('is_trailer', true)),
                fn (Builder $query) => $query->whereDoesntHave('vehicleType', fn (Builder $type) => $type->where('is_trailer', true)),
            )
            ->orderBy('registration_no')
            ->pluck('registration_no', 'id')
            ->all();
    }

    public function getTabs(): array
    {
        return [
            'unassigned'      => __(static::$lang.'.tabs.unassigned'),
            'awaiting_pickup' => __(static::$lang.'.tabs.awaiting-pickup'),
            'active'          => __(static::$lang.'.tabs.active'),
            'due_today'       => __(static::$lang.'.tabs.due-today'),
            'overdue'         => __(static::$lang.'.tabs.overdue'),
            'failed'          => __(static::$lang.'.tabs.failed'),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->tabQuery())
            ->columns([
                TextColumn::make('name')
                    ->label(__(static::$lang.'.columns.number'))
                    ->searchable(),

                TextColumn::make('state')
                    ->label(__(static::$lang.'.columns.state'))
                    ->badge(),

                TextColumn::make('customer.name')
                    ->label(__(static::$lang.'.columns.customer'))
                    ->placeholder('—')
                    ->visibleFrom('sm'),

                TextColumn::make('destination_label')
                    ->label(__(static::$lang.'.columns.destination'))
                    ->placeholder('—')
                    ->visibleFrom('md'),

                TextColumn::make('expected_delivery_at')
                    ->label(__(static::$lang.'.columns.expected-delivery-at'))
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—')
                    ->visibleFrom('lg'),
            ])
            ->defaultPaginationPageOption(25)
            ->defaultSort('expected_delivery_at');
    }

    /**
     * Eager loads the relations the columns render, so the board costs a fixed
     * number of queries rather than one per row.
     */
    protected function tabQuery(): Builder
    {
        $query = Shipment::query()->with(['customer:id,name']);

        return match ($this->activeTab) {
            'awaiting_pickup' => $query->where('state', ShipmentState::AWAITING_PICKUP),

            'active' => $query->whereIn('state', [
                ShipmentState::PICKED_UP,
                ShipmentState::IN_TRANSIT,
                ShipmentState::OUT_FOR_DELIVERY,
            ]),

            'due_today' => $query
                ->whereDate('expected_delivery_at', today())
                ->whereNotIn('state', [ShipmentState::DELIVERED, ShipmentState::CANCELLED, ShipmentState::RETURNED]),

            'overdue' => $query
                ->whereNotNull('expected_delivery_at')
                ->where('expected_delivery_at', '<', now())
                ->whereNotIn('state', [ShipmentState::DELIVERED, ShipmentState::CANCELLED, ShipmentState::RETURNED]),

            'failed' => $query->where('state', ShipmentState::FAILED_DELIVERY),

            // Unassigned: confirmed, and not yet on any trip.
            default => $query
                ->where('state', ShipmentState::CONFIRMED)
                ->whereDoesntHave('trips'),
        };
    }

    public function updatedActiveTab(): void
    {
        $this->resetTable();
    }
}
