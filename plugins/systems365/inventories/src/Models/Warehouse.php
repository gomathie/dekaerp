<?php

namespace Systems365\Inventory\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Spatie\EloquentSortable\Sortable;
use Spatie\EloquentSortable\SortableTrait;
use Systems365\Field\Traits\HasCustomFields;
use Systems365\Inventory\Database\Factories\WarehouseFactory;
use Systems365\Inventory\Enums\CreateBackorder;
use Systems365\Inventory\Enums\DeliveryStep;
use Systems365\Inventory\Enums\GroupPropagation;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\ManufactureStep;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\MoveType;
use Systems365\Inventory\Enums\ProcureMethod;
use Systems365\Inventory\Enums\ReceptionStep;
use Systems365\Inventory\Enums\ReservationMethod;
use Systems365\Inventory\Enums\RuleAction;
use Systems365\Inventory\Enums\RuleAuto;
use Systems365\Inventory\Settings\WarehouseSettings;
use Systems365\Partner\Models\Partner;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Scopes\CompanyScope;
use Systems365\Support\Traits\BelongsToCompany;

class Warehouse extends Model implements Sortable
{
    public const MTO_ROUTE_NAME = 'Replenish on Order (MTO)';

    use BelongsToCompany;
    use HasCustomFields, HasFactory, SoftDeletes, SortableTrait;

    protected $table = 'inventories_warehouses';

    protected array $ruleIds = [];

    protected $fillable = [
        'name',
        'code',
        'sort',
        'reception_steps',
        'delivery_steps',
        'manufacture_steps',
        'partner_address_id',
        'company_id',
        'creator_id',
        'view_location_id',
        'lot_stock_location_id',
        'input_stock_location_id',
        'qc_stock_location_id',
        'output_stock_location_id',
        'pack_stock_location_id',
        'mto_pull_id',
        'buy_pull_id',
        'pick_type_id',
        'pack_type_id',
        'out_type_id',
        'in_type_id',
        'internal_type_id',
        'qc_type_id',
        'store_type_id',
        'xdock_type_id',
        'crossdock_route_id',
        'reception_route_id',
        'delivery_route_id',
    ];

    protected $casts = [
        'reception_steps'   => ReceptionStep::class,
        'delivery_steps'    => DeliveryStep::class,
        'manufacture_steps' => ManufactureStep::class,
    ];

    public $sortable = [
        'order_column_name'  => 'sort',
        'sort_when_creating' => true,
    ];

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class, 'warehouse_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function partnerAddress(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function viewLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'view_location_id');
    }

    public function lotStockLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'lot_stock_location_id');
    }

    public function inputStockLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'input_stock_location_id');
    }

    public function qcStockLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'qc_stock_location_id');
    }

    public function outputStockLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'output_stock_location_id');
    }

    public function packStockLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'pack_stock_location_id');
    }

    public function mtoPull(): BelongsTo
    {
        return $this->belongsTo(Rule::class, 'mto_pull_id');
    }

    public function buyPull(): BelongsTo
    {
        return $this->belongsTo(Rule::class, 'buy_pull_id');
    }

    public function pickType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class, 'pick_type_id');
    }

    public function packType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class, 'pack_type_id');
    }

    public function outType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class, 'out_type_id');
    }

    public function inType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class, 'in_type_id');
    }

    public function internalType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class, 'internal_type_id');
    }

    public function qcType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class, 'qc_type_id');
    }

    public function storeType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class, 'store_type_id');
    }

    public function xdockType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class, 'xdock_type_id');
    }

    public function operationTypes(): HasMany
    {
        return $this->hasMany(OperationType::class, 'warehouse_id');
    }

    public function crossdockRoute(): BelongsTo
    {
        return $this->belongsTo(Route::class, 'crossdock_route_id');
    }

    public function receptionRoute(): BelongsTo
    {
        return $this->belongsTo(Route::class, 'reception_route_id');
    }

    public function deliveryRoute(): BelongsTo
    {
        return $this->belongsTo(Route::class, 'delivery_route_id');
    }

    public function routes(): BelongsToMany
    {
        return $this->belongsToMany(Route::class, 'inventories_route_warehouses', 'warehouse_id', 'route_id');
    }

    public function suppliedWarehouses(): BelongsToMany
    {
        return $this->belongsToMany(
            Warehouse::class,
            'inventories_warehouse_resupplies',
            'supplier_warehouse_id',
            'supplied_warehouse_id'
        );
    }

    public function supplierWarehouses(): BelongsToMany
    {
        return $this->belongsToMany(
            Warehouse::class,
            'inventories_warehouse_resupplies',
            'supplied_warehouse_id',
            'supplier_warehouse_id'
        );
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Warehouse $warehouse) {
            $warehouse->handleWarehouseCreation();
        });

        static::created(function (Warehouse $warehouse) {
            $warehouse->finalizeWarehouseCreation();

            $warehouse->enableLocationsForMultiWarehouse();
        });

        static::updated(function (Warehouse $warehouse) {
            if ($warehouse->wasChanged('code')) {
                $warehouse->viewLocation?->update(['name' => $warehouse->code]);

                $warehouse->operationTypes()->withTrashed()->get()->each(function (OperationType $operationType) {
                    $operationType->unsetRelation('warehouse');

                    $operationType->syncSequence();
                });
            }

            if ($warehouse->wasChanged('company_id')) {
                $warehouse->enableLocationsForMultiWarehouse();
            }

            $warehouse->syncWarehouseConfiguration();
        });

        static::deleted(function (Warehouse $warehouse) {
            if ($warehouse->isForceDeleting()) {
                return;
            }

            $operationTypes = $warehouse->operationTypes;

            $moves = Move::whereIn('operation_type_id', $operationTypes->pluck('id')->all())
                ->whereNotIn('state', [MoveState::DONE, MoveState::CANCELED])
                ->get();

            if ($moves->isNotEmpty()) {
                throw new \Exception("You still have ongoing operations for operation types {$operationTypes->implode(', ')} in warehouse {$warehouse->name}");
            } else {
                $operationTypes->each(fn ($operationType) => $operationType->delete());
            }

            $viewLocation = $warehouse->viewLocation;

            $childLocationIds = $viewLocation
                ? Location::query()
                    ->whereRaw('parent_path LIKE ?', [$viewLocation->parent_path.'%'])
                    ->where('id', '!=', $viewLocation->id)
                    ->pluck('id')
                : collect();

            $blocking = OperationType::query()
                ->whereDoesntHave('warehouse', fn ($q) => $q->whereKey($warehouse->id))
                ->where(fn ($q) => $q
                    ->whereIn('source_location_id', $childLocationIds)
                    ->orWhereIn('destination_location_id', $childLocationIds))
                ->where('deleted_at', null)
                ->pluck('id');

            $blocking = OperationType::where(
                fn ($q) => $q
                    ->whereIn('source_location_id', $childLocationIds)
                    ->orWhereIn('destination_location_id', $childLocationIds)
            )
                ->whereNotIn('id', $operationTypes->pluck('id')->all())
                ->get()
                ->pluck('id');

            if ($blocking->isNotEmpty()) {
                throw new \Exception("{$blocking->implode(', ')} have default source or destination locations within warehouse {$warehouse->name}, therefore you cannot archive it.");
            }

            $viewLocation?->delete();

            $rules = Rule::where('warehouse_id', $warehouse->id)->get();

            $routes = $warehouse->routes
                ->filter(fn ($route) => $route->warehouses()->withTrashed()->count() === 1);

            $routes->each(fn ($route) => $route->delete());

            $rules->each(fn ($rule) => $rule->delete());
        });

        static::forceDeleted(function (Warehouse $warehouse) {
            $warehouse->viewLocation()->withTrashed()->first()?->forceDelete();
        });

        static::restoring(function (Warehouse $warehouse) {
            $warehouse->viewLocation()->withTrashed()->first()->restore();

            $rules = Rule::withTrashed()
                ->where('warehouse_id', $warehouse->id)
                ->get();

            $routes = $warehouse->routes()
                ->withTrashed()
                ->get()
                ->filter(fn ($route) => $route->warehouses()->withTrashed()->count() === 1);

            $routes->each(fn ($route) => $route->restore());

            $rules->each(fn ($rule) => $rule->restore());
        });

        static::restored(function (Warehouse $warehouse) {
            $warehouse->syncWarehouseConfiguration();
        });
    }

    public static function maxPerCompany(): int
    {
        return (int) static::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->selectRaw('company_id, count(*) as aggregate')
            ->groupBy('company_id')
            ->pluck('aggregate')
            ->max();
    }

    public static function countForCompany(?int $companyId): int
    {
        return static::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)
            ->count();
    }

    protected function enableLocationsForMultiWarehouse(): void
    {
        $settings = settings(WarehouseSettings::class);

        if ($settings->enable_locations) {
            return;
        }

        if (static::countForCompany($this->company_id) <= 1) {
            return;
        }

        $settings->enable_locations = true;

        $settings->save();
    }

    protected function handleWarehouseCreation(): void
    {
        $this->creator_id ??= Auth::id();

        $this->company_id ??= current_company_id();

        $this->reception_steps ??= ReceptionStep::ONE_STEP;

        $this->delivery_steps ??= DeliveryStep::ONE_STEP;

        $this->createLocations();

        $this->createOperationTypes();

        $this->createRoutes();

        $this->createRules();
    }

    protected function createLocations(): void
    {
        $this->view_location_id = Location::create([
            'type'         => LocationType::VIEW,
            'name'         => $this->code,
            'is_scrap'     => false,
            'is_replenish' => false,
            'parent_id'    => 1,
            'creator_id'   => $this->creator_id,
            'company_id'   => $this->company_id,
        ])->id;

        $this->lot_stock_location_id = Location::create([
            'type'         => LocationType::INTERNAL,
            'name'         => 'Stock',
            'barcode'      => $this->code.'STOCK',
            'is_scrap'     => false,
            'is_replenish' => true,
            'parent_id'    => $this->view_location_id,
            'creator_id'   => $this->creator_id,
            'company_id'   => $this->company_id,
        ])->id;

        $this->input_stock_location_id = Location::create([
            'type'         => LocationType::INTERNAL,
            'name'         => 'Input',
            'barcode'      => $this->code.'INPUT',
            'is_scrap'     => false,
            'is_replenish' => false,
            'parent_id'    => $this->view_location_id,
            'creator_id'   => $this->creator_id,
            'company_id'   => $this->company_id,
            'deleted_at'   => in_array($this->reception_steps, [ReceptionStep::TWO_STEPS, ReceptionStep::THREE_STEPS]) ? null : now(),
        ])->id;

        $this->qc_stock_location_id = Location::create([
            'type'         => LocationType::INTERNAL,
            'name'         => 'Quality Control',
            'barcode'      => $this->code.'QUALITY',
            'is_scrap'     => false,
            'is_replenish' => false,
            'parent_id'    => $this->view_location_id,
            'creator_id'   => $this->creator_id,
            'company_id'   => $this->company_id,
            'deleted_at'   => $this->reception_steps === ReceptionStep::THREE_STEPS ? null : now(),
        ])->id;

        $this->output_stock_location_id = Location::create([
            'type'         => LocationType::INTERNAL,
            'name'         => 'Output',
            'barcode'      => $this->code.'OUTPUT',
            'is_scrap'     => false,
            'is_replenish' => false,
            'parent_id'    => $this->view_location_id,
            'creator_id'   => $this->creator_id,
            'company_id'   => $this->company_id,
            'deleted_at'   => in_array($this->delivery_steps, [DeliveryStep::TWO_STEPS, DeliveryStep::THREE_STEPS]) ? null : now(),
        ])->id;

        $this->pack_stock_location_id = Location::create([
            'type'         => LocationType::INTERNAL,
            'name'         => 'Packing Zone',
            'barcode'      => $this->code.'PACKING',
            'is_scrap'     => false,
            'is_replenish' => false,
            'parent_id'    => $this->view_location_id,
            'creator_id'   => $this->creator_id,
            'company_id'   => $this->company_id,
            'deleted_at'   => $this->delivery_steps === DeliveryStep::THREE_STEPS ? null : now(),
        ])->id;
    }

    protected function createOperationTypes(): void
    {
        $supplierLocation = Location::where('type', LocationType::SUPPLIER)->first();

        $customerLocation = Location::where('type', LocationType::CUSTOMER)->first();

        $this->in_type_id = OperationType::create([
            'sort'                    => 1,
            'name'                    => 'Receipts',
            'type'                    => \Systems365\Inventory\Enums\OperationType::INCOMING,
            'sequence_code'           => 'IN',
            'reservation_method'      => ReservationMethod::AT_CONFIRM,
            'product_label_format'    => '2x7xprice',
            'lot_label_format'        => '4x12_lots',
            'package_label_to_print'  => 'pdf',
            'barcode'                 => $this->code.'IN',
            'create_backorder'        => CreateBackorder::ASK,
            'move_type'               => MoveType::DIRECT,
            'use_create_lots'         => true,
            'use_existing_lots'       => true,
            'print_label'             => false,
            'show_operations'         => false,
            'source_location_id'      => $supplierLocation->id,
            'destination_location_id' => match ($this->reception_steps) {
                ReceptionStep::ONE_STEP    => $this->lot_stock_location_id,
                ReceptionStep::TWO_STEPS   => $this->input_stock_location_id,
                ReceptionStep::THREE_STEPS => $this->input_stock_location_id,
            },
            'company_id'              => $this->company_id,
            'creator_id'              => $this->creator_id,
        ])->id;

        $this->out_type_id = OperationType::create([
            'sort'                    => 2,
            'name'                    => 'Delivery Orders',
            'type'                    => \Systems365\Inventory\Enums\OperationType::OUTGOING,
            'sequence_code'           => 'OUT',
            'reservation_method'      => ReservationMethod::AT_CONFIRM,
            'product_label_format'    => '2x7xprice',
            'lot_label_format'        => '4x12_lots',
            'package_label_to_print'  => 'pdf',
            'barcode'                 => $this->code.'OUT',
            'create_backorder'        => CreateBackorder::ASK,
            'move_type'               => MoveType::DIRECT,
            'use_create_lots'         => true,
            'use_existing_lots'       => true,
            'print_label'             => true,
            'show_operations'         => false,
            'source_location_id'      => match ($this->reception_steps) {
                ReceptionStep::ONE_STEP    => $this->lot_stock_location_id,
                ReceptionStep::TWO_STEPS   => $this->output_stock_location_id,
                ReceptionStep::THREE_STEPS => $this->output_stock_location_id,
            },
            'destination_location_id' => $customerLocation->id,
            'company_id'              => $this->company_id,
            'creator_id'              => $this->creator_id,
        ])->id;

        $this->pick_type_id = OperationType::create([
            'sort'                    => 3,
            'name'                    => 'Pick',
            'type'                    => \Systems365\Inventory\Enums\OperationType::INTERNAL,
            'sequence_code'           => 'PICK',
            'reservation_method'      => ReservationMethod::AT_CONFIRM,
            'product_label_format'    => '2x7xprice',
            'lot_label_format'        => '4x12_lots',
            'package_label_to_print'  => 'pdf',
            'barcode'                 => $this->code.'PICK',
            'create_backorder'        => CreateBackorder::ASK,
            'move_type'               => MoveType::DIRECT,
            'use_create_lots'         => true,
            'use_existing_lots'       => true,
            'print_label'             => false,
            'show_operations'         => false,
            'source_location_id'      => $this->lot_stock_location_id,
            'destination_location_id' => match ($this->delivery_steps) {
                DeliveryStep::ONE_STEP    => $this->pack_stock_location_id,
                DeliveryStep::TWO_STEPS   => $this->output_stock_location_id,
                DeliveryStep::THREE_STEPS => $this->pack_stock_location_id,
            },
            'company_id'              => $this->company_id,
            'creator_id'              => $this->creator_id,
            'deleted_at'              => $this->delivery_steps === DeliveryStep::ONE_STEP ? now() : null,
        ])->id;

        $this->pack_type_id = OperationType::create([
            'sort'                    => 4,
            'name'                    => 'Pack',
            'type'                    => \Systems365\Inventory\Enums\OperationType::INTERNAL,
            'sequence_code'           => 'PACK',
            'reservation_method'      => ReservationMethod::AT_CONFIRM,
            'product_label_format'    => '2x7xprice',
            'lot_label_format'        => '4x12_lots',
            'package_label_to_print'  => 'pdf',
            'barcode'                 => $this->code.'PACK',
            'create_backorder'        => CreateBackorder::ASK,
            'move_type'               => MoveType::DIRECT,
            'use_create_lots'         => false,
            'use_existing_lots'       => true,
            'print_label'             => false,
            'show_operations'         => false,
            'source_location_id'      => $this->pack_stock_location_id,
            'destination_location_id' => $this->output_stock_location_id,
            'company_id'              => $this->company_id,
            'creator_id'              => $this->creator_id,
            'deleted_at'              => $this->delivery_steps !== DeliveryStep::THREE_STEPS ? now() : null,
        ])->id;

        $this->qc_type_id = OperationType::create([
            'sort'                    => 5,
            'name'                    => 'Quality Control',
            'type'                    => \Systems365\Inventory\Enums\OperationType::INTERNAL,
            'sequence_code'           => 'QC',
            'reservation_method'      => ReservationMethod::AT_CONFIRM,
            'product_label_format'    => '2x7xprice',
            'lot_label_format'        => '4x12_lots',
            'package_label_to_print'  => 'pdf',
            'barcode'                 => $this->code.'QC',
            'create_backorder'        => CreateBackorder::ASK,
            'move_type'               => MoveType::DIRECT,
            'use_create_lots'         => false,
            'use_existing_lots'       => true,
            'print_label'             => false,
            'show_operations'         => false,
            'source_location_id'      => $this->input_stock_location_id,
            'destination_location_id' => $this->qc_stock_location_id,
            'company_id'              => $this->company_id,
            'creator_id'              => $this->creator_id,
            'deleted_at'              => $this->reception_steps !== ReceptionStep::THREE_STEPS ? now() : null,
        ])->id;

        $this->store_type_id = OperationType::create([
            'sort'                    => 6,
            'name'                    => 'Storage',
            'type'                    => \Systems365\Inventory\Enums\OperationType::INTERNAL,
            'sequence_code'           => 'STOR',
            'reservation_method'      => ReservationMethod::AT_CONFIRM,
            'product_label_format'    => '2x7xprice',
            'lot_label_format'        => '4x12_lots',
            'package_label_to_print'  => 'pdf',
            'barcode'                 => $this->code.'STOR',
            'create_backorder'        => CreateBackorder::ASK,
            'move_type'               => MoveType::DIRECT,
            'use_create_lots'         => false,
            'use_existing_lots'       => true,
            'print_label'             => false,
            'show_operations'         => false,
            'source_location_id'      => match ($this->reception_steps) {
                ReceptionStep::ONE_STEP    => $this->input_stock_location_id,
                ReceptionStep::TWO_STEPS   => $this->input_stock_location_id,
                ReceptionStep::THREE_STEPS => $this->qc_stock_location_id,
            },
            'destination_location_id' => $this->lot_stock_location_id,
            'company_id'              => $this->company_id,
            'creator_id'              => $this->creator_id,
            'deleted_at'              => in_array($this->reception_steps, [ReceptionStep::TWO_STEPS, ReceptionStep::THREE_STEPS]) ? null : now(),
        ])->id;

        $this->internal_type_id = OperationType::create([
            'sort'                    => 7,
            'name'                    => 'Internal Transfers',
            'type'                    => \Systems365\Inventory\Enums\OperationType::INTERNAL,
            'sequence_code'           => 'INT',
            'reservation_method'      => ReservationMethod::AT_CONFIRM,
            'product_label_format'    => '2x7xprice',
            'lot_label_format'        => '4x12_lots',
            'package_label_to_print'  => 'pdf',
            'barcode'                 => $this->code.'INT',
            'create_backorder'        => CreateBackorder::ASK,
            'move_type'               => MoveType::DIRECT,
            'use_create_lots'         => false,
            'use_existing_lots'       => true,
            'print_label'             => false,
            'show_operations'         => false,
            'source_location_id'      => $this->lot_stock_location_id,
            'destination_location_id' => $this->lot_stock_location_id,
            'company_id'              => $this->company_id,
            'creator_id'              => $this->creator_id,
            'deleted_at'              => settings(WarehouseSettings::class)->enable_locations ? null : now(),
        ])->id;

        $this->xdock_type_id = OperationType::create([
            'sort'                    => 8,
            'name'                    => 'Cross Dock',
            'type'                    => \Systems365\Inventory\Enums\OperationType::INTERNAL,
            'sequence_code'           => 'XD',
            'reservation_method'      => ReservationMethod::AT_CONFIRM,
            'product_label_format'    => '2x7xprice',
            'lot_label_format'        => '4x12_lots',
            'package_label_to_print'  => 'pdf',
            'barcode'                 => $this->code.'XD',
            'create_backorder'        => CreateBackorder::ASK,
            'move_type'               => MoveType::DIRECT,
            'use_create_lots'         => false,
            'use_existing_lots'       => true,
            'print_label'             => false,
            'show_operations'         => false,
            'source_location_id'      => $this->input_stock_location_id,
            'destination_location_id' => $this->output_stock_location_id,
            'company_id'              => $this->company_id,
            'creator_id'              => $this->creator_id,
            'deleted_at'              => in_array($this->reception_steps, [ReceptionStep::TWO_STEPS, ReceptionStep::THREE_STEPS]) &&
                in_array($this->delivery_steps, [DeliveryStep::TWO_STEPS, DeliveryStep::THREE_STEPS]) ? null : now(),
        ])->id;
    }

    protected function createRoutes(): void
    {
        $this->reception_route_id = Route::create([
            'name' => match ($this->reception_steps) {
                ReceptionStep::ONE_STEP    => $this->name.': Receive in 1 step (Stock)',
                ReceptionStep::TWO_STEPS   => $this->name.': Receive in 2 steps (Input + Stock)',
                ReceptionStep::THREE_STEPS => $this->name.': Receive in 3 steps (Input + Quality + Stock)',
            },
            'product_selectable'          => false,
            'product_category_selectable' => true,
            'warehouse_selectable'        => true,
            'packaging_selectable'        => false,
            'creator_id'                  => $this->creator_id,
            'company_id'                  => $this->company_id,
        ])->id;

        $this->delivery_route_id = Route::create([
            'name' => match ($this->delivery_steps) {
                DeliveryStep::ONE_STEP    => $this->name.': Deliver in 1 step (Ship)',
                DeliveryStep::TWO_STEPS   => $this->name.': Deliver in 2 steps (Pick + Ship)',
                DeliveryStep::THREE_STEPS => $this->name.': Deliver in 3 steps (Pick + Pack + Ship)',
            },
            'product_selectable'          => false,
            'product_category_selectable' => true,
            'warehouse_selectable'        => true,
            'packaging_selectable'        => false,
            'creator_id'                  => $this->creator_id,
            'company_id'                  => $this->company_id,
        ])->id;

        $this->crossdock_route_id = Route::create([
            'name'                        => $this->name.': Cross-Dock',
            'product_selectable'          => true,
            'product_category_selectable' => true,
            'warehouse_selectable'        => false,
            'packaging_selectable'        => false,
            'creator_id'                  => $this->creator_id,
            'company_id'                  => $this->company_id,
            'deleted_at'                  => in_array($this->reception_steps, [ReceptionStep::TWO_STEPS, ReceptionStep::THREE_STEPS]) &&
                in_array($this->delivery_steps, [DeliveryStep::TWO_STEPS, DeliveryStep::THREE_STEPS]) ? null : now(),
        ])->id;
    }

    protected function createRules(): void
    {
        $supplierLocation = Location::where('type', LocationType::SUPPLIER)->first();

        $customerLocation = Location::where('type', LocationType::CUSTOMER)->first();

        $this->ruleIds[] = Rule::create([
            'sort'                     => 1,
            'name'                     => $this->code.': Vendors → Stock',
            'route_sort'               => 9,
            'group_propagation_option' => GroupPropagation::PROPAGATE,
            'action'                   => RuleAction::PULL,
            'procure_method'           => ProcureMethod::MAKE_TO_STOCK,
            'auto'                     => RuleAuto::MANUAL,
            'propagate_cancel'         => false,
            'propagate_carrier'        => false,
            'source_location_id'       => $supplierLocation->id,
            'destination_location_id'  => $this->lot_stock_location_id,
            'route_id'                 => $this->reception_route_id,
            'operation_type_id'        => $this->in_type_id,
            'creator_id'               => $this->creator_id,
            'company_id'               => $this->company_id,
            'deleted_at'               => now(),
        ])->id;

        $this->ruleIds[] = Rule::create([
            'sort'                      => 2,
            'name'                      => $this->code.': Stock → Customers',
            'route_sort'                => 10,
            'group_propagation_option'  => GroupPropagation::PROPAGATE,
            'action'                    => RuleAction::PULL,
            'procure_method'            => ProcureMethod::MAKE_TO_STOCK,
            'auto'                      => RuleAuto::MANUAL,
            'propagate_cancel'          => false,
            'propagate_carrier'         => true,
            'source_location_id'        => $this->lot_stock_location_id,
            'destination_location_id'   => $customerLocation->id,
            'route_id'                  => $this->delivery_route_id,
            'operation_type_id'         => $this->out_type_id,
            'creator_id'                => $this->creator_id,
            'company_id'                => $this->company_id,
            'deleted_at'                => $this->delivery_steps === DeliveryStep::ONE_STEP ? null : now(),
        ])->id;

        $this->ruleIds[] = Rule::create([
            'sort'                     => 3,
            'name'                     => $this->code.': Vendors → Customers',
            'route_sort'               => 20,
            'group_propagation_option' => GroupPropagation::PROPAGATE,
            'action'                   => RuleAction::PULL,
            'procure_method'           => ProcureMethod::MAKE_TO_STOCK,
            'auto'                     => RuleAuto::MANUAL,
            'propagate_cancel'         => false,
            'propagate_carrier'        => false,
            'source_location_id'       => $supplierLocation->id,
            'destination_location_id'  => $customerLocation->id,
            'route_id'                 => $this->crossdock_route_id,
            'operation_type_id'        => $this->in_type_id,
            'creator_id'               => $this->creator_id,
            'company_id'               => $this->company_id,
            'deleted_at'               => in_array($this->reception_steps, [ReceptionStep::TWO_STEPS, ReceptionStep::THREE_STEPS]) &&
                in_array($this->delivery_steps, [DeliveryStep::TWO_STEPS, DeliveryStep::THREE_STEPS]) ? null : now(),
        ])->id;

        $this->ruleIds[] = Rule::create([
            'sort'                     => 4,
            'name'                     => $this->code.': Input → Output',
            'route_sort'               => 20,
            'group_propagation_option' => GroupPropagation::PROPAGATE,
            'action'                   => RuleAction::PUSH,
            'procure_method'           => ProcureMethod::MAKE_TO_ORDER,
            'auto'                     => RuleAuto::MANUAL,
            'propagate_cancel'         => false,
            'propagate_carrier'        => false,
            'source_location_id'       => $this->input_stock_location_id,
            'destination_location_id'  => $this->output_stock_location_id,
            'route_id'                 => $this->crossdock_route_id,
            'operation_type_id'        => $this->xdock_type_id,
            'creator_id'               => $this->creator_id,
            'company_id'               => $this->company_id,
            'deleted_at'               => in_array($this->reception_steps, [ReceptionStep::TWO_STEPS, ReceptionStep::THREE_STEPS]) &&
                in_array($this->delivery_steps, [DeliveryStep::TWO_STEPS, DeliveryStep::THREE_STEPS]) ? null : now(),
        ])->id;

        $this->ruleIds[] = $this->mto_pull_id = Rule::create([
            'sort'                     => 5,
            'name'                     => $this->code.': Stock → Customers (MTO)',
            'route_sort'               => 5,
            'group_propagation_option' => GroupPropagation::PROPAGATE,
            'action'                   => RuleAction::PULL,
            'procure_method'           => ProcureMethod::MAKE_TO_ORDER,
            'auto'                     => RuleAuto::MANUAL,
            'propagate_cancel'         => false,
            'propagate_carrier'        => true,
            'source_location_id'       => $this->lot_stock_location_id,
            'destination_location_id'  => $customerLocation->id,
            'route_id'                 => $this->resolveMtoRouteId(),
            'operation_type_id'        => $this->out_type_id,
            'creator_id'               => $this->creator_id,
            'company_id'               => $this->company_id,
        ])->id;

        $this->ruleIds[] = Rule::create([
            'sort'                     => 6,
            'name'                     => $this->code.': Input → Quality Control',
            'route_sort'               => 6,
            'group_propagation_option' => GroupPropagation::PROPAGATE,
            'action'                   => RuleAction::PUSH,
            'procure_method'           => ProcureMethod::MAKE_TO_ORDER,
            'auto'                     => RuleAuto::MANUAL,
            'propagate_cancel'         => true,
            'propagate_carrier'        => false,
            'source_location_id'       => $this->input_stock_location_id,
            'destination_location_id'  => $this->qc_stock_location_id,
            'route_id'                 => $this->reception_route_id,
            'operation_type_id'        => $this->qc_type_id,
            'creator_id'               => $this->creator_id,
            'company_id'               => $this->company_id,
            'deleted_at'               => $this->reception_steps === ReceptionStep::THREE_STEPS ? null : now(),
        ])->id;

        $this->ruleIds[] = Rule::create([
            'sort'                     => 7,
            'name'                     => $this->code.': Quality Control → Stock',
            'route_sort'               => 7,
            'group_propagation_option' => GroupPropagation::PROPAGATE,
            'action'                   => RuleAction::PUSH,
            'procure_method'           => ProcureMethod::MAKE_TO_ORDER,
            'auto'                     => RuleAuto::MANUAL,
            'propagate_cancel'         => false,
            'propagate_carrier'        => false,
            'source_location_id'       => $this->qc_stock_location_id,
            'destination_location_id'  => $this->lot_stock_location_id,
            'route_id'                 => $this->reception_route_id,
            'operation_type_id'        => $this->store_type_id,
            'creator_id'               => $this->creator_id,
            'company_id'               => $this->company_id,
            'deleted_at'               => $this->reception_steps === ReceptionStep::THREE_STEPS ? null : now(),
        ])->id;

        $this->ruleIds[] = Rule::create([
            'sort'                     => 8,
            'name'                     => $this->code.': Stock → Customers',
            'route_sort'               => 8,
            'group_propagation_option' => GroupPropagation::PROPAGATE,
            'action'                   => RuleAction::PULL,
            'procure_method'           => ProcureMethod::MAKE_TO_STOCK,
            'auto'                     => RuleAuto::MANUAL,
            'propagate_cancel'         => false,
            'propagate_carrier'        => true,
            'source_location_id'       => $this->lot_stock_location_id,
            'destination_location_id'  => $customerLocation->id,
            'route_id'                 => $this->delivery_route_id,
            'operation_type_id'        => $this->pick_type_id,
            'creator_id'               => $this->creator_id,
            'company_id'               => $this->company_id,
            'deleted_at'               => $this->delivery_steps === DeliveryStep::ONE_STEP ? now() : null,
        ])->id;

        $this->ruleIds[] = Rule::create([
            'sort'                     => 9,
            'name'                     => $this->code.': Packing Zone → Output',
            'route_sort'               => 9,
            'group_propagation_option' => GroupPropagation::PROPAGATE,
            'action'                   => RuleAction::PUSH,
            'procure_method'           => ProcureMethod::MAKE_TO_ORDER,
            'auto'                     => RuleAuto::MANUAL,
            'propagate_cancel'         => false,
            'propagate_carrier'        => true,
            'source_location_id'       => $this->pack_stock_location_id,
            'destination_location_id'  => $this->output_stock_location_id,
            'route_id'                 => $this->delivery_route_id,
            'operation_type_id'        => $this->pack_type_id,
            'creator_id'               => $this->creator_id,
            'company_id'               => $this->company_id,
            'deleted_at'               => $this->delivery_steps === DeliveryStep::THREE_STEPS ? null : now(),
        ])->id;

        $this->ruleIds[] = Rule::create([
            'sort'                     => 10,
            'name'                     => $this->code.': Output → Customers',
            'route_sort'               => 10,
            'group_propagation_option' => GroupPropagation::PROPAGATE,
            'action'                   => RuleAction::PUSH,
            'procure_method'           => ProcureMethod::MAKE_TO_ORDER,
            'auto'                     => RuleAuto::MANUAL,
            'propagate_cancel'         => false,
            'propagate_carrier'        => true,
            'source_location_id'       => $this->output_stock_location_id,
            'destination_location_id'  => $customerLocation->id,
            'route_id'                 => $this->delivery_route_id,
            'operation_type_id'        => $this->out_type_id,
            'creator_id'               => $this->creator_id,
            'company_id'               => $this->company_id,
            'deleted_at'               => $this->delivery_steps === DeliveryStep::ONE_STEP ? now() : null,
        ])->id;

        $this->ruleIds[] = Rule::create([
            'sort'                     => 11,
            'name'                     => $this->code.': Input → Stock',
            'route_sort'               => 11,
            'group_propagation_option' => GroupPropagation::PROPAGATE,
            'action'                   => RuleAction::PUSH,
            'procure_method'           => ProcureMethod::MAKE_TO_ORDER,
            'auto'                     => RuleAuto::MANUAL,
            'propagate_cancel'         => false,
            'propagate_carrier'        => false,
            'source_location_id'       => $this->input_stock_location_id,
            'destination_location_id'  => $this->lot_stock_location_id,
            'route_id'                 => $this->reception_route_id,
            'operation_type_id'        => $this->store_type_id,
            'creator_id'               => $this->creator_id,
            'company_id'               => $this->company_id,
            'deleted_at'               => $this->reception_steps === ReceptionStep::TWO_STEPS ? null : now(),
        ])->id;

        $this->ruleIds[] = Rule::create([
            'sort'                     => 12,
            'name'                     => $this->code.': False → Customers',
            'route_sort'               => 12,
            'group_propagation_option' => GroupPropagation::PROPAGATE,
            'action'                   => RuleAction::BUY,
            'procure_method'           => ProcureMethod::MAKE_TO_STOCK,
            'auto'                     => RuleAuto::MANUAL,
            'propagate_cancel'         => false,
            'propagate_carrier'        => false,
            'source_location_id'       => null,
            'destination_location_id'  => $customerLocation->id,
            'route_id'                 => $this->crossdock_route_id,
            'operation_type_id'        => $this->in_type_id,
            'creator_id'               => $this->creator_id,
            'company_id'               => $this->company_id,
            'deleted_at'               => in_array($this->reception_steps, [ReceptionStep::TWO_STEPS, ReceptionStep::THREE_STEPS]) &&
                in_array($this->delivery_steps, [DeliveryStep::TWO_STEPS, DeliveryStep::THREE_STEPS]) ? null : now(),
        ])->id;
    }

    /**
     * From here on the warehouse reaches its own locations, transfer types,
     * routes and rules by their keys, past every global scope (archived ones
     * included). Whoever acts may be working in another company: a Super
     * Admin who adds a company made its warehouse, and the scoped updates
     * silently missed every row (found in production 2026-12-20). Do not go
     * back to `withTrashed()`, which keeps the company scope.
     */
    protected function finalizeWarehouseCreation(): void
    {
        $this->linkOwnRecords();

        $this->routes()->sync([
            $this->reception_route_id,
            $this->delivery_route_id,
            $this->crossdock_route_id,
        ]);
    }

    protected function linkOwnRecords(): void
    {
        Location::withoutGlobalScopes()->whereIn('id', [
            $this->view_location_id,
            $this->lot_stock_location_id,
            $this->input_stock_location_id,
            $this->qc_stock_location_id,
            $this->output_stock_location_id,
            $this->pack_stock_location_id,
        ])->update(['warehouse_id' => $this->id]);

        $operationTypeIds = [
            $this->in_type_id,
            $this->out_type_id,
            $this->pick_type_id,
            $this->pack_type_id,
            $this->qc_type_id,
            $this->store_type_id,
            $this->internal_type_id,
            $this->xdock_type_id,
        ];

        OperationType::withoutGlobalScopes()->whereIn('id', $operationTypeIds)->update(['warehouse_id' => $this->id]);

        OperationType::withoutGlobalScopes()->whereIn('id', $operationTypeIds)->get()->each(
            fn (OperationType $operationType) => $operationType->syncSequence()
        );

        Rule::withoutGlobalScopes()->whereIn('id', $this->ruleIds)->update(['warehouse_id' => $this->id]);
    }

    /**
     * Repairs a warehouse made before 2026-12-20 from another company: its
     * location tree, then every link. Safe to run on a sound one.
     */
    public function repairOwnRecords(): void
    {
        $view = Location::withoutGlobalScopes()->find($this->view_location_id);

        if (! $view) {
            return;
        }

        $view->updateChildrenParentPaths();

        $view->updateChildrenFullNames();

        $this->ruleIds = Rule::withoutGlobalScopes()
            ->where('company_id', $this->company_id)
            ->whereNull('warehouse_id')
            ->whereIn('operation_type_id', array_filter([
                $this->in_type_id,
                $this->out_type_id,
                $this->pick_type_id,
                $this->pack_type_id,
                $this->qc_type_id,
                $this->store_type_id,
                $this->internal_type_id,
                $this->xdock_type_id,
            ]))
            ->pluck('id')
            ->all();

        $this->linkOwnRecords();

        // Shelves and zones people added since then.
        Location::withoutGlobalScopes()
            ->where('company_id', $this->company_id)
            ->whereNull('warehouse_id')
            ->where('parent_path', 'like', $view->parent_path.'%')
            ->update(['warehouse_id' => $this->id]);
    }

    protected function syncWarehouseConfiguration(): void
    {
        $supplierLocation = Location::where('type', LocationType::SUPPLIER)->first();

        $customerLocation = Location::where('type', LocationType::CUSTOMER)->first();

        if (! $supplierLocation || ! $customerLocation) {
            return;
        }

        $this->updateLocations(
            'reception_steps',
            [
                ReceptionStep::ONE_STEP->value => [
                    'archive' => [$this->input_stock_location_id, $this->qc_stock_location_id],
                ],
                ReceptionStep::TWO_STEPS->value => [
                    'restore' => [$this->input_stock_location_id],
                    'archive' => [$this->qc_stock_location_id],
                ],
                ReceptionStep::THREE_STEPS->value => [
                    'restore' => [$this->input_stock_location_id, $this->qc_stock_location_id],
                ],
            ]
        );

        $this->updateLocations(
            'delivery_steps',
            [
                DeliveryStep::ONE_STEP->value => [
                    'archive' => [$this->output_stock_location_id, $this->pack_stock_location_id],
                ],
                DeliveryStep::TWO_STEPS->value => [
                    'restore' => [$this->output_stock_location_id],
                    'archive' => [$this->pack_stock_location_id],
                ],
                DeliveryStep::THREE_STEPS->value => [
                    'restore' => [$this->output_stock_location_id, $this->pack_stock_location_id],
                ],
            ]
        );

        $this->updateOperationTypes(
            'reception_steps',
            [
                ReceptionStep::ONE_STEP->value => [
                    'update' => [
                        $this->in_type_id => [
                            'source_location_id'      => $supplierLocation->id,
                            'destination_location_id' => $this->lot_stock_location_id,
                            'deleted_at'              => null,
                        ],
                    ],
                    'archive' => [$this->store_type_id, $this->qc_type_id],
                ],
                ReceptionStep::TWO_STEPS->value => [
                    'update' => [
                        $this->in_type_id => [
                            'source_location_id'      => $supplierLocation->id,
                            'destination_location_id' => $this->input_stock_location_id,
                            'deleted_at'              => null,
                        ],
                        $this->store_type_id => [
                            'source_location_id'      => $this->input_stock_location_id,
                            'destination_location_id' => $this->lot_stock_location_id,
                            'deleted_at'              => null,
                        ],
                    ],
                    'archive' => [$this->qc_type_id],
                ],
                ReceptionStep::THREE_STEPS->value => [
                    'update' => [
                        $this->in_type_id => [
                            'source_location_id'      => $supplierLocation->id,
                            'destination_location_id' => $this->input_stock_location_id,
                            'deleted_at'              => null,
                        ],
                        $this->qc_type_id => [
                            'source_location_id'      => $this->input_stock_location_id,
                            'destination_location_id' => $this->qc_stock_location_id,
                            'deleted_at'              => null,
                        ],
                        $this->store_type_id => [
                            'source_location_id'      => $this->qc_stock_location_id,
                            'destination_location_id' => $this->lot_stock_location_id,
                            'deleted_at'              => null,
                        ],
                    ],
                ],
            ]
        );

        $this->updateOperationTypes(
            'delivery_steps',
            [
                DeliveryStep::ONE_STEP->value => [
                    'update' => [
                        $this->out_type_id => [
                            'source_location_id'      => $this->lot_stock_location_id,
                            'destination_location_id' => $customerLocation->id,
                            'deleted_at'              => null,
                        ],
                    ],
                    'archive' => [$this->pick_type_id, $this->pack_type_id],
                ],
                DeliveryStep::TWO_STEPS->value => [
                    'update' => [
                        $this->pick_type_id => [
                            'source_location_id'      => $this->lot_stock_location_id,
                            'destination_location_id' => $this->output_stock_location_id,
                            'deleted_at'              => null,
                        ],
                        $this->out_type_id => [
                            'source_location_id'      => $this->output_stock_location_id,
                            'destination_location_id' => $customerLocation->id,
                            'deleted_at'              => null,
                        ],
                    ],
                    'archive' => [$this->pack_type_id],
                ],
                DeliveryStep::THREE_STEPS->value => [
                    'update' => [
                        $this->pick_type_id => [
                            'source_location_id'      => $this->lot_stock_location_id,
                            'destination_location_id' => $this->pack_stock_location_id,
                            'deleted_at'              => null,
                        ],
                        $this->pack_type_id => [
                            'source_location_id'      => $this->pack_stock_location_id,
                            'destination_location_id' => $this->output_stock_location_id,
                            'deleted_at'              => null,
                        ],
                        $this->out_type_id => [
                            'source_location_id'      => $this->output_stock_location_id,
                            'destination_location_id' => $customerLocation->id,
                            'deleted_at'              => null,
                        ],
                    ],
                ],
            ]
        );

        if (
            in_array($this->reception_steps, [ReceptionStep::TWO_STEPS, ReceptionStep::THREE_STEPS], true)
            && in_array($this->delivery_steps, [DeliveryStep::TWO_STEPS, DeliveryStep::THREE_STEPS], true)
        ) {
            OperationType::withoutGlobalScopes()->whereIn('id', [$this->xdock_type_id])->update(['deleted_at' => null]);

            Route::withoutGlobalScopes()->whereIn('id', [$this->crossdock_route_id])->update(['deleted_at' => null]);

            Rule::withoutGlobalScopes()->where('route_id', $this->crossdock_route_id)->update(['deleted_at' => null]);
        } else {
            OperationType::withoutGlobalScopes()->whereIn('id', [$this->xdock_type_id])->update(['deleted_at' => now()]);

            Route::withoutGlobalScopes()->whereIn('id', [$this->crossdock_route_id])->update(['deleted_at' => now()]);

            Rule::withoutGlobalScopes()->where('route_id', $this->crossdock_route_id)->update(['deleted_at' => now()]);
        }

        $this->receptionRoute?->update([
            'name' => match ($this->reception_steps) {
                ReceptionStep::ONE_STEP    => $this->name.': Receive in 1 step (Stock)',
                ReceptionStep::TWO_STEPS   => $this->name.': Receive in 2 steps (Input + Stock)',
                ReceptionStep::THREE_STEPS => $this->name.': Receive in 3 steps (Input + Quality + Stock)',
            },
        ]);

        $this->deliveryRoute?->update([
            'name' => match ($this->delivery_steps) {
                DeliveryStep::ONE_STEP    => $this->name.': Deliver in 1 step (Ship)',
                DeliveryStep::TWO_STEPS   => $this->name.': Deliver in 2 steps (Pick + Ship)',
                DeliveryStep::THREE_STEPS => $this->name.': Deliver in 3 steps (Pick + Pack + Ship)',
            },
        ]);

        $this->updateRules(
            'reception_steps',
            [
                ReceptionStep::ONE_STEP->value => [
                    'restore' => [
                        // WH: Vendors → Stock => Partners/Vendors → WH/Stock
                        ['source_location_id' => $supplierLocation->id, 'destination_location_id' => $this->lot_stock_location_id, 'operation_type_id' => $this->in_type_id],
                    ],
                    'archive' => [
                        // WH: Input → Quality Control => WH/Input → WH/Quality Control
                        ['source_location_id' => $this->input_stock_location_id, 'destination_location_id' => $this->qc_stock_location_id, 'operation_type_id' => $this->qc_type_id],
                        // WH: Quality Control → Stock => WH/Quality Control → WH/Stock
                        ['source_location_id' => $this->qc_stock_location_id, 'destination_location_id' => $this->lot_stock_location_id, 'operation_type_id' => $this->store_type_id],
                        // WH: Input → Stock => WH/Input → WH/Stock
                        ['source_location_id' => $this->input_stock_location_id, 'destination_location_id' => $this->lot_stock_location_id, 'operation_type_id' => $this->store_type_id],
                    ],
                ],
                ReceptionStep::TWO_STEPS->value => [
                    'restore' => [
                        // WH: Vendors → Stock => Partners/Vendors → WH/Stock
                        ['source_location_id' => $supplierLocation->id, 'destination_location_id' => $this->lot_stock_location_id, 'operation_type_id' => $this->in_type_id],
                        // WH: Input → Stock => WH/Input → WH/Stock
                        ['source_location_id' => $this->input_stock_location_id, 'destination_location_id' => $this->lot_stock_location_id, 'operation_type_id' => $this->store_type_id],
                    ],
                    'archive' => [
                        // WH: Input → Quality Control => WH/Input → WH/Quality Control
                        ['source_location_id' => $this->input_stock_location_id, 'destination_location_id' => $this->qc_stock_location_id, 'operation_type_id' => $this->qc_type_id],
                        // WH: Quality Control → Stock => WH/Quality Control → WH/Stock
                        ['source_location_id' => $this->qc_stock_location_id, 'destination_location_id' => $this->lot_stock_location_id, 'operation_type_id' => $this->store_type_id],
                    ],
                ],
                ReceptionStep::THREE_STEPS->value => [
                    'restore' => [
                        // WH: Vendors → Stock => Partners/Vendors → WH/Stock
                        ['source_location_id' => $supplierLocation->id, 'destination_location_id' => $this->lot_stock_location_id, 'operation_type_id' => $this->in_type_id],
                        // WH: Input → Quality Control => WH/Input → WH/Quality Control
                        ['source_location_id' => $this->input_stock_location_id, 'destination_location_id' => $this->qc_stock_location_id, 'operation_type_id' => $this->qc_type_id],
                        // WH: Quality Control → Stock => WH/Quality Control → WH/Stock
                        ['source_location_id' => $this->qc_stock_location_id, 'destination_location_id' => $this->lot_stock_location_id, 'operation_type_id' => $this->store_type_id],
                    ],
                    'archive' => [
                        // WH: Input → Stock => WH/Input → WH/Stock
                        ['source_location_id' => $this->input_stock_location_id, 'destination_location_id' => $this->lot_stock_location_id, 'operation_type_id' => $this->store_type_id],
                    ],
                ],
            ]
        );

        $this->updateRules(
            'delivery_steps',
            [
                DeliveryStep::ONE_STEP->value => [
                    'restore' => [
                        // WH: Stock → Customers => WH/Stock → Partners/Customers
                        ['source_location_id' => $this->lot_stock_location_id, 'destination_location_id' => $customerLocation->id, 'operation_type_id' => $this->out_type_id],
                    ],
                    'archive' => [
                        // WH: Stock → Customers => WH/Stock → Partners/Customers
                        ['source_location_id' => $this->lot_stock_location_id, 'destination_location_id' => $customerLocation->id, 'operation_type_id' => $this->pick_type_id],
                        // WH: Packing Zone → Output => WH/Packing Zone → WH/Output
                        ['source_location_id' => $this->pack_stock_location_id, 'destination_location_id' => $this->output_stock_location_id, 'operation_type_id' => $this->pack_type_id],
                        // WH: Output → Customers => WH/Output → Partners/Customers
                        ['source_location_id' => $this->output_stock_location_id, 'destination_location_id' => $customerLocation->id, 'operation_type_id' => $this->out_type_id],
                    ],
                ],
                DeliveryStep::TWO_STEPS->value => [
                    'restore' => [
                        // WH: Stock → Customers => WH/Stock → Partners/Customers
                        ['source_location_id' => $this->lot_stock_location_id, 'destination_location_id' => $customerLocation->id, 'operation_type_id' => $this->pick_type_id],
                        // WH: Output → Customers => WH/Output → Partners/Customers
                        ['source_location_id' => $this->output_stock_location_id, 'destination_location_id' => $customerLocation->id, 'operation_type_id' => $this->out_type_id],
                    ],
                    'archive' => [
                        // WH: Stock → Customers => WH/Stock → Partners/Customers
                        ['source_location_id' => $this->lot_stock_location_id, 'destination_location_id' => $customerLocation->id, 'operation_type_id' => $this->out_type_id],
                        // WH: Packing Zone → Output => WH/Packing Zone → WH/Output
                        ['source_location_id' => $this->pack_stock_location_id, 'destination_location_id' => $this->output_stock_location_id, 'operation_type_id' => $this->pack_type_id],
                    ],
                ],
                DeliveryStep::THREE_STEPS->value => [
                    'restore' => [
                        // WH: Stock → Customers => WH/Stock → Partners/Customers
                        ['source_location_id' => $this->lot_stock_location_id, 'destination_location_id' => $customerLocation->id, 'operation_type_id' => $this->pick_type_id],
                        // WH: Packing Zone → Output => WH/Packing Zone → WH/Output
                        ['source_location_id' => $this->pack_stock_location_id, 'destination_location_id' => $this->output_stock_location_id, 'operation_type_id' => $this->pack_type_id],
                        // WH: Output → Customers => WH/Output → Partners/Customers
                        ['source_location_id' => $this->output_stock_location_id, 'destination_location_id' => $customerLocation->id, 'operation_type_id' => $this->out_type_id],
                    ],
                    'archive' => [
                        // WH: Stock → Customers => WH/Stock → Partners/Customers
                        ['source_location_id' => $this->lot_stock_location_id, 'destination_location_id' => $customerLocation->id, 'operation_type_id' => $this->out_type_id],
                    ],
                ],
            ]
        );
    }

    protected function updateLocations(string $stepType, array $steps): void
    {
        $currentStep = $this->{$stepType}?->value ?? $this->{$stepType};

        if (! $currentStep || ! isset($steps[$currentStep])) {
            return;
        }

        $actions = $steps[$currentStep];

        if (isset($actions['archive'])) {
            Location::withoutGlobalScopes()
                ->whereIn('id', $actions['archive'])
                ->whereNull('deleted_at')
                ->get()
                ->each(fn (Location $location) => $location->delete());
        }

        if (isset($actions['restore'])) {
            Location::withoutGlobalScopes()
                ->whereIn('id', $actions['restore'])
                ->whereNotNull('deleted_at')
                ->get()
                ->each(fn (Location $location) => $location->restore());
        }
    }

    protected function updateOperationTypes(string $stepType, array $steps): void
    {
        $currentStep = $this->{$stepType}?->value ?? $this->{$stepType};

        if (! $currentStep || ! isset($steps[$currentStep])) {
            return;
        }

        $actions = $steps[$currentStep];

        if (isset($actions['archive'])) {
            OperationType::withoutGlobalScopes()->whereIn('id', $actions['archive'])->update(['deleted_at' => now()]);
        }

        if (isset($actions['update'])) {
            foreach ($actions['update'] as $id => $update) {
                OperationType::withoutGlobalScopes()
                    ->where('id', $id)
                    ->update($update);
            }
        }
    }

    protected function updateRules(string $stepType, array $steps): void
    {
        $currentStep = $this->{$stepType}?->value ?? $this->{$stepType};

        if (! $currentStep || ! isset($steps[$currentStep])) {
            return;
        }

        $actions = $steps[$currentStep];

        if (isset($actions['archive'])) {
            foreach ($actions['archive'] as $conditions) {
                Rule::withoutGlobalScopes()
                    ->where($conditions)
                    ->update(['deleted_at' => now()]);
            }
        }

        if (isset($actions['restore'])) {
            foreach ($actions['restore'] as $conditions) {
                Rule::withoutGlobalScopes()
                    ->where($conditions)
                    ->update(['deleted_at' => null]);
            }
        }
    }

    protected static function newFactory(): WarehouseFactory
    {
        return WarehouseFactory::new();
    }

    protected function resolveMtoRouteId(): int
    {
        $query = fn () => Route::withoutGlobalScopes()->where('name', static::MTO_ROUTE_NAME);

        $route = $query()->where('company_id', $this->company_id)->first()
            ?? $query()->whereNull('company_id')->first();

        if ($route) {
            return $route->id;
        }

        return Route::create([
            'sort'                        => 1,
            'name'                        => static::MTO_ROUTE_NAME,
            'product_selectable'          => true,
            'product_category_selectable' => false,
            'warehouse_selectable'        => false,
            'packaging_selectable'        => false,
            'company_id'                  => $this->company_id,
            'creator_id'                  => $this->creator_id,
            'deleted_at'                  => now(),
        ])->id;
    }
}
