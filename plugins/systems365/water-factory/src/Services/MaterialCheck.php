<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Facades\Inventory as InventoryFacade;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\Warehouse;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Enums\DifferenceKind;
use Systems365\WaterFactory\Enums\DifferenceState;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Models\BagCheck;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\Difference;
use Systems365\WaterFactory\Models\MaterialIssue;
use Systems365\WaterFactory\Models\MaterialReturn;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Material issue, return and the bag check (plan 13 GF-3, workflow §3 and §9).
 *
 * The office hands film rolls and outer bags from the store to the
 * Production floor with one internal transfer per issue; nothing is consumed
 * here (the shift's production consumes from the floor, GF-4). After the
 * shift the office counts what comes back: the counted bags move back to the
 * store and the bag check is written, issued = finished + waste + returned.
 * A difference goes on the differences list and is never forced to balance
 * (D-GF-12: a manager decides).
 *
 * Every write repeats the module, company, permission and part checks,
 * because the super-admin Gate::before skips policies and a Livewire or API
 * call can be forged. The same submission key returns the stored rows, so a
 * double tap or a phone replay moves stock once (A-GF-6).
 */
class MaterialCheck
{
    public const PERMISSION = 'issue_materials_water_factory_shift';

    /**
     * @param  list<array{product_id: int|string, quantity?: int|float|string|null, lot_id?: int|string|null}>  $lines
     * @return Collection<int, MaterialIssue>
     */
    public function issue(Shift $shift, array $lines, string $submissionKey): Collection
    {
        $setting = $this->guard($shift);

        return DB::transaction(function () use ($shift, $lines, $submissionKey, $setting): Collection {
            $locked = $this->lock($shift);

            $replay = MaterialIssue::withoutGlobalScopes()
                ->where('company_id', $locked->company_id)
                ->where('submission_key', $submissionKey)
                ->get();

            if ($replay->isNotEmpty()) {
                return $replay;
            }

            // Materials go out while the shift runs; after submit its use is booked.
            if ($locked->state !== ShiftState::DRAFT) {
                throw ValidationException::withMessages([
                    'shift' => __('water-factory::exceptions.materials-shift-not-open'),
                ]);
            }

            $warehouse = $this->warehouse((int) $locked->company_id);
            $store = (int) $warehouse->lot_stock_location_id;
            $floor = $this->floor($setting);
            $resolved = $this->resolve($locked, $lines, $store, mayBeZero: false, fromStore: true);

            $operation = $this->transfer($locked, $warehouse, $store, $floor->id, $resolved);

            return collect($resolved)->map(fn (array $line): MaterialIssue => MaterialIssue::query()->forceCreate([
                'company_id'     => $locked->company_id,
                'shift_id'       => $locked->id,
                'product_id'     => $line['product']->id,
                'lot_id'         => $line['lot']?->id,
                'quantity'       => $line['quantity'],
                'operation_id'   => $operation?->id,
                'recorded_by_id' => Auth::guard('web')->id(),
                'received_by_id' => $locked->operator_id,
                'submission_key' => $submissionKey,
            ]));
        });
    }

    /**
     * Record what the office counted back after the shift. When the outer
     * bags are among the lines, the bag check is written (or rewritten as a
     * new row naming the one it replaces).
     *
     * @param  list<array{product_id: int|string, quantity?: int|float|string|null, lot_id?: int|string|null}>  $lines
     * @return array{returns: Collection<int, MaterialReturn>, bag_check: BagCheck|null}
     */
    public function receiveReturn(Shift $shift, array $lines, string $submissionKey): array
    {
        $setting = $this->guard($shift);

        return DB::transaction(function () use ($shift, $lines, $submissionKey, $setting): array {
            $locked = $this->lock($shift);

            $replay = MaterialReturn::withoutGlobalScopes()
                ->where('company_id', $locked->company_id)
                ->where('submission_key', $submissionKey)
                ->get();

            if ($replay->isNotEmpty()) {
                return ['returns' => $replay, 'bag_check' => $this->latestBagCheck($locked)];
            }

            // The bag check needs the shift's finished and waste counts.
            if ($locked->state !== ShiftState::SUBMITTED) {
                throw ValidationException::withMessages([
                    'shift' => __('water-factory::exceptions.materials-shift-not-submitted'),
                ]);
            }

            $warehouse = $this->warehouse((int) $locked->company_id);
            $store = (int) $warehouse->lot_stock_location_id;
            $floor = $this->floor($setting);
            $resolved = $this->resolve($locked, $lines, $floor->id, mayBeZero: true, fromStore: false);

            /*
             * A count above what the floor holds is kept as counted (the bag
             * check shows it as "over"), but only what the floor holds moves:
             * the floor is never pushed below zero by a recount. The manager's
             * decision on the difference adjusts stock (GF-9).
             */
            $moving = collect($resolved)
                ->map(fn (array $line): array => [...$line, 'quantity' => min($line['quantity'], $line['available'])])
                ->filter(fn (array $line): bool => $line['quantity'] > 0)
                ->values()
                ->all();

            $operation = $this->transfer($locked, $warehouse, $floor->id, $store, $moving);

            $returns = collect($resolved)->map(fn (array $line): MaterialReturn => MaterialReturn::query()->forceCreate([
                'company_id'     => $locked->company_id,
                'shift_id'       => $locked->id,
                'product_id'     => $line['product']->id,
                'lot_id'         => $line['lot']?->id,
                'quantity'       => $line['quantity'],
                'operation_id'   => $operation?->id,
                'recorded_by_id' => Auth::guard('web')->id(),
                'submission_key' => $submissionKey,
            ]));

            $packingId = $this->packingProductId((int) $locked->company_id);
            $bagCheck = $packingId && $returns->contains(fn (MaterialReturn $row): bool => (int) $row->product_id === $packingId)
                ? $this->writeBagCheck($locked, $packingId)
                : null;

            return ['returns' => $returns, 'bag_check' => $bagCheck];
        });
    }

    /** Outer bags the office handed out for this shift. */
    public function bagsIssued(Shift $shift): float
    {
        $packingId = $this->packingProductId((int) $shift->company_id);

        if (! $packingId) {
            return 0.0;
        }

        return (float) MaterialIssue::withoutGlobalScopes()
            ->where('shift_id', $shift->id)
            ->where('product_id', $packingId)
            ->sum('quantity');
    }

    /**
     * Film the shift says it used beyond the film handed out for it (issued
     * minus returned), in kg; 0 when it fits or nothing was issued. A shift
     * at Blue Springs used 56 kg from one 50 kg roll with no word
     * (2027-01-02). It warns and never refuses: the count may be the wrong
     * number, and a manager decides that in the bag check, not the clerk.
     */
    public function filmBeyondIssued(Shift $shift): float
    {
        $filmId = $this->filmProduct($shift);

        if (! $filmId || ! CompanySetting::forCompany((int) $shift->company_id)->uses('material_check')) {
            return 0.0;
        }

        $issued = (float) MaterialIssue::withoutGlobalScopes()
            ->where('shift_id', $shift->id)
            ->where('product_id', $filmId)
            ->sum('quantity');

        if ($issued <= 0) {
            return 0.0;
        }

        $returned = (float) MaterialReturn::withoutGlobalScopes()
            ->where('shift_id', $shift->id)
            ->where('product_id', $filmId)
            ->sum('quantity');

        return max(0.0, round((float) $shift->film_used_kg - ($issued - $returned), 4));
    }

    /**
     * Bags that should come back: issued minus finished minus waste. The
     * one rule for the screen, the phone and the bag check.
     */
    public function expectedReturn(Shift $shift): float
    {
        return $this->bagsIssued($shift) - (float) $shift->good_bags - (float) $shift->packaging_waste;
    }

    /**
     * Film rolls (lots) of this company with stock in the store, or on the
     * floor, for the issue and return forms: lot id => "name (kg)".
     *
     * @return array<int, string>
     */
    public function rollOptions(Shift $shift, bool $inStore): array
    {
        return collect($this->rolls((int) $shift->company_id, $inStore))
            ->mapWithKeys(fn (array $roll): array => [$roll['id'] => $roll['lot'].' ('.$roll['kg'].' kg)'])
            ->all();
    }

    /**
     * Film rolls with stock in the store or on the floor, as rows. The one
     * reader for the web form (`rollOptions`) and the phone (2026-12-22).
     *
     * @return list<array{id: int, lot: string, kg: string}>
     */
    public function rolls(int $companyId, bool $inStore): array
    {
        $locationId = $inStore
            ? Warehouse::withoutGlobalScopes()->where('company_id', $companyId)->orderBy('id')->value('lot_stock_location_id')
            : CompanySetting::forCompany($companyId)->production_floor_location_id;

        if (! $locationId) {
            return [];
        }

        $filmIds = Product::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('tracking', [ProductTracking::LOT, ProductTracking::SERIAL])
            ->where('name', StarterCatalog::FILM)
            ->pluck('id');

        return ProductQuantity::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('location_id', $locationId)
            ->whereIn('product_id', $filmIds)
            ->whereNotNull('lot_id')
            ->where('quantity', '>', 0)
            ->with(['lot' => fn ($query) => $query->withoutGlobalScopes()])
            ->get()
            ->groupBy('lot_id')
            ->map(fn (Collection $rows, $lotId): array => [
                'id'  => (int) $lotId,
                'lot' => $rows->first()->lot?->name ?? '#'.$lotId,
                'kg'  => rtrim(rtrim(number_format((float) $rows->sum('quantity'), 2, '.', ''), '0'), '.'),
            ])
            ->values()
            ->all();
    }

    /** The company's outer bag product, for building a return line. */
    public function packingProduct(Shift $shift): ?int
    {
        return $this->packingProductId((int) $shift->company_id);
    }

    /** The company's film product, for building an issue line. */
    public function filmProduct(Shift $shift): ?int
    {
        $id = Product::withoutGlobalScopes()
            ->where('company_id', $shift->company_id)
            ->where('name', StarterCatalog::FILM)
            ->value('id');

        return $id ? (int) $id : null;
    }

    public function latestBagCheck(Shift $shift): ?BagCheck
    {
        return BagCheck::withoutGlobalScopes()
            ->where('shift_id', $shift->id)
            ->orderByDesc('id')
            ->first();
    }

    protected function writeBagCheck(Shift $shift, int $packingId): BagCheck
    {
        $previous = $this->latestBagCheck($shift);

        if ($previous) {
            $decided = Difference::withoutGlobalScopes()
                ->where('source_type', BagCheck::class)
                ->where('source_id', $previous->id)
                ->whereIn('state', [DifferenceState::WRITTEN_OFF, DifferenceState::CHARGED])
                ->exists();

            // A manager already decided on this count; a recount would reopen it.
            if ($decided) {
                throw ValidationException::withMessages([
                    'bag_check' => __('water-factory::exceptions.bag-check-decided'),
                ]);
            }
        }

        $issued = $this->bagsIssued($shift);
        $finished = (float) $shift->good_bags;
        $waste = (float) $shift->packaging_waste;
        $expected = $issued - $finished - $waste;
        $actual = (float) MaterialReturn::withoutGlobalScopes()
            ->where('shift_id', $shift->id)
            ->where('product_id', $packingId)
            ->sum('quantity');
        $variance = round($actual - $expected, 4);

        $check = BagCheck::query()->forceCreate([
            'company_id'      => $shift->company_id,
            'shift_id'        => $shift->id,
            'issued'          => $issued,
            'finished'        => $finished,
            'waste'           => $waste,
            'expected_return' => $expected,
            'actual_return'   => $actual,
            'variance'        => $variance,
            'replaces_id'     => $previous?->id,
            'checked_by_id'   => Auth::guard('web')->id(),
        ]);

        if ($previous) {
            Difference::withoutGlobalScopes()
                ->where('source_type', BagCheck::class)
                ->where('source_id', $previous->id)
                ->where('state', DifferenceState::OPEN)
                ->update(['state' => DifferenceState::REPLACED, 'updated_at' => now()]);
        }

        if ($variance != 0.0) {
            Difference::query()->forceCreate([
                'company_id'  => $shift->company_id,
                'kind'        => $variance < 0 ? DifferenceKind::BAGS_SHORT : DifferenceKind::BAGS_OVER,
                'source_type' => BagCheck::class,
                'source_id'   => $check->id,
                'shift_id'    => $shift->id,
                'quantity'    => abs($variance),
                'state'       => DifferenceState::OPEN,
            ]);
        }

        return $check;
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @return list<array{product: Product, lot: Lot|null, quantity: float, available: float}>
     */
    protected function resolve(Shift $shift, array $lines, int $sourceLocationId, bool $mayBeZero, bool $fromStore): array
    {
        if ($lines === []) {
            throw ValidationException::withMessages([
                'lines' => __('water-factory::exceptions.materials-empty'),
            ]);
        }

        $resolved = [];

        foreach ($lines as $line) {
            $product = Product::withoutGlobalScopes()
                ->whereKey($line['product_id'] ?? null)
                ->where('company_id', $shift->company_id)
                ->first();

            if (! $product) {
                throw ValidationException::withMessages([
                    'product_id' => __('water-factory::exceptions.other-company'),
                ]);
            }

            if (in_array($product->tracking, [ProductTracking::LOT, ProductTracking::SERIAL], true)) {
                $lot = Lot::withoutGlobalScopes()
                    ->whereKey($line['lot_id'] ?? null)
                    ->where('company_id', $shift->company_id)
                    ->where('product_id', $product->id)
                    ->first();

                if (! $lot) {
                    throw ValidationException::withMessages([
                        'lot_id' => __('water-factory::exceptions.component-lot-required', ['product' => $product->name]),
                    ]);
                }

                // Whole rolls only (D-GF-9): the roll's weight is what it holds there.
                $onHand = $this->onHand($product->id, $sourceLocationId, $lot->id);

                if ($onHand <= 0) {
                    throw ValidationException::withMessages([
                        'lot_id' => __($fromStore
                            ? 'water-factory::exceptions.roll-not-in-store'
                            : 'water-factory::exceptions.roll-not-on-floor', ['lot' => $lot->name]),
                    ]);
                }

                $resolved[] = ['product' => $product, 'lot' => $lot, 'quantity' => $onHand, 'available' => $onHand];

                continue;
            }

            $quantity = $line['quantity'] ?? null;

            // Bags are counted whole; a negative or a fraction is a typing slip.
            if (! is_numeric($quantity) || (float) $quantity < 0 || floor((float) $quantity) != (float) $quantity
                || (! $mayBeZero && (float) $quantity == 0.0)) {
                throw ValidationException::withMessages([
                    'quantity' => __('water-factory::exceptions.whole-bags'),
                ]);
            }

            $quantity = (float) $quantity;
            $available = $this->onHand($product->id, $sourceLocationId, null);

            // The office cannot hand out bags the store does not hold.
            if ($fromStore && $quantity > $available) {
                throw ValidationException::withMessages([
                    'quantity' => __('water-factory::exceptions.not-enough-in-store', [
                        'product'   => $product->name,
                        'available' => rtrim(rtrim(number_format($available, 4, '.', ''), '0'), '.') ?: '0',
                    ]),
                ]);
            }

            $resolved[] = ['product' => $product, 'lot' => null, 'quantity' => $quantity, 'available' => $available];
        }

        return $resolved;
    }

    /**
     * One internal transfer for the call, validated at once. Same shape as
     * Logistics' VehicleStock::loadOntoTruck().
     *
     * @param  list<array{product: Product, lot: Lot|null, quantity: float}>  $lines
     */
    protected function transfer(Shift $shift, Warehouse $warehouse, int $from, int $to, array $lines): ?Operation
    {
        if ($lines === []) {
            return null;
        }

        $operation = Operation::query()->create([
            'operation_type_id'       => $warehouse->internal_type_id,
            'source_location_id'      => $from,
            'destination_location_id' => $to,
            'state'                   => OperationState::DRAFT,
            'move_type'               => 'direct',
            'scheduled_at'            => now(),
            'origin'                  => $shift->shift_key,
            'company_id'              => $shift->company_id,
        ]);

        foreach ($lines as $line) {
            $move = Move::query()->create([
                'name'                    => $line['product']->name,
                'state'                   => MoveState::DRAFT,
                'product_id'              => $line['product']->id,
                'uom_id'                  => $line['product']->uom_id,
                'product_uom_qty'         => $line['quantity'],
                'operation_id'            => $operation->id,
                'operation_type_id'       => $warehouse->internal_type_id,
                'source_location_id'      => $from,
                'destination_location_id' => $to,
                'company_id'              => $shift->company_id,
            ]);

            if ($line['lot']) {
                $move->lines()->create([
                    'product_id'              => $line['product']->id,
                    'uom_id'                  => $line['product']->uom_id,
                    'qty'                     => $line['quantity'],
                    'lot_id'                  => $line['lot']->id,
                    'source_location_id'      => $from,
                    'destination_location_id' => $to,
                    'operation_id'            => $operation->id,
                    'company_id'              => $shift->company_id,
                ]);
            }
        }

        $operation = InventoryFacade::confirmTransfer($operation);
        $operation = InventoryFacade::reserveTransfer($operation);

        return InventoryFacade::completeTransfer($operation, true);
    }

    protected function onHand(int $productId, int $locationId, ?int $lotId): float
    {
        return (float) ProductQuantity::withoutGlobalScopes()
            ->where('product_id', $productId)
            ->where('location_id', $locationId)
            ->when($lotId !== null, fn ($query) => $query->where('lot_id', $lotId))
            ->sum('quantity');
    }

    protected function packingProductId(int $companyId): ?int
    {
        $id = Product::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('name', StarterCatalog::PACKING)
            ->value('id');

        return $id ? (int) $id : null;
    }

    protected function lock(Shift $shift): Shift
    {
        return Shift::withoutGlobalScopes()->whereKey($shift->id)->lockForUpdate()->firstOrFail();
    }

    protected function floor(CompanySetting $setting): Location
    {
        $floor = $setting->production_floor_location_id
            ? Location::withoutGlobalScopes()
                ->whereKey($setting->production_floor_location_id)
                ->where('company_id', $setting->company_id)
                ->first()
            : null;

        if (! $floor) {
            throw ValidationException::withMessages([
                'floor' => __('water-factory::exceptions.floor-missing'),
            ]);
        }

        return $floor;
    }

    protected function warehouse(int $companyId): Warehouse
    {
        $warehouse = Warehouse::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->orderBy('id')
            ->first();

        if (! $warehouse || ! $warehouse->internal_type_id || ! $warehouse->lot_stock_location_id) {
            throw ValidationException::withMessages([
                'warehouse' => __('water-factory::exceptions.needs-warehouse'),
            ]);
        }

        // An archived transfer type cannot be confirmed; switching the part on again restores it.
        if (! OperationType::withoutGlobalScopes()->whereKey($warehouse->internal_type_id)->whereNull('deleted_at')->exists()) {
            throw ValidationException::withMessages([
                'warehouse' => __('water-factory::exceptions.floor-missing'),
            ]);
        }

        return $warehouse;
    }

    protected function guard(Shift $shift): CompanySetting
    {
        $companyId = (int) $shift->company_id;

        PluginEntitlement::assertForCompany(WaterFactoryAccess::PLUGIN, $companyId);
        WaterFactoryAccess::ensureEnabled($companyId);

        if (! app(CompanyContext::class)->mayWriteTo($companyId)) {
            throw ValidationException::withMessages([
                'company' => __('water-factory::exceptions.other-company'),
            ]);
        }

        $user = Auth::guard('web')->user();

        if (! $user instanceof User || ! $user->can(self::PERMISSION)) {
            throw ValidationException::withMessages([
                'permission' => __('water-factory::exceptions.not-allowed'),
            ]);
        }

        $setting = CompanySetting::forCompany($companyId);

        // A company that does not use the material check keeps plan 11's flow.
        if (! $setting->uses('material_check')) {
            throw ValidationException::withMessages([
                'part' => __('water-factory::exceptions.part-off'),
            ]);
        }

        return $setting;
    }
}
