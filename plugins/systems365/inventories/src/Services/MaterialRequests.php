<?php

namespace Systems365\Inventory\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\MaterialRequestState;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\MoveType;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\ProcureMethod;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\MaterialRequest;
use Systems365\Inventory\Models\MaterialRequestLine;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Enums\QtyReceivedMethod;
use Systems365\Purchase\Facades\PurchaseOrder as PurchaseOrderFacade;
use Systems365\Purchase\Models\Order as PurchaseOrder;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Services\SequenceService;

/**
 * Material requests (I8, INV-D5; user 2026-12-02, I8-D1 to I8-D3).
 *
 * Someone asks for stock for a destination location. Approving it — a
 * separate permission, and the requester may approve their own — turns what
 * is on hand into one internal transfer and the shortfall into one draft
 * purchase order when this company has Purchases. The purchase order is not
 * sent and not confirmed.
 */
class MaterialRequests
{
    public const PERMISSION_APPROVE = 'approve_inventory_material::request';

    public function submit(MaterialRequest $request): MaterialRequest
    {
        return DB::transaction(function () use ($request): MaterialRequest {
            $request = $this->lock($request);
            $this->guard($request, 'update_inventory_material::request');
            $this->assertState($request, MaterialRequestState::DRAFT, 'inventories::material-requests.errors.not-draft');
            $this->assertShape($request);

            $request->forceFill([
                'state'        => MaterialRequestState::SUBMITTED,
                'requested_by' => Auth::guard('web')->id(),
            ])->save();

            return $request->refresh();
        });
    }

    /**
     * @return array<int, array{line: MaterialRequestLine, on_hand: float, transfer_quantity: float, purchase_quantity: float}>
     */
    public function split(MaterialRequest $request): array
    {
        $this->assertCompany((int) $request->company_id);

        $rows = [];

        foreach ($request->lines()->with('product.uom')->get() as $line) {
            $product = Product::withoutGlobalScopes()->find($line->product_id);
            $onHand = $product ? $this->onHand($request, $product) : 0.0;
            $asked = (float) $line->quantity;
            $rounding = $product?->uom?->rounding ?? 0.0001;
            $transfer = min($asked, max(0.0, $onHand));

            if (float_compare($transfer, 0.0, precisionRounding: $rounding) <= 0) {
                $transfer = 0.0;
            }

            $purchase = $asked - $transfer;

            if (float_compare($purchase, 0.0, precisionRounding: $rounding) <= 0) {
                $purchase = 0.0;
            }

            $rows[] = [
                'line'              => $line,
                'on_hand'           => $onHand,
                'transfer_quantity' => $transfer,
                'purchase_quantity' => $purchase,
            ];
        }

        return $rows;
    }

    public function needsVendor(MaterialRequest $request): bool
    {
        if (! $this->orderingIsPossible($request)) {
            return false;
        }

        foreach ($this->split($request) as $row) {
            if ($row['purchase_quantity'] > 0) {
                return true;
            }
        }

        return false;
    }

    public function approve(MaterialRequest $request, ?int $vendorId = null): MaterialRequest
    {
        return DB::transaction(function () use ($request, $vendorId): MaterialRequest {
            $request = $this->lock($request);
            $this->guard($request, self::PERMISSION_APPROVE);
            $this->assertState($request, MaterialRequestState::SUBMITTED, 'inventories::material-requests.errors.not-submitted');
            $this->assertShape($request);

            $split = $this->split($request);
            $transferRows = array_values(array_filter($split, fn (array $row): bool => $row['transfer_quantity'] > 0));
            $purchaseRows = array_values(array_filter($split, fn (array $row): bool => $row['purchase_quantity'] > 0));
            $unordered = null;
            $order = null;

            if ($purchaseRows !== []) {
                if ($this->orderingIsPossible($request)) {
                    // They can raise the purchase order, so a missing vendor is
                    // a mistake to correct, not a shortfall to leave behind.
                    if (! $vendorId) {
                        throw ValidationException::withMessages([
                            'vendor_id' => __('inventories::material-requests.errors.vendor-required'),
                        ]);
                    }
                } else {
                    $unordered = $this->whyCannotOrder($request);

                    if ($transferRows === []) {
                        throw ValidationException::withMessages([
                            'purchase' => $unordered,
                        ]);
                    }
                }
            }

            $operation = $transferRows === [] ? null : $this->createTransfer($request, $transferRows);

            if ($purchaseRows !== [] && $unordered === null) {
                $order = $this->createPurchase($request, $purchaseRows, (int) $vendorId);
            }

            foreach ($split as $row) {
                $row['line']->forceFill([
                    'transfer_quantity' => $row['transfer_quantity'],
                    'purchase_quantity' => $row['purchase_quantity'],
                ])->save();
            }

            $request->forceFill([
                'state'            => MaterialRequestState::FULFILLED,
                'operation_id'     => $operation?->getKey(),
                'purchase_order_id'=> $order?->getKey(),
                'decided_by'       => Auth::guard('web')->id(),
                'decided_at'       => now(),
                'unordered_reason' => $unordered,
            ])->save();

            return $request->refresh();
        });
    }

    public function refuse(MaterialRequest $request, string $reason): MaterialRequest
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'refusal_reason' => __('inventories::material-requests.errors.reason-required'),
            ]);
        }

        return DB::transaction(function () use ($request, $reason): MaterialRequest {
            $request = $this->lock($request);
            $this->guard($request, self::PERMISSION_APPROVE);
            $this->assertState($request, MaterialRequestState::SUBMITTED, 'inventories::material-requests.errors.not-submitted');

            $request->forceFill([
                'state'          => MaterialRequestState::REFUSED,
                'refusal_reason' => $reason,
                'decided_by'     => Auth::guard('web')->id(),
                'decided_at'     => now(),
            ])->save();

            return $request->refresh();
        });
    }

    public function cancel(MaterialRequest $request): MaterialRequest
    {
        return DB::transaction(function () use ($request): MaterialRequest {
            $request = $this->lock($request);
            $this->assertCompany((int) $request->company_id);

            $user = $this->actor();
            $allowed = $user->can('update_inventory_material::request')
                || $user->can(self::PERMISSION_APPROVE);

            if (! $allowed) {
                throw ValidationException::withMessages([
                    'permission' => __('inventories::material-requests.errors.not-allowed'),
                ]);
            }

            if (! in_array($request->state, [MaterialRequestState::DRAFT, MaterialRequestState::SUBMITTED], true)) {
                throw ValidationException::withMessages([
                    'state' => __('inventories::material-requests.errors.cannot-cancel'),
                ]);
            }

            $request->forceFill([
                'state'      => MaterialRequestState::CANCELLED,
                'decided_by' => $user->id,
                'decided_at' => now(),
            ])->save();

            return $request->refresh();
        });
    }

    /**
     * Quantity still free in the source warehouse, excluding stock that is
     * already at the destination. Reserved stock is not free: a delivery
     * already holds it.
     */
    public function onHand(MaterialRequest $request, Product $product): float
    {
        $warehouse = Warehouse::withoutGlobalScopes()->find($request->warehouse_id);
        $stock = $warehouse
            ? Location::withoutGlobalScopes()->find($warehouse->lot_stock_location_id)
            : null;
        $destination = Location::withoutGlobalScopes()->find($request->location_id);

        if (! $stock?->parent_path || ! $destination?->parent_path) {
            return 0.0;
        }

        $excluded = Location::withoutGlobalScopes()
            ->where('parent_path', 'like', $destination->parent_path.'%')
            ->pluck('id');

        $sourceIds = Location::withoutGlobalScopes()
            ->where('parent_path', 'like', $stock->parent_path.'%')
            ->whereNotIn('id', $excluded)
            ->pluck('id');

        $available = (float) ProductQuantity::withoutGlobalScopes()
            ->where('company_id', $request->company_id)
            ->where('product_id', $product->id)
            ->whereIn('location_id', $sourceIds)
            ->selectRaw('COALESCE(SUM(quantity - reserved_quantity), 0) as available')
            ->value('available');

        return max(0.0, $available);
    }

    protected function lock(MaterialRequest $request): MaterialRequest
    {
        $locked = MaterialRequest::withoutGlobalScopes()->whereKey($request->getKey())->lockForUpdate()->first();

        if (! $locked) {
            throw ValidationException::withMessages([
                'request' => __('inventories::material-requests.errors.missing'),
            ]);
        }

        return $locked;
    }

    protected function guard(MaterialRequest $request, string $permission): void
    {
        $this->assertCompany((int) $request->company_id);

        if (! $this->actor()->can($permission)) {
            throw ValidationException::withMessages([
                'permission' => __('inventories::material-requests.errors.not-allowed'),
            ]);
        }
    }

    /**
     * The record's company, not the session's. Gate::before lets a super
     * admin skip the policy, so the service repeats the module check and
     * refuses a company the actor may not write to.
     */
    protected function assertCompany(int $companyId): void
    {
        PluginEntitlement::assertForCompany('inventories', $companyId);

        if (! app(CompanyContext::class)->mayWriteTo($companyId)) {
            throw ValidationException::withMessages([
                'company' => __('inventories::material-requests.errors.other-company'),
            ]);
        }
    }

    protected function assertState(MaterialRequest $request, MaterialRequestState $state, string $message): void
    {
        if ($request->state !== $state) {
            throw ValidationException::withMessages([
                'state' => __($message),
            ]);
        }
    }

    protected function assertShape(MaterialRequest $request): void
    {
        $companyId = (int) $request->company_id;
        $warehouse = Warehouse::withoutGlobalScopes()->find($request->warehouse_id);
        $location = Location::withoutGlobalScopes()->find($request->location_id);
        $stock = $warehouse
            ? Location::withoutGlobalScopes()->find($warehouse->lot_stock_location_id)
            : null;

        if (! $warehouse || (int) $warehouse->company_id !== $companyId) {
            throw ValidationException::withMessages([
                'warehouse_id' => __('inventories::material-requests.errors.warehouse'),
            ]);
        }

        if (! $location
            || (int) $location->company_id !== $companyId
            || $location->type !== LocationType::INTERNAL
            || ! $stock?->parent_path
            || str_starts_with((string) $location->parent_path, $stock->parent_path)
        ) {
            throw ValidationException::withMessages([
                'location_id' => __('inventories::material-requests.errors.location'),
            ]);
        }

        $lines = $request->lines()->get();

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages([
                'lines' => __('inventories::material-requests.errors.no-lines'),
            ]);
        }

        foreach ($lines as $line) {
            $product = Product::withoutGlobalScopes()->find($line->product_id);

            if (! $product || ($product->company_id !== null && (int) $product->company_id !== $companyId)) {
                throw ValidationException::withMessages([
                    'lines' => __('inventories::material-requests.errors.product'),
                ]);
            }

            if (float_compare((float) $line->quantity, 0.0, precisionRounding: $product->uom->rounding ?? 0.0001) <= 0) {
                throw ValidationException::withMessages([
                    'lines' => __('inventories::material-requests.errors.quantity'),
                ]);
            }
        }
    }

    /**
     * @param  array<int, array{line: MaterialRequestLine, transfer_quantity: float}>  $rows
     */
    protected function createTransfer(MaterialRequest $request, array $rows): Operation
    {
        $warehouse = Warehouse::withoutGlobalScopes()->findOrFail($request->warehouse_id);
        $type = OperationType::withTrashed()->find($warehouse->internal_type_id);

        // The internal type is removed while storage locations are off, and
        // there is then nowhere for the goods to arrive that is not already
        // the warehouse stock.
        if (! $type || $type->trashed() || (int) $type->company_id !== (int) $request->company_id) {
            throw ValidationException::withMessages([
                'warehouse_id' => __('inventories::material-requests.errors.no-internal-type'),
            ]);
        }

        $operation = Operation::create([
            'origin'                   => $request->name,
            'state'                    => OperationState::DRAFT,
            'move_type'                => MoveType::DIRECT,
            'scheduled_at'             => $request->needed_on ?? now(),
            'operation_type_id'        => $type->id,
            'source_location_id'       => $warehouse->lot_stock_location_id,
            'destination_location_id'  => $request->location_id,
            'company_id'               => $request->company_id,
        ]);

        foreach ($rows as $row) {
            $line = $row['line'];
            $product = Product::withoutGlobalScopes()->findOrFail($line->product_id);

            Move::create([
                'name'                    => $product->name,
                'state'                   => MoveState::DRAFT,
                'procure_method'          => ProcureMethod::MAKE_TO_STOCK,
                'product_uom_qty'         => $row['transfer_quantity'],
                'quantity'                => 0,
                'product_id'              => $product->id,
                'uom_id'                  => $product->uom_id,
                'operation_id'            => $operation->id,
                'operation_type_id'       => $type->id,
                'source_location_id'      => $warehouse->lot_stock_location_id,
                'destination_location_id' => $request->location_id,
                'company_id'              => $request->company_id,
                'scheduled_at'            => $request->needed_on ?? now(),
            ]);
        }

        return app(TransferWorkflow::class)->reserve($operation->refresh());
    }

    /**
     * @param  array<int, array{line: MaterialRequestLine, purchase_quantity: float}>  $rows
     */
    protected function createPurchase(MaterialRequest $request, array $rows, int $vendorId): PurchaseOrder
    {
        $partner = Partner::withoutGlobalScopes()->find($vendorId);

        if (! $partner || ($partner->company_id !== null && (int) $partner->company_id !== (int) $request->company_id)) {
            throw ValidationException::withMessages([
                'vendor_id' => __('inventories::material-requests.errors.vendor'),
            ]);
        }

        $company = Company::withoutGlobalScopes()->findOrFail($request->company_id);
        $warehouse = Warehouse::withoutGlobalScopes()->findOrFail($request->warehouse_id);

        SequenceService::ensure('purchases.order', (int) $request->company_id, [
            'name'   => 'Purchase Order',
            'prefix' => 'PO-',
        ]);

        $order = PurchaseOrder::query()->create([
            'company_id'        => $request->company_id,
            'partner_id'        => $partner->id,
            'currency_id'       => $company->currency_id,
            'user_id'           => Auth::guard('web')->id(),
            'creator_id'        => Auth::guard('web')->id(),
            'ordered_at'        => now(),
            'origin'            => $request->name,
            'operation_type_id' => $warehouse->in_type_id,
            'state'             => OrderState::DRAFT,
        ]);

        foreach ($rows as $sort => $row) {
            $line = $row['line'];
            $product = Product::withoutGlobalScopes()->findOrFail($line->product_id);

            $order->lines()->create([
                'sort'                => $sort,
                'name'                => $line->description ?: $product->name,
                'state'               => OrderState::DRAFT->value,
                'qty_received_method' => QtyReceivedMethod::STOCK_MOVE,
                'product_id'          => $product->id,
                'uom_id'              => $product->uom_id,
                'product_qty'         => $row['purchase_quantity'],
                'product_uom_qty'     => $row['purchase_quantity'],
                'price_unit'          => (float) ($product->cost ?? 0),
                'discount'            => 0,
                'partner_id'          => $partner->id,
                'currency_id'         => $company->currency_id,
                'company_id'          => $request->company_id,
                'creator_id'          => Auth::guard('web')->id(),
            ]);
        }

        return PurchaseOrderFacade::computePurchaseOrder($order->refresh());
    }

    protected function whyCannotOrder(MaterialRequest $request): string
    {
        if (! Package::isPluginInstalled('purchases') || ! PluginEntitlement::enabledForCompany('purchases', (int) $request->company_id)) {
            return __('inventories::material-requests.errors.purchases-unavailable');
        }

        if (! $this->actor()->can('create_purchase_purchase::order')) {
            return __('inventories::material-requests.errors.cannot-order');
        }

        $warehouse = Warehouse::withoutGlobalScopes()->find($request->warehouse_id);

        if (! $warehouse?->in_type_id) {
            return __('inventories::material-requests.errors.no-receipt-type');
        }

        return __('inventories::material-requests.errors.no-currency');
    }

    protected function orderingIsPossible(MaterialRequest $request): bool
    {
        $warehouse = Warehouse::withoutGlobalScopes()->find($request->warehouse_id);

        return $this->canOrder((int) $request->company_id) && (bool) $warehouse?->in_type_id;
    }

    protected function canOrder(int $companyId): bool
    {
        $user = Auth::guard('web')->user();

        return $user instanceof User
            && Package::isPluginInstalled('purchases')
            && PluginEntitlement::enabledForCompany('purchases', $companyId)
            && $user->can('create_purchase_purchase::order')
            && (bool) Company::withoutGlobalScopes()->find($companyId)?->currency_id;
    }

    protected function actor(): User
    {
        $user = Auth::guard('web')->user();

        if (! $user instanceof User) {
            throw ValidationException::withMessages([
                'permission' => __('inventories::material-requests.errors.not-allowed'),
            ]);
        }

        return $user;
    }
}
