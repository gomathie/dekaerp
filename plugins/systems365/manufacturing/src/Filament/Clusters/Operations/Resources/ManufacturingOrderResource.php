<?php

namespace Systems365\Manufacturing\Filament\Clusters\Operations\Resources;

use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\FusedGroup;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;
use Filament\Support\View\Components\InputComponent\WrapperComponent\IconComponent;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\View\ComponentAttributeBag;
use Systems365\Field\Filament\Traits\HasCustomFields;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Settings\WarehouseSettings;
use Systems365\Manufacturing\Enums\ManufacturingOrderState;
use Systems365\Manufacturing\Enums\WorkCenterWorkingState;
use Systems365\Manufacturing\Enums\WorkOrderState;
use Systems365\Manufacturing\Filament\Clusters\Operations;
use Systems365\Manufacturing\Filament\Clusters\Operations\Resources\ManufacturingOrderResource\Pages\CreateManufacturingOrder;
use Systems365\Manufacturing\Filament\Clusters\Operations\Resources\ManufacturingOrderResource\Pages\EditManufacturingOrder;
use Systems365\Manufacturing\Filament\Clusters\Operations\Resources\ManufacturingOrderResource\Pages\ListManufacturingOrders;
use Systems365\Manufacturing\Filament\Clusters\Operations\Resources\ManufacturingOrderResource\Pages\ManageTransfers;
use Systems365\Manufacturing\Filament\Clusters\Operations\Resources\ManufacturingOrderResource\Pages\OverviewManufacturingOrder;
use Systems365\Manufacturing\Filament\Clusters\Operations\Resources\ManufacturingOrderResource\Pages\ViewManufacturingOrder;
use Systems365\Manufacturing\Filament\Clusters\Operations\Resources\ManufacturingOrderResource\Schemas\ManufacturingOrderForm;
use Systems365\Manufacturing\Filament\Clusters\Operations\Resources\ManufacturingOrderResource\Schemas\ManufacturingOrderInfolist;
use Systems365\Manufacturing\Filament\Clusters\Operations\Resources\ManufacturingOrderResource\Tables\ManufacturingOrdersTable;
use Systems365\Manufacturing\Models\BillOfMaterial;
use Systems365\Manufacturing\Models\BillOfMaterialLine;
use Systems365\Manufacturing\Models\Move;
use Systems365\Manufacturing\Models\Operation;
use Systems365\Manufacturing\Models\Order;
use Systems365\Manufacturing\Models\Product;
use Systems365\Manufacturing\Models\WorkOrder;
use Systems365\Manufacturing\Settings\OperationSettings;
use Systems365\Product\Enums\ProductType;
use Systems365\Support\Filament\Forms\Components\Repeater;
use Systems365\Support\Filament\Forms\Components\Repeater\TableColumn as RepeaterTableColumn;
use Systems365\Support\Models\Scopes\CompanyScope;
use Systems365\Support\Models\UOM;

class ManufacturingOrderResource extends Resource
{
    use HasCustomFields;

    protected static ?string $model = Order::class;

    protected static ?string $cluster = Operations::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    public static function getModelLabel(): string
    {
        return __('manufacturing::models/order.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('manufacturing::filament/clusters/operations/resources/manufacturing-order.navigation.title');
    }

    public static function getNavigationGroup(): string
    {
        return __('manufacturing::filament/clusters/operations/resources/manufacturing-order.navigation.group');
    }

    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return SubNavigationPosition::Start;
    }

    public static function form(Schema $schema): Schema
    {
        return ManufacturingOrderForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ManufacturingOrdersTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ManufacturingOrderInfolist::configure($schema);
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewManufacturingOrder::class,
            EditManufacturingOrder::class,
            OverviewManufacturingOrder::class,
            ManageTransfers::class,
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index'     => ListManufacturingOrders::route('/'),
            'create'    => CreateManufacturingOrder::route('/create'),
            'view'      => ViewManufacturingOrder::route('/{record}'),
            'edit'      => EditManufacturingOrder::route('/{record}/edit'),
            'overview'  => OverviewManufacturingOrder::route('/{record}/overview'),
            'transfers' => ManageTransfers::route('/{record}/transfers'),
        ];
    }

    public static function getDefaultBillOfMaterialId(Product $product): ?int
    {
        $productIds = array_filter([$product->id, $product->parent_id]);

        return BillOfMaterial::query()
            ->withTrashed()
            ->whereIn('product_id', $productIds)
            ->where(fn ($query) => $query->whereNull('company_id')->orWhere('company_id', current_company_id()))
            ->orderByDesc('product_id')
            ->value('id');
    }

    public static function applyBillOfMaterialDefaults(
        Set $set,
        ?BillOfMaterial $billOfMaterial,
        ?Product $product = null,
        float $quantity = 1,
        ?int $uomId = null
    ): void {
        if (! $billOfMaterial) {
            $set('rawMaterialMoves', []);

            $set('workOrders', []);

            return;
        }

        if ($billOfMaterial->operation_type_id) {
            $operationType = OperationType::withoutGlobalScope(CompanyScope::class)->withTrashed()->find($billOfMaterial->operation_type_id);
        } else {
            $operationType = OperationType::query()->withTrashed()
                ->where('type', 'manufacture')
                ->where('company_id', $billOfMaterial->company_id ?? current_company_id())
                ->first();
        }

        $set('operation_type_id', $operationType?->id);

        $set('source_location_id', $operationType?->source_location_id);

        $set('destination_location_id', $operationType?->destination_location_id);

        if (! $uomId) {
            $set('uom_id', $billOfMaterial->uom_id ?: static::getDefaultUomId());
        }

        $set('company_id', $billOfMaterial->company_id ?? current_company_id());

        $effectiveQuantity = static::convertOrderQuantityToBillOfMaterialUom($billOfMaterial, $quantity, $uomId);

        $set('rawMaterialMoves', static::getComponentRepeaterState($billOfMaterial, $effectiveQuantity));

        $set('workOrders', static::getWorkOrderRepeaterState(
            $billOfMaterial,
            $product ?? $billOfMaterial->product,
            $effectiveQuantity,
        ));
    }

    public static function getBillOfMaterialLabel(?BillOfMaterial $billOfMaterial): string
    {
        if (! $billOfMaterial) {
            return '—';
        }

        $reference = $billOfMaterial->code ?: (string) $billOfMaterial->id;
        $productName = $billOfMaterial->product?->name;

        if (! $productName) {
            return $reference;
        }

        return $reference.': '.$productName;
    }

    public static function getOperationTypeLabel(?OperationType $operationType): string
    {
        if (! $operationType) {
            return '—';
        }

        if (! $operationType->warehouse) {
            return $operationType->name;
        }

        return $operationType->warehouse->name.': '.$operationType->name;
    }

    public static function getQuantityUomField(): FusedGroup
    {
        return FusedGroup::make([
            TextInput::make('quantity_producing')
                ->numeric()
                ->minValue(0)
                ->step('0.0001')
                ->default(0)
                ->live(debounce: 300)
                ->afterStateUpdated(function (Set $set, Get $get, mixed $state): void {
                    $billOfMaterial = BillOfMaterial::query()->withTrashed()->find($get('bill_of_material_id'));
                    $product = Product::query()->withTrashed()->find($get('product_id'));

                    static::applyQuantityProducingDefaults(
                        $set,
                        $billOfMaterial,
                        $product,
                        (float) ($state ?: 0),
                        $get('uom_id'),
                        $get('rawMaterialMoves') ?? [],
                        $get('workOrders') ?? [],
                    );
                })
                ->required(fn (?Order $record) => $record && $record->state !== ManufacturingOrderState::DRAFT)
                ->hidden(fn (?Order $record) => ! $record || $record->state === ManufacturingOrderState::DRAFT)
                ->dehydrated(fn (?Order $record) => $record && $record->state !== ManufacturingOrderState::DRAFT)
                ->disabled(fn (?Order $record) => $record && in_array($record->state, [ManufacturingOrderState::DONE, ManufacturingOrderState::CANCEL]))
                ->columnSpan(1),
            TextInput::make('quantity')
                ->numeric()
                ->minValue(0.0001)
                ->step('0.0001')
                ->default(1)
                ->live(debounce: 300)
                ->afterStateUpdated(function (Set $set, Get $get, mixed $state): void {
                    $billOfMaterial = BillOfMaterial::query()->withTrashed()->find($get('bill_of_material_id'));
                    $product = Product::query()->withTrashed()->find($get('product_id'));

                    static::applyBillOfMaterialDefaults(
                        $set,
                        $billOfMaterial,
                        $product,
                        (float) ($state ?: 1),
                        $get('uom_id'),
                    );
                })
                ->disabled(fn (?Order $record) => $record && $record->state !== ManufacturingOrderState::DRAFT)
                ->prefix(fn (?Order $record) => $record && $record->state !== ManufacturingOrderState::DRAFT ? '/' : null)
                ->required()
                ->columnSpan(fn (?Order $record): int => $record && $record->state !== ManufacturingOrderState::DRAFT ? 2 : 3),
            Select::make('uom_id')
                ->hiddenLabel()
                ->native(false)
                ->required()
                ->searchable()
                ->preload()
                ->disabled(fn (?Order $record) => $record && $record->state !== ManufacturingOrderState::DRAFT)
                ->live()
                ->afterStateUpdated(function (Set $set, Get $get, mixed $state): void {
                    $billOfMaterial = BillOfMaterial::query()->withTrashed()->find($get('bill_of_material_id'));

                    if (! $billOfMaterial) {
                        return;
                    }

                    $uomId = $state ? (int) $state : null;
                    $product = Product::query()->withTrashed()->find($get('product_id'));
                    $stateValue = $get('state');
                    $isDraft = $stateValue === null || $stateValue === ManufacturingOrderState::DRAFT->value;

                    if ($isDraft) {
                        $effectiveQuantity = static::convertOrderQuantityToBillOfMaterialUom(
                            $billOfMaterial,
                            (float) ($get('quantity') ?: 1),
                            $uomId,
                        );

                        $quantityMultiplier = $billOfMaterial->getQuantityMultiplier($effectiveQuantity);

                        $bomLinesById = $billOfMaterial->lines()->get()->keyBy('id');

                        $updatedMoves = [];

                        foreach (($get('rawMaterialMoves') ?? []) as $key => $move) {
                            $bomLineId = $move['bom_line_id'] ?? null;

                            if ($bomLineId && $bomLinesById->has($bomLineId)) {
                                $move['product_uom_qty'] = round((float) $bomLinesById->get($bomLineId)->quantity * $quantityMultiplier, 4);
                            }

                            $updatedMoves[$key] = $move;
                        }

                        $set('rawMaterialMoves', $updatedMoves);

                        $updatedWorkOrders = [];

                        foreach (($get('workOrders') ?? []) as $key => $workOrder) {
                            $workOrder['quantity_remaining'] = round($effectiveQuantity, 4);

                            $updatedWorkOrders[$key] = $workOrder;
                        }

                        $set('workOrders', $updatedWorkOrders);

                        return;
                    }

                    static::applyQuantityProducingDefaults(
                        $set,
                        $billOfMaterial,
                        $product,
                        (float) ($get('quantity_producing') ?: 0),
                        $uomId,
                        $get('rawMaterialMoves') ?? [],
                        $get('workOrders') ?? [],
                    );
                })
                ->relationship(
                    'uom',
                    'name',
                    function (Builder $query, Get $get): Builder {
                        $product = Product::query()->withTrashed()->find($get('product_id'));
                        $categoryId = $product?->uom?->category_id;

                        return $query
                            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
                            ->orderBy('name');
                    },
                )
                ->default(fn (Get $get): ?int => Product::query()->withTrashed()->find($get('product_id'))?->uom_id)
                ->placeholder(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.sections.general.fields.uom-placeholder'))
                ->columnSpan(1),
        ])
            ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.sections.general.fields.quantity'))
            ->columns(4);
    }

    public static function getComponentsRepeater(): Repeater
    {
        return Repeater::make('rawMaterialMoves')
            ->relationship('rawMaterialMoves')
            ->hiddenLabel()
            ->defaultItems(0)
            ->addActionLabel(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.components.add-action'))
            ->addable(fn (?Order $record): bool => ! in_array($record?->state, [ManufacturingOrderState::DONE, ManufacturingOrderState::CANCEL]))
            ->deletable(true)
            ->reorderable(false)
            ->compact()
            ->table(fn ($record) => [
                RepeaterTableColumn::make('product_id')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.components.columns.component')),
                RepeaterTableColumn::make('rendered_display_from')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.components.columns.from'))
                    ->visible(static::getWarehouseSettings()->enable_locations),
                RepeaterTableColumn::make('product_uom_qty')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.components.columns.to-consume')),
                RepeaterTableColumn::make('quantity')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.components.columns.quantity'))
                    ->visible(fn () => $record?->rawMaterialMoves->contains(fn ($move) => $move->id && $move->state !== MoveState::DRAFT)),
                RepeaterTableColumn::make('uom_id')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.components.columns.uom')),
                RepeaterTableColumn::make('rendered_display_forecast')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.components.columns.forecast'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->schema([
                Hidden::make('name'),
                Hidden::make('operation_type_id')
                    ->default(fn (Get $get): mixed => $get('../../operation_type_id')),
                Hidden::make('bom_line_id'),
                Hidden::make('source_location_id')
                    ->default(fn (Get $get): mixed => $get('../../source_location_id')),
                Hidden::make('display_from')
                    ->default(function (Get $get): string {
                        $sourceLocation = Location::query()->withTrashed()->find($get('../../source_location_id'));

                        return $sourceLocation?->full_name ?? '—';
                    }),
                Hidden::make('display_forecast'),
                Select::make('product_id')
                    ->hiddenLabel()
                    ->relationship(
                        'product',
                        'name',
                        fn (Builder $query, Get $get) => $query
                            ->withTrashed()
                            ->where('type', ProductType::GOODS)
                            ->whereNull('is_configurable')
                            ->where(owned_by_company($get('../../company_id'))),
                    )
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->wrapOptionLabels(false)
                    ->live()
                    ->getOptionLabelFromRecordUsing(function ($record): string {
                        return $record->name.($record->trashed() ? ' (Deleted)' : '');
                    })
                    ->wrapOptionLabels(false)
                    ->disableOptionWhen(function ($label, $value, $state, $component) {
                        $isDeleted = str_contains($label, ' (Deleted)');

                        $isDuplicate = false;

                        if ($component?->getParentRepeater()) {
                            $repeater = $component->getParentRepeater();

                            $isDuplicate = collect($repeater->getState())
                                ->pluck(
                                    (string) str($component->getStatePath())
                                        ->after("{$repeater->getStatePath()}.")
                                        ->after('.'),
                                )
                                ->flatten()
                                ->diff(Arr::wrap($state))
                                ->filter(fn (mixed $siblingItemState): bool => filled($siblingItemState))
                                ->contains($value);
                        }

                        return $isDeleted || $isDuplicate;
                    })
                    ->afterStateUpdated(function (Set $set, Get $get, ?string $state): void {
                        $product = Product::query()->withTrashed()->find($state);

                        $uomId = $product?->uom_id ?: static::getDefaultUomId();

                        $set('uom_id', $uomId);
                    })
                    ->required()
                    ->disabled(fn ($record): bool => $record instanceof Move && $record->id && $record->state !== MoveState::DRAFT),
                TextEntry::make('rendered_display_from')
                    ->hiddenLabel()
                    ->state(function (Get $get): string {
                        $sourceLocation = Location::query()->withTrashed()->find($get('source_location_id'));

                        if ($sourceLocation) {
                            return $sourceLocation->full_name;
                        }

                        return (string) ($get('display_from') ?: '—');
                    }),
                TextInput::make('product_uom_qty')
                    ->hiddenLabel()
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->live(onBlur: true)
                    ->required()
                    ->suffix(function (Get $get, $record): mixed {
                        if (
                            $get('../../state') !== ManufacturingOrderState::DRAFT->value
                            || ! $get('product_id')
                            || (float) ($get('product_uom_qty') ?? 0) <= 0
                            || ($record?->forecast_availability ?? 1) > 0
                        ) {
                            return null;
                        }

                        return \Filament\Support\generate_icon_html(
                            'heroicon-o-exclamation-triangle',
                            null,
                            (new ComponentAttributeBag)
                                ->color(IconComponent::class, 'warning')
                                ->class(['fi-text-color-600'])
                                ->merge([
                                    'style'         => 'color: var(--text)',
                                    'x-tooltip.raw' => __('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.components.columns.to-consume-tooltip'),
                                ], escape: false),
                        );
                    })
                    ->disabled(fn ($record): bool => $record instanceof Move && $record->id && $record->state !== MoveState::DRAFT),
                TextInput::make('quantity')
                    ->hiddenLabel()
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(99999999999)
                    ->default(0)
                    ->required()
                    ->visible(fn (Get $get): bool => $get('../../state') !== ManufacturingOrderState::DRAFT->value)
                    ->disabled(fn ($record): bool => ! ($record instanceof Move && $record->id) || in_array($record->state, [MoveState::DONE, MoveState::CANCELED])),
                // ->suffixAction(fn (Move $record) => static::getMoveLinesAction($record)),
                Select::make('uom_id')
                    ->hiddenLabel()
                    ->default(fn (Get $get): ?int => Product::query()->withTrashed()->find($get('product_id'))?->uom_id)
                    ->relationship(
                        'uom',
                        'name',
                        function (Builder $query, Get $get): Builder {
                            $product = Product::query()->withTrashed()->find($get('product_id'));
                            $categoryId = $product?->uom?->category_id;

                            return $query
                                ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
                                ->orderBy('name');
                        },
                    )
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->wrapOptionLabels(false)
                    ->required()
                    ->disabled(fn ($record): bool => $record instanceof Move && $record->id && $record->state !== MoveState::DRAFT),
                TextEntry::make('rendered_display_forecast')
                    ->hiddenLabel()
                    ->state(fn (Get $get): string => (string) ($get('display_forecast') ?: '—')),
            ]);
    }

    public static function getWorkOrdersRepeater(): Repeater
    {
        return Repeater::make('workOrders')
            ->relationship('workOrders')
            ->hiddenLabel()
            ->defaultItems(0)
            ->addActionLabel(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.work-orders.add-action'))
            ->addable(fn (?Order $record): bool => ! in_array($record?->state, [ManufacturingOrderState::DONE, ManufacturingOrderState::CANCEL]))
            ->deletable(true)
            ->reorderable(false)
            ->compact()
            ->extraItemActions([
                Action::make('openWorkOrder')
                    ->tooltip(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.work-orders.actions.open-work-order.tooltip'))
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(fn (array $arguments, Get $get): ?string => filled($get("workOrders.{$arguments['item']}.id"))
                        ? WorkOrderResource::getUrl('view', [
                            'record' => $get("workOrders.{$arguments['item']}.id"),
                        ])
                        : null)
                    ->openUrlInNewTab()
                    ->visible(fn (array $arguments, Get $get): bool => filled($get("workOrders.{$arguments['item']}.id"))),
            ])
            ->table(fn ($record) => [
                RepeaterTableColumn::make('name')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.work-orders.columns.operation')),
                RepeaterTableColumn::make('work_center_id')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.work-orders.columns.work-center')),
                RepeaterTableColumn::make('rendered_display_product')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.work-orders.columns.product')),
                RepeaterTableColumn::make('rendered_display_quantity_remaining')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.work-orders.columns.quantity-remaining'))
                    ->visible(fn () => $record && ! in_array($record->state, [ManufacturingOrderState::DONE, ManufacturingOrderState::CANCEL])),
                RepeaterTableColumn::make('rendered_display_quantity_produced')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.work-orders.columns.quantity-produced'))
                    ->visible(fn () => $record && in_array($record->state, [ManufacturingOrderState::DONE, ManufacturingOrderState::CANCEL])),
                RepeaterTableColumn::make('started_at')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.work-orders.columns.start'))
                    ->toggleable(isToggledHiddenByDefault: true),
                RepeaterTableColumn::make('finished_at')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.work-orders.columns.end'))
                    ->toggleable(isToggledHiddenByDefault: true),
                RepeaterTableColumn::make('expected_duration')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.work-orders.columns.expected-duration')),
                RepeaterTableColumn::make('rendered_display_real_duration')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.work-orders.columns.real-duration')),
                RepeaterTableColumn::make('state')
                    ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.work-orders.columns.status'))
                    ->visible(fn () => $record && $record?->state !== ManufacturingOrderState::DRAFT)
                    ->resizable(),
            ])
            ->schema([
                Hidden::make('operation_id'),
                TextInput::make('name')
                    ->hiddenLabel()
                    ->required()
                    ->disabled(fn ($record): bool => $record && ! in_array($record->state, [WorkOrderState::PENDING, WorkOrderState::WAITING])),
                Hidden::make('product_id')
                    ->default(fn (Get $get): mixed => $get('../../product_id')),
                Hidden::make('duration')
                    ->default(0),
                Hidden::make('quantity_remaining')
                    ->default(fn (Get $get): float => (float) ($get('../../quantity') ?: 0)),
                Hidden::make('display_product')
                    ->default(function (Get $get): string {
                        $product = Product::query()->withTrashed()->find($get('../../product_id'));

                        return $product?->name ?? '—';
                    }),

                Select::make('work_center_id')
                    ->hiddenLabel()
                    ->relationship(
                        'workCenter',
                        'name',
                        fn (Builder $query, Get $get) => $query
                            ->withTrashed()
                            ->where(owned_by_company($get('../../company_id'))),
                    )
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->wrapOptionLabels(false)
                    ->required()
                    ->disabled(fn ($record): bool => $record && ! in_array($record->state, [WorkOrderState::PENDING, WorkOrderState::WAITING])),
                TextEntry::make('rendered_display_product')
                    ->hiddenLabel()
                    ->state(function (Get $get): string {
                        $workOrderId = $get('id');

                        if ($workOrderId) {
                            $workOrder = WorkOrder::query()->with(['product'])->find($workOrderId);

                            if ($workOrder?->product) {
                                return $workOrder->product->name;
                            }
                        }

                        $product = Product::query()->withTrashed()->find($get('product_id'));

                        if ($product) {
                            return $product->name;
                        }

                        return (string) ($get('display_product') ?: '—');
                    }),
                TextEntry::make('rendered_display_quantity_remaining')
                    ->hiddenLabel()
                    ->state(function (Get $get): string {
                        $workOrderId = $get('id');

                        if ($workOrderId) {
                            $workOrder = WorkOrder::query()->find($workOrderId);

                            if ($workOrder) {
                                return number_format((float) $workOrder->quantity_remaining, 4);
                            }
                        }

                        return number_format((float) ($get('quantity_remaining') ?: 0), 4);
                    }),
                TextEntry::make('rendered_display_quantity_produced')
                    ->hiddenLabel()
                    ->state(fn (Get $get): string => number_format((float) ($get('quantity_produced') ?: 0), 4)),
                DateTimePicker::make('started_at')
                    ->hiddenLabel()
                    ->live()
                    ->native(false)
                    ->seconds(true)
                    ->afterStateUpdated(function (Set $set, Get $get, mixed $state): void {
                        if (blank($state)) {
                            return;
                        }

                        $expectedDuration = (float) parse_float_time((string) ($get('expected_duration') ?: '00:00'), 'minutes');
                        $finishedAt = Carbon::parse($state)
                            ->addSeconds((int) round($expectedDuration * 60));

                        $set(
                            'finished_at',
                            $finishedAt->format('Y-m-d H:i:s')
                        );
                    })
                    ->disabled(fn ($record): bool => $record && ! in_array($record->state, [WorkOrderState::PENDING, WorkOrderState::WAITING])),
                DateTimePicker::make('finished_at')
                    ->hiddenLabel()
                    ->native(false)
                    ->seconds(true)
                    ->disabled(fn ($record): bool => $record && ! in_array($record->state, [WorkOrderState::PENDING, WorkOrderState::WAITING])),
                TextInput::make('expected_duration')
                    ->hiddenLabel()
                    ->default('00:00')
                    ->afterStateHydrated(function (TextInput $component, mixed $state): void {
                        $component->state(format_float_time((float) ($state ?: 0), 'minutes'));
                    })
                    ->dehydrateStateUsing(fn (?string $state): float => parse_float_time($state, 'minutes'))
                    ->required()
                    ->disabled(fn ($record): bool => in_array($record?->state, [WorkOrderState::DONE, WorkOrderState::CANCEL])),
                TextEntry::make('rendered_display_real_duration')
                    ->hiddenLabel()
                    ->state(fn (Get $get): string => format_float_time((float) ($get('duration') ?: 0), 'minutes')),
                TextEntry::make('state')
                    ->hiddenLabel()
                    ->badge()
                    ->suffixActions([
                        Action::make('button_start')
                            ->icon('heroicon-m-play-circle')
                            ->color('success')
                            ->size(Size::ExtraLarge)
                            // UF-044c (upstream #1853): only someone who may
                            // update work orders starts, pauses or finishes one.
                            ->authorize('update')
                            ->databaseTransaction()
                            ->visible(function (?WorkOrder $record): bool {
                                if (! $record) {
                                    return false;
                                }

                                $productionState = $record->manufacturingOrder?->state;

                                return ! in_array($productionState, [
                                    ManufacturingOrderState::DRAFT,
                                    ManufacturingOrderState::DONE,
                                    ManufacturingOrderState::CANCEL,
                                ], true)
                                    && $record->working_state !== WorkCenterWorkingState::BLOCKED
                                    && ! in_array($record->state, [WorkOrderState::DONE, WorkOrderState::CANCEL], true)
                                    && ! $record->is_user_working
                                    // UF-044l: a step waiting for an earlier one is
                                    // not offered; WorkOrder::start() refuses it too.
                                    && $record->unfinishedEarlierSteps()->isEmpty();
                            })
                            ->action(function (WorkOrder $record, Set $set): void {
                                $record->start();

                                $record->refresh();
                                $record->manufacturingOrder?->refresh();

                                static::syncWorkOrderDisplayState($set, $record);
                                static::syncManufacturingOrderDisplayState($set, $record->manufacturingOrder);
                            }),
                        Action::make('button_pending')
                            ->icon('heroicon-m-pause-circle')
                            ->color('warning')
                            ->size(Size::ExtraLarge)
                            // UF-044c (upstream #1853): only someone who may
                            // update work orders starts, pauses or finishes one.
                            ->authorize('update')
                            ->databaseTransaction()
                            ->visible(function (?WorkOrder $record): bool {
                                if (! $record) {
                                    return false;
                                }

                                $productionState = $record->manufacturingOrder?->state;

                                return ! in_array($productionState, [
                                    ManufacturingOrderState::DRAFT,
                                    ManufacturingOrderState::DONE,
                                    ManufacturingOrderState::CANCEL,
                                ], true)
                                    && $record->working_state !== WorkCenterWorkingState::BLOCKED
                                    && $record->is_user_working;
                            })
                            ->action(function (WorkOrder $record, Set $set): void {
                                $record->pending();

                                $record->refresh();
                                $record->manufacturingOrder?->refresh();

                                static::syncWorkOrderDisplayState($set, $record);
                                static::syncManufacturingOrderDisplayState($set, $record->manufacturingOrder);
                            }),
                        Action::make('button_done')
                            ->icon('heroicon-m-check-circle')
                            ->label(__('manufacturing::filament/clusters/operations/resources/manufacturing-order.form.tabs.work-orders.actions.done.label'))
                            ->color('primary')
                            ->size(Size::ExtraLarge)
                            // UF-044c (upstream #1853): only someone who may
                            // update work orders starts, pauses or finishes one.
                            ->authorize('update')
                            ->databaseTransaction()
                            ->visible(function (?WorkOrder $record): bool {
                                if (! $record) {
                                    return false;
                                }

                                $productionState = $record->manufacturingOrder?->state;

                                return ! in_array($productionState, [
                                    ManufacturingOrderState::DRAFT,
                                    ManufacturingOrderState::DONE,
                                    ManufacturingOrderState::CANCEL,
                                ], true)
                                    && $record->working_state !== WorkCenterWorkingState::BLOCKED
                                    && $record->is_user_working;
                            })
                            ->action(function (WorkOrder $record, Set $set): void {
                                $record->finish();

                                $record->refresh();
                                $record->manufacturingOrder?->refresh();

                                static::syncWorkOrderDisplayState($set, $record);
                                static::syncManufacturingOrderDisplayState($set, $record->manufacturingOrder);
                            }),
                    ]),
            ]);
    }

    protected static function syncWorkOrderDisplayState(Set $set, WorkOrder $workOrder): void
    {
        $set('state', $workOrder->state?->value);
        $set('started_at', $workOrder->started_at);
        $set('finished_at', $workOrder->finished_at);
        $set('duration', (float) ($workOrder->duration ?: 0));
        $set('quantity_remaining', (float) $workOrder->quantity_remaining);
        $set('display_product', $workOrder->product?->name ?? '—');
    }

    protected static function syncManufacturingOrderDisplayState(Set $set, ?Order $order): void
    {
        if (! $order) {
            return;
        }

        $set('../../state', $order->state?->value);
        $set('../../started_at', $order->started_at);
        $set('../../finished_at', $order->finished_at);
        $set('../../deadline_at', $order->deadline_at);
        $set('../../quantity_producing', (float) ($order->quantity_producing ?: 0));
        $set('../../reservation_state', $order->reservation_state?->value);
    }

    protected static function getComponentRepeaterState(BillOfMaterial $billOfMaterial, float $quantity): array
    {
        $quantityMultiplier = $billOfMaterial->getQuantityMultiplier($quantity);

        if ($billOfMaterial->operation_type_id) {
            $operationType = OperationType::withoutGlobalScope(CompanyScope::class)->withTrashed()->find($billOfMaterial->operation_type_id);
        } else {
            $operationType = OperationType::query()->withTrashed()->where('type', 'manufacture')->where('company_id', $billOfMaterial->company_id ?? current_company_id())->first();
        }

        return $billOfMaterial->lines()
            ->with(['product', 'uom'])
            ->orderBy('sort')
            ->get()
            ->map(fn (BillOfMaterialLine $line): array => [
                'bom_line_id'        => $line->id,
                'product_id'         => $line->product_id,
                'uom_id'             => $line->uom_id,
                'product_uom_qty'    => round((float) $line->quantity * $quantityMultiplier, 4),
                'operation_type_id'  => $operationType?->id,
                'source_location_id' => $operationType?->source_location_id,
                'display_from'       => $operationType?->sourceLocation?->full_name ?? '—',
                'display_forecast'   => '—',
            ])
            ->values()
            ->all();
    }

    protected static function getWorkOrderRepeaterState(BillOfMaterial $billOfMaterial, ?Product $product, float $quantity): array
    {
        $product ??= $billOfMaterial->product;

        return $billOfMaterial->operations()
            ->with(['workCenter'])
            ->orderBy('sort')
            ->get()
            ->map(fn (Operation $operation): array => [
                'operation_id'              => $operation->id,
                'name'                      => $operation->name,
                'work_center_id'            => $operation->work_center_id,
                'product_id'                => $product?->id,
                'expected_duration'         => format_float_time($operation->getExpectedDuration($product, $quantity), 'minutes'),
                'duration'                  => 0,
                'quantity_remaining'        => round($quantity, 4),
                'display_product'           => $product?->name ?? '—',
            ])
            ->values()
            ->all();
    }

    public static function getDefaultUomId(): ?int
    {
        return UOM::query()
            ->where('name', 'Units')
            ->value('id')
            ?? UOM::query()->value('id');
    }

    protected static function applyQuantityProducingDefaults(
        Set $set,
        ?BillOfMaterial $billOfMaterial,
        ?Product $product,
        float $quantityProducing,
        ?int $uomId,
        array $rawMaterialMoves,
        array $workOrders,
    ): void {
        if (! $billOfMaterial) {
            return;
        }

        $effectiveQuantity = static::convertOrderQuantityToBillOfMaterialUom(
            $billOfMaterial,
            $quantityProducing,
            $uomId,
        );

        $quantityMultiplier = $billOfMaterial->getQuantityMultiplier($effectiveQuantity);
        $bomLinesById = $billOfMaterial->lines()->get()->keyBy('id');
        $operationsById = $billOfMaterial->operations()->with(['workCenter'])->get()->keyBy('id');

        $updatedMoves = [];

        foreach ($rawMaterialMoves as $key => $move) {
            $bomLineId = $move['bom_line_id'] ?? null;

            if ($bomLineId && $bomLinesById->has($bomLineId)) {
                $move['quantity'] = round((float) $bomLinesById->get($bomLineId)->quantity * $quantityMultiplier, 4);
            }

            $updatedMoves[$key] = $move;
        }

        $set('rawMaterialMoves', $updatedMoves);

        $updatedWorkOrders = [];

        foreach ($workOrders as $key => $workOrder) {
            $operationId = $workOrder['operation_id'] ?? null;

            if ($operationId && $operationsById->has($operationId)) {
                $operation = $operationsById->get($operationId);
                $workOrder['expected_duration'] = format_float_time($operation->getExpectedDuration($product, $effectiveQuantity), 'minutes');
            }

            $workOrder['quantity_remaining'] = round($effectiveQuantity, 4);
            $updatedWorkOrders[$key] = $workOrder;
        }

        $set('workOrders', $updatedWorkOrders);
    }

    protected static function convertOrderQuantityToBillOfMaterialUom(BillOfMaterial $billOfMaterial, float $quantity, ?int $uomId): float
    {
        if (! $uomId || ! $billOfMaterial->uom_id || $uomId === $billOfMaterial->uom_id) {
            return $quantity;
        }

        $selectedUom = UOM::query()->withTrashed()->find($uomId);

        if (! $selectedUom || ! $billOfMaterial->uom) {
            return $quantity;
        }

        return (float) $selectedUom->computeQuantity($quantity, $billOfMaterial->uom, roundingMethod: 'HALF-UP');
    }

    public static function getWarehouseSettings(): WarehouseSettings
    {
        return settings(WarehouseSettings::class);
    }

    public static function getOperationSettings(): OperationSettings
    {
        return settings(OperationSettings::class);
    }
}
