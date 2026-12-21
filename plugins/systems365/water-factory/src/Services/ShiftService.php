<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Facades\Inventory as InventoryFacade;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\MoveLine;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Services\LotQuality;
use Systems365\Manufacturing\Enums\BillOfMaterialConsumption;
use Systems365\Manufacturing\Enums\ManufacturingOrderState;
use Systems365\Manufacturing\Facades\Manufacturing;
use Systems365\Manufacturing\Models\BillOfMaterial;
use Systems365\Manufacturing\Models\Move as ManufacturingMove;
use Systems365\Manufacturing\Models\Order;
use Systems365\Manufacturing\Models\Warehouse;
use Systems365\Manufacturing\Models\WorkCenter;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Shift production (plan 11 WF-4).
 *
 * Drafts write nothing to stock. Submit creates one manufacturing order,
 * sets actual component use, assigns a held lot and completes through
 * OrderWorkflow. A second submit with the same submission_key returns the
 * stored row. Reverse is allowed only while none of the lot has left.
 */
class ShiftService
{
    public function submit(Shift $shift, string $submissionKey): Shift
    {
        $this->guard($shift, 'submit_water_factory_shift');

        return DB::transaction(function () use ($shift, $submissionKey): Shift {
            $locked = Shift::withoutGlobalScopes()->whereKey($shift->id)->lockForUpdate()->firstOrFail();

            if ($locked->submission_key === $submissionKey && $locked->state === ShiftState::SUBMITTED) {
                return $locked;
            }

            $replay = Shift::withoutGlobalScopes()
                ->where('company_id', $locked->company_id)
                ->where('submission_key', $submissionKey)
                ->first();

            if ($replay) {
                return $replay;
            }

            if ($locked->state !== ShiftState::DRAFT) {
                throw ValidationException::withMessages([
                    'shift' => __('water-factory::exceptions.shift-not-draft'),
                ]);
            }

            // Plan 13 GF-4: with the register on, the total is the register's, never typed.
            if (CompanySetting::forCompany((int) $locked->company_id)->uses('bagger_register')) {
                app(BaggerRegister::class)->recompute($locked);
                $locked->refresh();
            }

            if ((float) $locked->good_bags <= 0) {
                throw ValidationException::withMessages([
                    'good_bags' => __('water-factory::exceptions.good-bags'),
                ]);
            }

            $order = $this->produce($locked);

            $locked->forceFill([
                'state'            => ShiftState::SUBMITTED,
                'submission_key'   => $submissionKey,
                'order_id'         => $order->id,
                'lot_id'           => $order->producing_lot_id,
                'submitted_by_id'  => Auth::guard('web')->id(),
                'submitted_at'     => now(),
            ])->save();

            return $locked->refresh();
        });
    }

    public function reverse(Shift $shift, string $reason): Shift
    {
        $this->guard($shift, 'reverse_water_factory_shift');

        if (blank($reason)) {
            throw ValidationException::withMessages([
                'reason' => __('water-factory::exceptions.reason-required'),
            ]);
        }

        return DB::transaction(function () use ($shift, $reason): Shift {
            $locked = Shift::withoutGlobalScopes()->whereKey($shift->id)->lockForUpdate()->firstOrFail();

            if ($locked->state !== ShiftState::SUBMITTED) {
                throw ValidationException::withMessages([
                    'shift' => __('water-factory::exceptions.shift-not-submitted'),
                ]);
            }

            $lot = $locked->lot_id
                ? Lot::withoutGlobalScopes()->find($locked->lot_id)
                : null;

            $quality = app(LotQuality::class);

            if ($lot && $quality->hasLeftStock($lot)) {
                throw ValidationException::withMessages([
                    'lot' => __('water-factory::exceptions.lot-already-left'),
                ]);
            }

            $order = Order::withoutGlobalScopes()->find($locked->order_id);

            if ($order) {
                $this->returnStock($order, $lot);
            }

            $locked->forceFill([
                'state'          => ShiftState::REVERSED,
                'reversed_by_id' => Auth::guard('web')->id(),
                'reversed_at'    => now(),
                'reverse_reason' => $reason,
            ])->save();

            return $locked->refresh();
        });
    }

    protected function produce(Shift $shift): Order
    {
        $product = Product::withoutGlobalScopes()->find($shift->product_id);

        if (! $product || (int) $product->company_id !== (int) $shift->company_id) {
            throw ValidationException::withMessages([
                'product' => __('water-factory::exceptions.other-company'),
            ]);
        }

        $bom = BillOfMaterial::withoutGlobalScopes()
            ->where('company_id', $shift->company_id)
            ->where('product_id', $product->id)
            ->orderBy('id')
            ->first();

        if (! $bom) {
            throw ValidationException::withMessages([
                'product' => __('water-factory::exceptions.needs-bom'),
            ]);
        }

        $warehouse = $this->warehouse((int) $shift->company_id);
        $lot = $this->createLot($shift, $product, $warehouse);
        $sourceLocationId = $this->componentSourceLocationId($shift);

        $order = app(CompanyContext::class)->runFor((int) $shift->company_id, function () use ($shift, $product, $bom, $warehouse, $lot, $sourceLocationId): Order {
            $order = Order::query()->create([
                'state'               => ManufacturingOrderState::DRAFT,
                'source_location_id'  => $sourceLocationId,
                'consumption'         => $bom->consumption ?? BillOfMaterialConsumption::FLEXIBLE,
                'product_id'          => $product->id,
                'uom_id'              => $product->uom_id,
                'bill_of_material_id' => $bom->id,
                'quantity'            => $shift->good_bags,
                'quantity_producing'  => 0,
                'operation_type_id'   => $warehouse->manu_type_id,
                'producing_lot_id'    => $lot->id,
                'company_id'          => $shift->company_id,
                'origin'              => $shift->shift_key,
            ]);

            $order->refresh()->computeFinishedMoves();

            foreach ($order->getMovesRawValues() as $values) {
                ManufacturingMove::create($values);
            }

            return $order->refresh();
        });

        Manufacturing::confirmManufacturingOrder($order->refresh());
        $this->applyActualUse($order->refresh(), $shift);
        $order->update(['quantity_producing' => $shift->good_bags]);
        Manufacturing::doneManufacturingOrder($order->refresh());

        return $order->refresh();
    }

    protected function applyActualUse(Order $order, Shift $shift): void
    {
        $setting = CompanySetting::forCompany((int) $shift->company_id);

        foreach ($order->rawMaterialMoves as $move) {
            $product = Product::withoutGlobalScopes()->find($move->product_id);
            $qty = $this->actualQuantity($shift, $product, (float) $move->product_uom_qty);

            $move->update([
                'product_uom_qty' => $qty,
                'quantity'        => $qty,
                'is_picked'       => $qty > 0,
            ]);

            if ($qty <= 0 || ! $product) {
                continue;
            }

            if (in_array($product->tracking, [ProductTracking::LOT, ProductTracking::SERIAL], true)) {
                $lotId = $this->componentLotId($shift, $product);

                if (! $lotId) {
                    throw ValidationException::withMessages([
                        'film_lot_id' => __('water-factory::exceptions.component-lot-required', [
                            'product' => $product->name,
                        ]),
                    ]);
                }

                $lines = $move->lines()->withoutGlobalScopes()->get();

                if ($lines->isEmpty()) {
                    MoveLine::query()->create([
                        'move_id'                 => $move->id,
                        'product_id'              => $move->product_id,
                        'uom_id'                  => $move->uom_id,
                        'qty'                     => $qty,
                        'uom_qty'                 => $qty,
                        'lot_id'                  => $lotId,
                        'is_picked'               => true,
                        'source_location_id'      => $move->source_location_id,
                        'destination_location_id' => $move->destination_location_id,
                        'company_id'              => $shift->company_id,
                    ]);
                } else {
                    $lines->each->update(['lot_id' => $lotId, 'qty' => $qty, 'is_picked' => true]);
                }
            }
        }

        unset($setting);
    }

    /**
     * Plan 13 GF-4: where the material check is on, the office issued film
     * and bags to the Production floor (MaterialCheck), so the shift uses
     * them from there. Otherwise null: the operation type's own location,
     * as plan 11 always did.
     */
    protected function componentSourceLocationId(Shift $shift): ?int
    {
        $setting = CompanySetting::forCompany((int) $shift->company_id);

        if (! $setting->uses('material_check') || ! $setting->production_floor_location_id) {
            return null;
        }

        return (int) $setting->production_floor_location_id;
    }

    protected function actualQuantity(Shift $shift, ?Product $product, float $fallback): float
    {
        if (! $product) {
            return $fallback;
        }

        $quantities = $shift->component_quantities ?? [];

        if (isset($quantities[$product->id])) {
            return (float) $quantities[$product->id];
        }

        return match ($product->name) {
            StarterCatalog::FILM    => (float) $shift->film_used_kg,
            StarterCatalog::PACKING => (float) $shift->packing_used,
            StarterCatalog::LABEL   => (float) $shift->labels_used,
            default                 => $fallback,
        };
    }

    protected function componentLotId(Shift $shift, Product $product): ?int
    {
        if ($shift->film_lot_id && $product->name === StarterCatalog::FILM) {
            $lot = Lot::withoutGlobalScopes()->find($shift->film_lot_id);

            if (! $lot || (int) $lot->company_id !== (int) $shift->company_id || (int) $lot->product_id !== (int) $product->id) {
                throw ValidationException::withMessages([
                    'film_lot_id' => __('water-factory::exceptions.other-company'),
                ]);
            }

            return (int) $lot->id;
        }

        return null;
    }

    protected function createLot(Shift $shift, Product $product, Warehouse $warehouse): Lot
    {
        $setting = CompanySetting::forCompany((int) $shift->company_id);
        $line = $shift->work_center_id
            ? (string) (WorkCenter::withoutGlobalScopes()->whereKey($shift->work_center_id)->value('code')
                ?: $shift->work_center_id)
            : 'line';
        $name = strtoupper($setting->lot_prefix ?: 'WF')
            .'-'.$shift->produced_on->format('ymd')
            .'-'.$line
            .'-'.$shift->shift_name;

        $base = $name;
        $n = 2;

        while (Lot::withoutGlobalScopes()->where('company_id', $shift->company_id)->where('product_id', $product->id)->where('name', $name)->exists()) {
            $name = $base.'-'.$n;
            $n++;
        }

        $lot = Lot::query()->create([
            'name'       => $name,
            'product_id' => $product->id,
            'uom_id'     => $product->uom_id,
            'company_id' => $shift->company_id,
            'location_id'=> $warehouse->lot_stock_location_id,
        ]);

        app(LotQuality::class)->holdManufacturedLot($lot);

        return $lot;
    }

    protected function warehouse(int $companyId): Warehouse
    {
        $warehouse = Warehouse::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->orderBy('id')
            ->first();

        if ($warehouse && ! $warehouse->manu_type_id && method_exists($warehouse, 'syncManufacturingWarehouseConfiguration')) {
            $warehouse->syncManufacturingWarehouseConfiguration();
            $warehouse->refresh();
        }

        if (! $warehouse || ! $warehouse->manu_type_id) {
            throw ValidationException::withMessages([
                'warehouse' => __('water-factory::exceptions.needs-warehouse'),
            ]);
        }

        return $warehouse;
    }

    protected function returnStock(Order $order, ?Lot $lot): void
    {
        $stockId = (int) $order->destination_location_id;
        $productionId = (int) $order->production_location_id;

        if ($lot) {
            $onHand = (float) ProductQuantity::withoutGlobalScopes()
                ->where('lot_id', $lot->id)
                ->whereHas('location', fn ($query) => $query->where('type', LocationType::INTERNAL)->where('is_scrap', false))
                ->sum('quantity');

            if ($onHand > 0) {
                $this->move(
                    $order,
                    (int) $order->product_id,
                    (int) $order->uom_id,
                    $onHand,
                    $stockId,
                    $productionId,
                    $lot->id,
                );
            }
        }

        $consumed = ManufacturingMove::withoutGlobalScopes()
            ->where('raw_material_order_id', $order->id)
            ->where('state', MoveState::DONE)
            ->with(['lines' => fn ($query) => $query->withoutGlobalScopes()])
            ->get();

        foreach ($consumed as $move) {
            foreach ($move->lines as $line) {
                $qty = (float) $line->qty;

                if ($qty <= 0) {
                    continue;
                }

                $this->move(
                    $order,
                    (int) $move->product_id,
                    (int) $move->uom_id,
                    $qty,
                    $productionId,
                    $stockId,
                    $line->lot_id ? (int) $line->lot_id : null,
                );
            }
        }
    }

    protected function move(Order $order, int $productId, int $uomId, float $qty, int $from, int $to, ?int $lotId): void
    {
        $move = ManufacturingMove::query()->create([
            'name'                    => 'WF reverse '.$order->name,
            'state'                   => MoveState::DRAFT,
            'product_id'              => $productId,
            'uom_id'                  => $uomId,
            'product_uom_qty'         => $qty,
            'quantity'                => $qty,
            'is_picked'               => true,
            'source_location_id'      => $from,
            'destination_location_id' => $to,
            'company_id'              => $order->company_id,
            'warehouse_id'            => $order->sourceLocation?->warehouse_id,
        ]);

        MoveLine::query()->create([
            'move_id'                 => $move->id,
            'product_id'              => $productId,
            'uom_id'                  => $uomId,
            'qty'                     => $qty,
            'uom_qty'                 => $qty,
            'lot_id'                  => $lotId,
            'is_picked'               => true,
            'source_location_id'      => $from,
            'destination_location_id' => $to,
            'company_id'              => $order->company_id,
        ]);

        InventoryFacade::confirmMoves(ManufacturingMove::withoutGlobalScopes()->whereKey($move->id)->get(), merge: false);
        InventoryFacade::completeMoves(ManufacturingMove::withoutGlobalScopes()->whereKey($move->id)->get(), cancelBackorder: true);
    }

    protected function guard(Shift $shift, string $permission): void
    {
        PluginEntitlement::assertForCompany(WaterFactoryAccess::PLUGIN, (int) $shift->company_id);
        WaterFactoryAccess::ensureEnabled((int) $shift->company_id);

        if (! app(CompanyContext::class)->mayWriteTo((int) $shift->company_id)) {
            throw ValidationException::withMessages([
                'company' => __('water-factory::exceptions.other-company'),
            ]);
        }

        $user = Auth::guard('web')->user();

        if (! $user instanceof User || ! $user->can($permission)) {
            throw ValidationException::withMessages([
                'permission' => __('water-factory::exceptions.not-allowed'),
            ]);
        }
    }
}
