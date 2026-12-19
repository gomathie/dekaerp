<?php

namespace Systems365\Inventory\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Systems365\Inventory\Database\Factories\ProductQuantityFactory;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Services\LotQuality;
use Systems365\Inventory\Settings\OperationSettings;
use Systems365\Inventory\Support\PlannedReservation;
use Systems365\Partner\Models\Partner;
use Systems365\Product\Enums\ProductRemoval;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\UOM;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

class ProductQuantity extends Model
{
    use BelongsToCompany;
    use HasFactory;
    use InheritsParentCompany;

    /**
     * Stock belongs to its location's company.
     *
     * The saving hook below derived this as `$stock->location?->company_id`, and
     * `Location` is company-scoped - so a location outside the session's active
     * companies made the relation null. `autoAssignsCompany()` is false here, so
     * nothing backfilled it either and `company_id` was left **null**, which
     * `CompanyScope` reads as *shared*: that stock row became visible to every
     * company on the installation.
     */
    protected static string $parentCompanyModel = Location::class;

    protected static string $parentCompanyKey = 'location_id';

    protected $table = 'inventories_product_quantities';

    protected $fillable = [
        'quantity',
        'reserved_quantity',
        'counted_quantity',
        'difference_quantity',
        'inventory_diff_quantity',
        'inventory_quantity_set',
        'scheduled_at',
        'incoming_at',
        'product_id',
        'location_id',
        'storage_category_id',
        'lot_id',
        'package_id',
        'partner_id',
        'user_id',
        'company_id',
        'creator_id',
    ];

    protected $casts = [
        'inventory_quantity_set' => 'boolean',
        'scheduled_at'           => 'date',
        'incoming_at'            => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function storageCategory(): BelongsTo
    {
        return $this->belongsTo(StorageCategory::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getUomAttribute(): UOM
    {
        return $this->product->uom;
    }

    public function getAvailableQuantityAttribute(): float
    {
        return $this->quantity - $this->reserved_quantity;
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function (ProductQuantity $stock) {
            $stock->creator_id ??= Auth::id();

            $stock->incoming_at ??= now();
        });

        static::saving(function (ProductQuantity $stock) {
            $stock->refreshCountSchedule();

            // WF-2: applyCount() and a direct quantity write change the
            // number first and only then record the adjustment move. The
            // hold check in applyCountedDifference() is too late: the write
            // has already happened. Refuse a decrease of a held or rejected
            // lot before the row is saved.
            // A stock move is not checked here: MoveCompleter already asks
            // LotQuality::assertMayLeaveLine(), which knows the move's
            // destination. Checking every decrease refused internal moves of
            // a held lot and the shift reverse to Production (A-WF-11;
            // review 2026-12-16).
            if ($stock->exists && $stock->isDirty('quantity') && $stock->lot_id && static::$applyingMove === 0) {
                $difference = (float) $stock->quantity - (float) $stock->getOriginal('quantity');

                app(LotQuality::class)->assertMayAdjust($stock, $difference);
            }
        });

        static::created(function (ProductQuantity $stock) {
            if ($stock->package) {
                $stock->package->update(['pack_date' => now()]);

                $stock->syncPackagePlacement();
            }

            $stock->lot?->update(['location_id' => $stock->location_id]);

            if (! $stock->inventory_quantity_set) {
                $stock->applyCountedDifference();
            }
        });

        static::updated(function (ProductQuantity $stock) {
            if (! $stock->inventory_quantity_set) {
                $stock->applyCountedDifference();
            }

            if ($stock->wasChanged('location_id') || $stock->wasChanged('company_id')) {
                if (! $stock->package) {
                    return;
                }

                $stock->syncPackagePlacement();
            }

            static::purgeEmpty();
        });
    }

    public static function autoAssignsCompany(): bool
    {
        return false;
    }

    public function syncPackagePlacement(): void
    {
        $package = $this->package;

        $stocked = $package->quantities->filter(
            fn (self $stock) => float_compare($stock->quantity, 0, precisionRounding: $stock->uom->rounding) > 0
        );

        $package->location_id = $stocked->first()?->location_id;

        $package->company_id = $stocked->isNotEmpty()
            && $package->quantities->every(fn (self $stock) => $stock->company_id === $stocked->first()->company_id)
                ? $stocked->first()->company_id
                : null;

        $package->save();
    }

    /**
     * Apply the counted quantity: it becomes the row's quantity, and the
     * updated hook records the inventory adjustment move. One rule for the
     * list's Apply, Add Quantity's "Apply now" (U58, 2026-12-01) and the API,
     * which each wrote these three fields by hand.
     */
    public function applyCount(): void
    {
        DB::transaction(fn () => $this->applyLockedCount());
    }

    protected function applyLockedCount(): void
    {
        // The difference is worked out now, from the quantity on hand now
        // (UF-041, upstream #1741). The one stored when the count was typed is
        // out of date once goods moved in between, and the adjustment move then
        // disagreed with the stock.
        static::withoutGlobalScopes()->whereKey($this->getKey())->lockForUpdate()->first();
        $this->refresh();

        $difference = (float) $this->counted_quantity - (float) $this->quantity;

        // WF-2: refuse before the quantity is written. The updated hook
        // runs after the new quantity is already on the row.
        app(LotQuality::class)->assertMayAdjust(
            $this,
            $difference,
        );

        $this->update([
            'quantity'                => $this->counted_quantity,
            'inventory_diff_quantity' => $difference,
            'counted_quantity'        => 0,
            'inventory_quantity_set'  => false,
        ]);
    }

    public function applyCountedDifference(): void
    {
        $difference = $this->inventory_diff_quantity;

        if (float_is_zero($difference, precisionRounding: $this->uom->rounding)) {
            return;
        }

        // WF-2: a count that writes stock off is stock leaving. Held lots
        // stay on the shelf until QC releases or rejects them.
        app(LotQuality::class)->assertMayAdjust($this, (float) $difference);

        $adjustmentLocation = Location::query()
            ->where('type', LocationType::INVENTORY)
            ->where('is_scrap', false)
            ->where('company_id', $this->location->company_id)
            ->first();

        $isIncrease = float_compare($difference, 0.0, precisionRounding: $this->uom->rounding) > 0;

        $this->recordAdjustmentMove(
            abs($difference),
            $isIncrease ? $adjustmentLocation : $this->location,
            $isIncrease ? $this->location : $adjustmentLocation,
            $isIncrease ? null : $this->package,
            $isIncrease ? $this->package : null,
        );

        // The adjustment location moves by what this count found, and keeps
        // what earlier counts left there (UF-041, upstream #1743). It was
        // overwritten with minus the product's whole stock on hand.
        $adjustment = static::firstOrNew([
            'location_id' => $adjustmentLocation->id,
            'product_id'  => $this->product_id,
            'lot_id'      => $this->lot_id,
        ]);

        static::$applyingMove++;

        try {
            $adjustment->fill([
                'quantity'    => (float) $adjustment->quantity - (float) $difference,
                'company_id'  => $this->company_id,
                'creator_id'  => Auth::id(),
                'incoming_at' => now(),
            ])->save();
        } finally {
            static::$applyingMove--;
        }

        $this->updateQuietly([
            'inventory_diff_quantity' => 0.0,
            'inventory_quantity_set'  => false,
        ]);
    }

    protected function recordAdjustmentMove(
        float $quantity,
        Location $source,
        Location $destination,
        ?Package $package,
        ?Package $destinationPackage
    ): Move {
        $reference = float_is_zero($quantity, precisionRounding: $this->product->uom->rounding)
            ? 'Product Quantity Confirmed'
            : 'Product Quantity Updated';

        $companyId = $this->company->id ?? current_company_id();

        $move = Move::create([
            'name'                    => $reference,
            'state'                   => MoveState::DONE,
            'quantity'                => $quantity,
            'product_uom_qty'         => $quantity,
            'is_picked'               => true,
            'is_inventory'            => true,
            'product_id'              => $this->product_id,
            'uom_id'                  => $this->uom->id,
            'source_location_id'      => $source->id,
            'destination_location_id' => $destination->id,
            'company_id'              => $companyId,
        ]);

        $move->lines()->create([
            'reference'               => $reference,
            'qty'                     => $quantity,
            'uom_qty'                 => $quantity,
            'product_id'              => $this->product_id,
            'uom_id'                  => $this->uom->id,
            'source_location_id'      => $source->id,
            'destination_location_id' => $destination->id,
            'lot_id'                  => $this->lot_id,
            'package_id'              => $package?->id,
            'result_package_id'       => $destinationPackage?->id,
            'company_id'              => $companyId,
        ]);

        return $move;
    }

    public static function applyReservationDelta(
        Product $product,
        Location $location,
        float $delta,
        ?Lot $lot = null,
        ?Package $package = null
    ): void {
        static::adjustStock($product, $location, reservedDelta: $delta, lot: $lot, package: $package);
    }

    /**
     * Nesting depth of stock-move writes; see the saving hook (WF-2).
     */
    protected static int $applyingMove = 0;

    public static function applyQuantityDelta(
        Product $product,
        Location $location,
        float $delta,
        ?Lot $lot = null,
        ?Package $package = null,
        ?Carbon $incomingDate = null,
    ): array {
        static::$applyingMove++;

        try {
            return static::adjustStock($product, $location, quantityDelta: $delta, lot: $lot, package: $package, incomingDate: $incomingDate);
        } finally {
            static::$applyingMove--;
        }
    }

    protected static function adjustStock(
        Product $product,
        Location $location,
        ?float $quantityDelta = null,
        ?float $reservedDelta = null,
        ?Lot $lot = null,
        ?Package $package = null,
        ?Carbon $incomingDate = null,
    ): array {
        if (! $quantityDelta && ! $reservedDelta) {
            throw new \Exception(__('inventories::system.product-quantity.quantity-not-set'));
        }

        $candidates = static::findFor($product, $location, lot: $lot, package: $package, strict: true);

        if ($lot && $quantityDelta > 0) {
            $candidates = $candidates->filter(fn (self $stock) => $stock->lot_id);
        }

        $incomingDate ??= now();

        $stock = $candidates->isEmpty()
            ? null
            : static::query()
                ->whereIn('id', $candidates->pluck('id'))
                ->orderBy('lot_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

        if ($stock) {
            $stock->update(array_filter([
                'quantity'          => $quantityDelta ? $stock->quantity + $quantityDelta : null,
                'reserved_quantity' => $reservedDelta ? $stock->reserved_quantity + $reservedDelta : null,
            ], fn ($value) => $value !== null));
        } else {
            static::create(array_filter([
                'product_id'        => $product->id,
                'location_id'       => $location->id,
                'lot_id'            => $lot?->id,
                'package_id'        => $package?->id,
                'quantity'          => $quantityDelta ?: null,
                'reserved_quantity' => $reservedDelta ?: null,
            ], fn ($value) => $value !== null));
        }

        return [
            static::availableFor($product, $location, lot: $lot, package: $package, strict: true, allowNegative: true),
            $incomingDate,
        ];
    }

    public static function purgeEmpty(): void
    {
        static::query()
            ->where(fn ($query) => $query->whereRaw('ROUND(quantity, ?) = 0', [6])->orWhereNull('quantity'))
            ->whereRaw('ROUND(reserved_quantity, ?) = 0', [6])
            ->whereNull('user_id')
            // A count entered but not applied yet still has quantity 0. Purging
            // it lost the stocktaker's work: applying one count deleted every
            // other pending count, in every company (TRACE365, 2026-11-22).
            ->where(fn ($query) => $query->where('inventory_quantity_set', false)->orWhereNull('inventory_quantity_set'))
            ->delete();
    }

    public function refreshCountSchedule(): void
    {
        if ($this->location?->cyclic_inventory_frequency) {
            $this->scheduled_at = now()->addDays($this->location->cyclic_inventory_frequency);

            return;
        }

        $settings = settings(OperationSettings::class);

        $this->scheduled_at = Carbon::create(
            now()->year,
            $settings->annual_inventory_month,
            $settings->annual_inventory_day,
            0,
            0,
            0
        );
    }

    public function scopeMatching(
        Builder $query,
        Product $product,
        Location $location,
        ?Lot $lot = null,
        ?Package $package = null,
        ?Partner $partner = null,
        bool $strict = false,
    ): Builder {
        $query->where('product_id', $product->id);

        if ($lot) {
            $query->where(fn ($nested) => $nested->where('lot_id', $lot->id)->orWhereNull('lot_id'));
        } elseif ($strict) {
            $query->whereNull('lot_id');
        }

        if ($strict) {
            return $query
                ->where('package_id', $package?->id)
                ->where('partner_id', $partner?->id)
                ->where('location_id', $location->id);
        }

        if ($package) {
            $query->where('package_id', $package->id);
        }

        if ($partner) {
            $query->where('partner_id', $partner->id);
        }

        return $query->whereIn('location_id', Location::query()->descendantsOf($location)->select('id'));
    }

    public static function findFor(
        Product $product,
        Location $location,
        ?Lot $lot = null,
        ?Package $package = null,
        ?Partner $partner = null,
        bool $strict = false,
    ): Collection {
        $query = static::query()->matching($product, $location, $lot, $package, $partner, $strict);

        if ($ordering = static::removalOrdering(static::resolveRemovalStrategy($product, $location))) {
            $query->orderByRaw($ordering);
        }

        return $query->get()
            ->sortBy(fn (self $stock) => $stock->lot_id ? 0 : 1)
            ->values();
    }

    public static function resolveRemovalStrategy(Product $product, Location $location): string
    {
        // I7 (user 2026-12-02): a product with expiry dates always goes out
        // earliest-expiry first, whatever the category or location says, so
        // nobody has to set it up and old stock is not left to expire.
        if ($product->use_expiration_date) {
            return ProductRemoval::FEFO->value;
        }

        if ($strategy = $product->category?->removal_strategy) {
            return static::normalizeRemovalStrategy($strategy);
        }

        for ($current = $location; $current; $current = $current->parent) {
            if ($current->removal_strategy) {
                return static::normalizeRemovalStrategy($current->removal_strategy);
            }
        }

        return ProductRemoval::FIFO->value;
    }

    protected static function normalizeRemovalStrategy(ProductRemoval|string $strategy): string
    {
        return $strategy instanceof ProductRemoval ? $strategy->value : $strategy;
    }

    public static function removalOrdering(string $strategy): ?string
    {
        return match ($strategy) {
            'fifo'    => 'incoming_at ASC, id',
            'lifo'    => 'incoming_at DESC, id DESC',
            'closest' => null,
            // Earliest removal (else expiration) date first; stock without a
            // lot or a date last, then first in first out.
            'fefo'    => '(SELECT COALESCE(fefo_lots.removal_date, fefo_lots.expiration_date) FROM inventories_lots fefo_lots WHERE fefo_lots.id = inventories_product_quantities.lot_id) ASC NULLS LAST, incoming_at ASC, id',
            default   => throw new \RuntimeException(__('inventories::system.product-quantity.removal-strategy-not-implemented', ['strategy' => $strategy])),
        };
    }

    public static function availableFor(
        Product $product,
        Location $location,
        ?Lot $lot = null,
        ?Package $package = null,
        ?Partner $partner = null,
        bool $strict = false,
        bool $allowNegative = false,
    ): float {
        $stocks = static::findFor($product, $location, $lot, $package, $partner, $strict);

        $rounding = $product->uom->rounding;

        if (! in_array($product->tracking, [ProductTracking::LOT, ProductTracking::SERIAL])) {
            $available = $stocks->sum('quantity') - $stocks->sum('reserved_quantity');

            if ($allowNegative) {
                return $available;
            }

            return float_compare($available, 0.0, precisionRounding: $rounding) >= 0 ? $available : 0.0;
        }

        $perLot = [];

        foreach ($stocks as $stock) {
            if (! $stock->lot_id && $strict && $lot) {
                continue;
            }

            $bucket = $stock->lot_id ?? 'untracked';

            $perLot[$bucket] = ($perLot[$bucket] ?? 0.0) + ($stock->quantity - $stock->reserved_quantity);
        }

        if ($allowNegative) {
            return (float) array_sum($perLot);
        }

        return (float) array_sum(
            array_filter($perLot, fn ($value) => float_compare($value, 0.0, precisionRounding: $rounding) > 0)
        );
    }

    public static function planReservation(
        Product $product,
        Location $location,
        float $quantity,
        ?UOM $uom = null,
        ?Lot $lot = null,
        ?Package $package = null,
        ?Partner $partner = null,
        bool $strict = false,
    ): array {
        $rounding = $product->uom->rounding;

        // UF-044h (upstream #1785): two people reserving the last units at
        // the same moment both read the same free quantity and both got it.
        // The matching quants are locked, in id order so two reservations
        // cannot deadlock, before they are read; inside the caller's
        // transaction (MoveReserver opens one) the second waits and then
        // plans on what the first left.
        static::query()
            ->matching($product, $location, $lot, $package, $partner, $strict)
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id');

        $stocks = static::findFor($product, $location, $lot, $package, $partner, $strict);

        $quantity = min($quantity, static::availableFor($product, $location, $lot, $package, $partner, $strict));

        if (! $strict && $uom && $product->uom->id !== $uom->id) {
            $inMoveUom = $product->uom->computeQuantity($quantity, $uom, roundingMethod: 'DOWN');

            $quantity = $uom->computeQuantity($inMoveUom, $product->uom, roundingMethod: 'HALF-UP');
        }

        if (
            $product->tracking === ProductTracking::SERIAL
            && float_compare($quantity, (float) (int) $quantity, precisionRounding: $rounding) !== 0
        ) {
            $quantity = 0.0;
        }

        if (float_is_zero($quantity, precisionRounding: $rounding)) {
            return [];
        }

        $isReserving = float_compare($quantity, 0.0, precisionRounding: $rounding) > 0;

        if ($isReserving) {
            $available = $stocks->filter(fn (self $stock) => float_compare($stock->quantity, 0.0, precisionRounding: $rounding) > 0)->sum('quantity')
                - $stocks->sum('reserved_quantity');
        } else {
            $available = $stocks->sum('reserved_quantity');

            if (float_compare(abs($quantity), $available, precisionRounding: $rounding) > 0) {
                throw new \RuntimeException(__('inventories::system.product-quantity.unreserve-more-than-stock', ['name' => $product->name]));
            }
        }

        $shortfalls = static::shortfallsPerBucket($stocks, $rounding);

        // I7 (user 2026-12-02): automatic reservation never takes a lot past
        // its removal date (Lot::scopeExpired()); someone who names the lot
        // can still take it, to scrap it or send it back to the supplier.
        $expiredLotIds = $isReserving && ! $lot && $product->use_expiration_date
            ? Lot::withoutGlobalScopes()->whereIn('id', $stocks->pluck('lot_id')->filter()->unique())->expired()->pluck('id')->all()
            : [];

        // WF-2 (plan 11): held and rejected lots are skipped even when named.
        // A named expired lot can still be reserved to scrap it; a held lot
        // must not leave until QC releases it.
        $blockedLotIds = $isReserving
            ? app(LotQuality::class)->blockedLotIds($stocks->pluck('lot_id')->all())
            : [];

        $plan = [];

        foreach ($stocks as $stock) {
            if ($isReserving) {
                if ($stock->lot_id && in_array($stock->lot_id, $expiredLotIds, true)) {
                    continue;
                }

                if ($stock->lot_id && in_array((int) $stock->lot_id, $blockedLotIds, true)) {
                    continue;
                }

                $spare = $stock->quantity - $stock->reserved_quantity;

                if (float_compare($spare, 0.0, precisionRounding: $rounding) <= 0) {
                    continue;
                }

                $bucket = static::bucketKey($stock);

                if ($shortfall = $shortfalls[$bucket] ?? 0.0) {
                    $offset = min(abs($shortfall), $spare);

                    $shortfalls[$bucket] += $offset;

                    $spare -= $offset;
                }

                if (float_compare($spare, 0.0, precisionRounding: $rounding) <= 0) {
                    continue;
                }

                $taken = min($spare, $quantity);

                $plan[] = new PlannedReservation($stock, $taken);

                $quantity -= $taken;

                $available -= $taken;
            } else {
                $released = min($stock->reserved_quantity, abs($quantity));

                $plan[] = new PlannedReservation($stock, -$released);

                $quantity += $released;

                $available += $released;
            }

            if (
                float_is_zero($quantity, precisionRounding: $rounding)
                || float_is_zero($available, precisionRounding: $rounding)
            ) {
                break;
            }
        }

        return $plan;
    }

    protected static function shortfallsPerBucket(Collection $stocks, float $rounding): array
    {
        $shortfalls = [];

        foreach ($stocks as $stock) {
            $spare = $stock->quantity - $stock->reserved_quantity;

            if (float_compare($spare, 0.0, precisionRounding: $rounding) < 0) {
                $bucket = static::bucketKey($stock);

                $shortfalls[$bucket] = ($shortfalls[$bucket] ?? 0.0) + $spare;
            }
        }

        return $shortfalls;
    }

    protected static function bucketKey(self $stock): string
    {
        return implode('_', [$stock->location_id, $stock->lot_id, $stock->package_id, $stock->partner_id]);
    }

    protected static function newFactory(): ProductQuantityFactory
    {
        return ProductQuantityFactory::new();
    }
}
