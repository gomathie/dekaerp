<?php

namespace Systems365\Inventory\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\StockCountState;
use Systems365\Inventory\Models\CompanySetting;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\StockCount;
use Systems365\Inventory\Models\StockCountLine;
use Systems365\Inventory\Models\Warehouse;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyWrites;
use Systems365\Support\Services\SequenceService;

/**
 * Stock counts (I5, user decisions 2026-12-02, docs/completed/inventory-plan.md
 * I5-D1 to I5-D3). Every rule is here; screens and the scheduled command call
 * it and repeat nothing.
 *
 * A count lists the stock rows of one location and its sub-locations; a
 * counter enters what is there; it is submitted; then someone holding
 * "Apply stock count" applies every difference at once. Applying goes through
 * the stock row's own adjustment (ProductQuantity's inventory difference), so
 * the adjustment move, stock history and stock valuation are the same as a
 * count entered on the Quantities list.
 *
 * Everything is read and written for the count's own company, scope-free,
 * and the module and the apply permission are checked here again: the
 * super-admin Gate::before skips policies.
 */
class StockCounts
{
    public const PERMISSION_APPLY = 'apply_inventory_stock::count';

    public const SEQUENCE = 'inventories.stock_count';

    protected const LANG = 'inventories::stock-count.errors';

    /**
     * @param  list<int>|null  $productIds  Only these products (a cycle count); null = all.
     */
    public function create(
        int $companyId,
        int $locationId,
        ?int $counterId = null,
        ?CarbonInterface $scheduledAt = null,
        ?string $note = null,
        string $kind = StockCount::MANUAL,
        ?array $productIds = null,
    ): StockCount {
        $this->assertModule($companyId);

        $location = $this->companyLocation($companyId, $locationId);

        if ($counterId !== null && ! $this->isMember($counterId, $companyId)) {
            throw ValidationException::withMessages(['counter_id' => __(self::LANG.'.counter')]);
        }

        return DB::transaction(function () use ($companyId, $location, $counterId, $scheduledAt, $note, $kind, $productIds): StockCount {
            $count = new StockCount([
                'location_id'  => $location->getKey(),
                'counter_id'   => $counterId,
                'scheduled_at' => $scheduledAt,
                'note'         => $note,
            ]);
            // The given company, checked above; never the session's.
            $count->company_id = $companyId;
            $count->kind = $kind === StockCount::CYCLE ? StockCount::CYCLE : StockCount::MANUAL;
            $count->creator_id = Auth::id();
            $count->name = $this->nextNumber($companyId);
            $count->save();

            $this->fill($count, $productIds);

            return $count;
        });
    }

    /**
     * (Re)fill a count's lines from the stock rows of its location and its
     * sub-locations, as they are now. Only while nothing has been counted.
     *
     * @param  list<int>|null  $productIds
     */
    public function fill(StockCount $count, ?array $productIds = null): int
    {
        if ($count->state !== StockCountState::DRAFT) {
            throw ValidationException::withMessages(['state' => __(self::LANG.'.not-draft')]);
        }

        // The lines are removed by query before they are made again: in a
        // read-only company the removal passed and only the re-creation was
        // refused, which emptied the count (CR-10, 2026-12-14).
        CompanyWrites::assertAllowed((int) $count->company_id);

        $location = $this->companyLocation((int) $count->company_id, (int) $count->location_id);

        $rows = ProductQuantity::query()->withoutGlobalScopes()
            ->join('inventories_locations', 'inventories_locations.id', '=', 'inventories_product_quantities.location_id')
            ->join('products_products', 'products_products.id', '=', 'inventories_product_quantities.product_id')
            ->where('inventories_product_quantities.company_id', $count->company_id)
            ->where('inventories_locations.type', LocationType::INTERNAL)
            ->where('inventories_locations.parent_path', 'like', $location->parent_path.'%')
            ->where('products_products.is_storable', true)
            ->whereNull('products_products.deleted_at')
            ->when($productIds !== null, fn ($query) => $query->whereIn('inventories_product_quantities.product_id', $productIds ?: [0]))
            ->groupBy(
                'inventories_product_quantities.product_id',
                'inventories_product_quantities.location_id',
                'inventories_product_quantities.lot_id',
                'inventories_product_quantities.package_id',
            )
            ->havingRaw('SUM(inventories_product_quantities.quantity) <> 0')
            ->orderBy('inventories_product_quantities.location_id')
            ->orderBy('inventories_product_quantities.product_id')
            ->selectRaw('inventories_product_quantities.product_id, inventories_product_quantities.location_id, inventories_product_quantities.lot_id, inventories_product_quantities.package_id, SUM(inventories_product_quantities.quantity) as quantity')
            ->toBase()
            ->get();

        StockCountLine::query()->withoutGlobalScopes()->where('stock_count_id', $count->getKey())->delete();

        foreach ($rows as $row) {
            StockCountLine::query()->create([
                'stock_count_id'    => $count->getKey(),
                'product_id'        => $row->product_id,
                'location_id'       => $row->location_id,
                'lot_id'            => $row->lot_id,
                'package_id'        => $row->package_id,
                'expected_quantity' => (float) $row->quantity,
            ]);
        }

        return $rows->count();
    }

    public function start(StockCount $count): StockCount
    {
        $this->assertModule((int) $count->company_id);

        if ($count->state !== StockCountState::DRAFT) {
            throw ValidationException::withMessages(['state' => __(self::LANG.'.not-draft')]);
        }

        $count->forceFill(['state' => StockCountState::IN_PROGRESS])->save();

        return $count;
    }

    /**
     * Enter what was counted for one line. A blank count stays "not counted"
     * and is not applied; zero means "none there".
     */
    public function recordCount(StockCountLine $line, ?float $quantity): StockCountLine
    {
        $count = $this->lockedCount((int) $line->stock_count_id);

        if (! $count->state->isCounting()) {
            throw ValidationException::withMessages(['counted_quantity' => __(self::LANG.'.not-counting')]);
        }

        if ($quantity !== null && $quantity < 0) {
            throw ValidationException::withMessages(['counted_quantity' => __(self::LANG.'.negative')]);
        }

        $line->forceFill([
            'counted_quantity' => $quantity,
            'counted_at'       => $quantity === null ? null : now(),
            'counted_by'       => $quantity === null ? null : Auth::id(),
        ])->save();

        if ($count->state === StockCountState::DRAFT) {
            $count->forceFill(['state' => StockCountState::IN_PROGRESS])->save();
        }

        return $line;
    }

    /**
     * Something found that the count did not list (not in stock, or in
     * another place): a new line with nothing expected.
     */
    public function addLine(StockCount $count, int $productId, int $locationId, ?int $lotId, float $quantity): StockCountLine
    {
        $count = $this->lockedCount((int) $count->getKey());

        if (! $count->state->isCounting()) {
            throw ValidationException::withMessages(['product_id' => __(self::LANG.'.not-counting')]);
        }

        if ($quantity < 0) {
            throw ValidationException::withMessages(['counted_quantity' => __(self::LANG.'.negative')]);
        }

        $root = $this->companyLocation((int) $count->company_id, (int) $count->location_id);
        $location = $this->companyLocation((int) $count->company_id, $locationId);

        // Only inside the place being counted.
        if (! str_starts_with((string) $location->parent_path, (string) $root->parent_path)) {
            throw ValidationException::withMessages(['location_id' => __(self::LANG.'.outside')]);
        }

        $product = Product::query()->withoutGlobalScopes()->whereKey($productId)->first();

        if (! $product || ! $product->is_storable
            || ($product->company_id !== null && (int) $product->company_id !== (int) $count->company_id)) {
            throw ValidationException::withMessages(['product_id' => __(self::LANG.'.product')]);
        }

        $line = StockCountLine::query()->create([
            'stock_count_id'    => $count->getKey(),
            'product_id'        => $productId,
            'location_id'       => $locationId,
            'lot_id'            => $lotId,
            'expected_quantity' => 0,
        ]);

        return $this->recordCount($line, $quantity);
    }

    public function submit(StockCount $count): StockCount
    {
        $this->assertModule((int) $count->company_id);

        return DB::transaction(function () use ($count): StockCount {
            $count = $this->lockedCount((int) $count->getKey());

            if (! $count->state->isCounting()) {
                throw ValidationException::withMessages(['state' => __(self::LANG.'.not-counting')]);
            }

            if (! StockCountLine::query()->withoutGlobalScopes()->where('stock_count_id', $count->getKey())->whereNotNull('counted_quantity')->exists()) {
                throw ValidationException::withMessages(['state' => __(self::LANG.'.nothing-counted')]);
            }

            $count->forceFill(['state' => StockCountState::SUBMITTED, 'submitted_at' => now()])->save();

            return $count;
        });
    }

    /**
     * Whether this user may apply counts in this company (I5-D3): the
     * "Apply stock count" permission and membership of the company, or a
     * Super Admin. Membership first: a global role answers yes for every
     * company id.
     */
    public function mayApply(?User $user, int $companyId): bool
    {
        if (! $user || ! $user->is_active) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $this->isMember((int) $user->getKey(), $companyId) && $user->can(self::PERMISSION_APPLY);
    }

    /**
     * Apply every counted line: each stock row becomes what was counted,
     * through its own adjustment (move, history and valuation as on the
     * Quantities list). The difference is taken against stock as it is now,
     * not as it was when the count started, so goods moved meanwhile are not
     * adjusted twice. Uncounted lines change nothing.
     */
    public function apply(StockCount $count, ?User $user = null): StockCount
    {
        $user ??= Auth::user();
        $companyId = (int) $count->company_id;

        $this->assertModule($companyId);

        if (! $this->mayApply($user, $companyId)) {
            throw ValidationException::withMessages(['state' => __(self::LANG.'.apply-permission')]);
        }

        return DB::transaction(function () use ($count, $user, $companyId): StockCount {
            $count = $this->lockedCount((int) $count->getKey());

            // Locked and read again: a second Apply (double click, retry)
            // finds it applied and changes nothing.
            if ($count->state !== StockCountState::SUBMITTED) {
                throw ValidationException::withMessages(['state' => __(self::LANG.'.not-submitted')]);
            }

            $lines = StockCountLine::query()->withoutGlobalScopes()
                ->where('stock_count_id', $count->getKey())
                ->whereNotNull('counted_quantity')
                ->orderBy('id')
                ->get();

            foreach ($lines as $line) {
                $line->applied_difference = $this->applyLine($companyId, $line);
                $line->save();
            }

            Product::query()->withoutGlobalScopes()
                ->whereIn('id', $lines->pluck('product_id')->unique()->all() ?: [0])
                ->update(['last_counted_at' => now()]);

            $count->forceFill([
                'state'      => StockCountState::APPLIED,
                'applied_at' => now(),
                'applied_by' => $user->getKey(),
            ])->save();

            return $count;
        });
    }

    public function cancel(StockCount $count): StockCount
    {
        $this->assertModule((int) $count->company_id);

        return DB::transaction(function () use ($count): StockCount {
            $count = $this->lockedCount((int) $count->getKey());

            if (in_array($count->state, [StockCountState::APPLIED, StockCountState::CANCELLED], true)) {
                throw ValidationException::withMessages(['state' => __(self::LANG.'.closed')]);
            }

            $count->forceFill(['state' => StockCountState::CANCELLED])->save();

            return $count;
        });
    }

    /**
     * Work out every product's ABC class from the last 12 months' delivered
     * value (I5-D2): A = the products making the top 80 % of value, B = the
     * next 15 %, C = the rest, including products not sold. A class set by a
     * manager is kept.
     *
     * @return array{A: int, B: int, C: int}
     */
    public function classify(int $companyId): array
    {
        // Classes are written by query; no model event reaches the read-only
        // guard (CR-10, 2026-12-14).
        CompanyWrites::assertAllowed($companyId);

        $values = Move::query()->withoutGlobalScopes()->toBase()
            ->join('inventories_locations as destination', 'destination.id', '=', 'inventories_moves.destination_location_id')
            ->join('products_products', 'products_products.id', '=', 'inventories_moves.product_id')
            ->leftJoin('inventories_operations as operation', 'operation.id', '=', 'inventories_moves.operation_id')
            ->where('inventories_moves.company_id', $companyId)
            ->where('inventories_moves.state', MoveState::DONE)
            ->where('destination.type', LocationType::CUSTOMER)
            // Moves keep no completion date: the delivery's closing time,
            // else the move's last change (when it became done).
            ->whereRaw('COALESCE(operation.closed_at, inventories_moves.updated_at) >= ?', [now()->subYear()])
            ->groupBy('inventories_moves.product_id')
            ->selectRaw('inventories_moves.product_id, SUM(inventories_moves.product_qty * COALESCE(products_products.cost, 0)) as value')
            ->orderByDesc('value')
            ->get()
            ->filter(fn ($row): bool => (float) $row->value > 0);

        $total = (float) $values->sum('value');
        $classes = [];
        $running = 0.0;

        foreach ($values as $row) {
            // The class is decided by where the product starts, so the one
            // that crosses 80 % is still an A.
            $share = $total > 0 ? $running / $total : 1.0;
            $classes[(int) $row->product_id] = $share < 0.80 ? 'A' : ($share < 0.95 ? 'B' : 'C');
            $running += (float) $row->value;
        }

        $products = Product::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('is_storable', true)
            ->where('abc_class_manual', false)
            ->pluck('id');

        $counts = ['A' => 0, 'B' => 0, 'C' => 0];

        foreach (collect($products)->groupBy(fn ($id): string => $classes[(int) $id] ?? 'C') as $class => $ids) {
            Product::query()->withoutGlobalScopes()->whereIn('id', $ids->all())->update(['abc_class' => $class]);
            $counts[$class] = $ids->count();
        }

        $settings = $this->settings($companyId);
        $settings->forceFill(['abc_classified_at' => now()])->save();

        return $counts;
    }

    /**
     * Create the cycle counts due (I5-D2): per warehouse, the stocked
     * products whose class frequency has passed since they were last counted
     * and that are not already in an open count. Returns the counts made.
     *
     * @return Collection<int, StockCount>
     */
    public function createCycleCounts(int $companyId): Collection
    {
        $this->assertModule($companyId);

        $settings = $this->settings($companyId);

        if (! $settings->abc_classified_at || $settings->abc_classified_at->lt(now()->subMonth())) {
            $this->classify($companyId);
        }

        $days = ['A' => (int) $settings->count_days_a, 'B' => (int) $settings->count_days_b, 'C' => (int) $settings->count_days_c];

        $due = Product::query()->withoutGlobalScopes()->toBase()
            ->where('company_id', $companyId)
            ->where('is_storable', true)
            ->whereNull('deleted_at')
            ->get(['id', 'abc_class', 'last_counted_at'])
            ->filter(function ($product) use ($days): bool {
                $frequency = $days[$product->abc_class ?? 'C'] ?? $days['C'];

                return $product->last_counted_at === null
                    || now()->subDays($frequency)->gte($product->last_counted_at);
            })
            ->pluck('id');

        $open = StockCountLine::query()->withoutGlobalScopes()
            ->join('inventories_stock_counts', 'inventories_stock_counts.id', '=', 'inventories_stock_count_lines.stock_count_id')
            ->where('inventories_stock_counts.company_id', $companyId)
            ->whereIn('inventories_stock_counts.state', [StockCountState::DRAFT->value, StockCountState::IN_PROGRESS->value, StockCountState::SUBMITTED->value])
            ->pluck('inventories_stock_count_lines.product_id')
            ->unique();

        $productIds = $due->diff($open)->values()->all();
        $made = collect();

        if ($productIds === []) {
            return $made;
        }

        $warehouses = Warehouse::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereNotNull('view_location_id')
            ->get();

        foreach ($warehouses as $warehouse) {
            $count = $this->create($companyId, (int) $warehouse->view_location_id, kind: StockCount::CYCLE, productIds: $productIds, scheduledAt: now());

            if ($count->lines()->withoutGlobalScopes()->exists()) {
                $made->push($count);

                continue;
            }

            // Nothing of those products in this warehouse: no empty count.
            $count->delete();
        }

        return $made;
    }

    /**
     * Change how often each class is counted, for one company.
     */
    public function setFrequencies(int $companyId, int $daysA, int $daysB, int $daysC, ?User $user = null): CompanySetting
    {
        $user ??= Auth::user();

        if (! $this->mayApply($user, $companyId)) {
            throw ValidationException::withMessages(['count_days_a' => __(self::LANG.'.apply-permission')]);
        }

        foreach (['count_days_a' => $daysA, 'count_days_b' => $daysB, 'count_days_c' => $daysC] as $field => $days) {
            if ($days < 1 || $days > 3650) {
                throw ValidationException::withMessages([$field => __(self::LANG.'.days')]);
            }
        }

        $settings = $this->settings($companyId);
        $settings->forceFill(['count_days_a' => $daysA, 'count_days_b' => $daysB, 'count_days_c' => $daysC])->save();

        return $settings;
    }

    /**
     * A manager sets a product's class by hand; it is then kept by
     * classify(). Null goes back to the worked-out class.
     */
    public function setClass(Product $product, ?string $class, ?User $user = null): void
    {
        $user ??= Auth::user();

        if (! $this->mayApply($user, (int) $product->company_id)) {
            throw ValidationException::withMessages(['abc_class' => __(self::LANG.'.apply-permission')]);
        }

        if ($class !== null && ! in_array($class, ['A', 'B', 'C'], true)) {
            throw ValidationException::withMessages(['abc_class' => __(self::LANG.'.class')]);
        }

        // A query update: no model event reaches the read-only guard (CR-10).
        CompanyWrites::assertAllowed((int) $product->company_id);

        Product::query()->withoutGlobalScopes()->whereKey($product->getKey())->update([
            'abc_class'        => $class,
            'abc_class_manual' => $class !== null,
        ]);
    }

    public function settings(int $companyId): CompanySetting
    {
        $settings = CompanySetting::forCompany($companyId);

        if (! $settings->exists) {
            $settings->save();
            $settings->refresh();
        }

        return $settings;
    }

    // ---- Internals ----------------------------------------------------------

    /**
     * Set one stock row to the counted quantity through its own adjustment.
     * Returns the difference applied.
     */
    protected function applyLine(int $companyId, StockCountLine $line): float
    {
        $quant = ProductQuantity::query()->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('product_id', $line->product_id)
            ->where('location_id', $line->location_id)
            ->when($line->lot_id, fn ($query) => $query->where('lot_id', $line->lot_id), fn ($query) => $query->whereNull('lot_id'))
            ->when($line->package_id, fn ($query) => $query->where('package_id', $line->package_id), fn ($query) => $query->whereNull('package_id'))
            ->lockForUpdate()
            ->first();

        $counted = (float) $line->counted_quantity;
        $current = (float) ($quant?->quantity ?? 0.0);
        $difference = round($counted - $current, 4);

        if ($difference == 0.0) {
            return 0.0;
        }

        // Quantity and its difference together: ProductQuantity books the
        // difference as an adjustment move (ProductStock does the same).
        if ($quant) {
            $quant->update([
                'quantity'                => $counted,
                'inventory_diff_quantity' => $difference,
            ]);

            return $difference;
        }

        ProductQuantity::query()->create([
            'product_id'              => $line->product_id,
            'company_id'              => $companyId,
            'location_id'             => $line->location_id,
            'lot_id'                  => $line->lot_id,
            'package_id'              => $line->package_id,
            'quantity'                => $counted,
            'inventory_diff_quantity' => $difference,
        ]);

        return $difference;
    }

    protected function lockedCount(int $countId): StockCount
    {
        return StockCount::query()->withoutGlobalScopes()->whereKey($countId)->lockForUpdate()->firstOrFail();
    }

    /**
     * An internal location of this company (another company's is refused).
     */
    protected function companyLocation(int $companyId, int $locationId): Location
    {
        $location = Location::query()->withoutGlobalScopes()->whereKey($locationId)->first();

        if (! $location || (int) $location->company_id !== $companyId
            || ! in_array($location->type, [LocationType::INTERNAL, LocationType::VIEW], true)) {
            throw ValidationException::withMessages(['location_id' => __(self::LANG.'.location')]);
        }

        return $location;
    }

    protected function isMember(int $userId, int $companyId): bool
    {
        return DB::table('user_allowed_companies')
            ->where('user_id', $userId)
            ->where('company_id', $companyId)
            ->exists();
    }

    protected function assertModule(int $companyId): void
    {
        if (! PluginEntitlement::enabledForCompany('inventories', $companyId)) {
            throw ValidationException::withMessages(['state' => __(self::LANG.'.module')]);
        }
    }

    protected function nextNumber(int $companyId): string
    {
        $defaults = [
            'name' => 'Stock count',
            ...SequenceService::modernFormat('CNT'),
        ];

        // Ensure first: next() alone creates a counter shared by every
        // company (AGENTS.md, SequenceService).
        SequenceService::ensure(self::SEQUENCE, $companyId, $defaults);

        return SequenceService::next(self::SEQUENCE, $companyId, $defaults);
    }
}
