<?php

namespace Systems365\Inventory\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\LotQualityState;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\LotQualityDecision;
use Systems365\Inventory\Models\MoveLine;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;

/**
 * Lot quality state and the dispatch gate (plan 11 WF-2).
 *
 * The lot's quality_state is written only here. Screens and APIs call
 * hold/release/reject/holdAgain; reservation and completion call
 * assertMayLeave / blockedLotIds. Super Admin Gate::before skips policies,
 * so this service repeats the permission, the Inventory grant and company
 * membership.
 *
 * Held and rejected lots never leave internal stock. A rejected lot may
 * leave only as scrap. Incoming receipts and manufacturing output into
 * stock are not "leaving".
 */
class LotQuality
{
    public const PERMISSION_RELEASE = 'release_inventory_lot';

    /** Stored when production puts a new lot on hold: a marker, not a person's words. */
    public const REASON_MANUFACTURED = 'manufactured';

    /**
     * Lot ids among $lotIds that reservation must skip, even when the lot
     * was named. Unlike expiry, naming a held lot does not unlock it:
     * otherwise a picker could still send a batch that QC has not released.
     *
     * @param  array<int, int|string|null>  $lotIds
     * @return array<int, int>
     */
    public function blockedLotIds(array $lotIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $lotIds))));

        if ($ids === []) {
            return [];
        }

        return Lot::withoutGlobalScopes()
            ->whereIn('id', $ids)
            ->whereIn('quality_state', [LotQualityState::HELD->value, LotQualityState::REJECTED->value])
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function lotMayLeave(?Lot $lot, bool $scrap = false): bool
    {
        if (! $lot) {
            return true;
        }

        $state = $lot->quality_state instanceof LotQualityState
            ? $lot->quality_state
            : LotQualityState::tryFrom((string) $lot->quality_state) ?? LotQualityState::NONE;

        if ($state->mayLeaveStock()) {
            return true;
        }

        return $scrap && $state === LotQualityState::REJECTED;
    }

    /**
     * Refuse a move line that would take a held or rejected lot out of
     * internal stock. Incoming lines (source is not own stock) are left
     * alone so a receipt can still land a new lot.
     */
    public function assertMayLeaveLine(MoveLine $line, bool $scrap = false): void
    {
        if (! $line->lot_id) {
            return;
        }

        $source = $line->sourceLocation
            ?? Location::withoutGlobalScopes()->find($line->source_location_id);

        if (! $this->isOwnStock($source, $line->company_id ? (int) $line->company_id : null)) {
            return;
        }

        $destination = $line->destinationLocation
            ?? Location::withoutGlobalScopes()->find($line->destination_location_id);

        $lot = $line->lot ?? Lot::withoutGlobalScopes()->find($line->lot_id);

        // A submitted shift reverse returns unused bags to Production.
        // Without this, the held lot could never be corrected after submit.
        if ($destination?->type === LocationType::PRODUCTION && $lot && ! $this->hasLeftStock($lot)) {
            return;
        }

        $this->assertMayLeave($lot, $scrap);
    }

    public function assertMayLeave(?Lot $lot, bool $scrap = false): void
    {
        if ($this->lotMayLeave($lot, $scrap)) {
            return;
        }

        throw ValidationException::withMessages([
            'lot' => __('inventories::lot-quality.errors.cannot-leave', [
                'lot'   => $lot?->name ?? '',
                'state' => $lot?->quality_state instanceof LotQualityState
                    ? $lot->quality_state->getLabel()
                    : (string) ($lot?->quality_state ?? ''),
            ]),
        ]);
    }

    public function assertMayAdjust(ProductQuantity $stock, float $difference): void
    {
        if ($difference >= 0 || ! $stock->lot_id) {
            return;
        }

        $lot = $stock->lot ?? Lot::withoutGlobalScopes()->find($stock->lot_id);

        // A rejected lot may leave as scrap or a count write-off: both
        // destroy the stock. A sale of the same lot is still refused at
        // move completion (assertMayLeave without scrap).
        if ($lot && $this->lotMayLeave($lot, scrap: true)) {
            return;
        }

        $this->assertMayLeave($lot);
    }

    /**
     * A newly manufactured lot of a product flagged "requires release"
     * starts held. No QC permission: the maker is not releasing the lot,
     * the factory is putting it on hold until someone does.
     */
    public function holdManufacturedLot(Lot $lot): void
    {
        $product = $lot->product_id
            ? Product::withoutGlobalScopes()->find($lot->product_id)
            : null;

        if (! $product || ! $product->requires_release) {
            return;
        }

        $this->writeState($lot, LotQualityState::HELD, self::REASON_MANUFACTURED, null, Auth::guard('web')->id());
    }

    public function hold(Lot $lot, ?string $reason = null, ?array $checklist = null): Lot
    {
        return $this->decide($lot, LotQualityState::HELD, $reason, $checklist);
    }

    public function release(Lot $lot, ?string $reason = null, ?array $checklist = null): Lot
    {
        return $this->decide($lot, LotQualityState::RELEASED, $reason, $checklist);
    }

    public function reject(Lot $lot, ?string $reason = null, ?array $checklist = null): Lot
    {
        return $this->decide($lot, LotQualityState::REJECTED, $reason, $checklist);
    }

    /**
     * Return a released lot to hold. Refused when some of the lot has
     * already left: the remaining stock would look held while customers
     * already have the rest.
     */
    public function holdAgain(Lot $lot, string $reason): Lot
    {
        $this->guard($lot);

        if (blank($reason)) {
            throw ValidationException::withMessages([
                'reason' => __('inventories::lot-quality.errors.reason-required'),
            ]);
        }

        if (! $this->hasStockOnHand($lot) || $this->hasLeftStock($lot)) {
            throw ValidationException::withMessages([
                'lot' => __('inventories::lot-quality.errors.nothing-on-hand'),
            ]);
        }

        return $this->writeState($lot, LotQualityState::HELD, $reason, null, Auth::guard('web')->id());
    }

    protected function decide(Lot $lot, LotQualityState $state, ?string $reason, ?array $checklist): Lot
    {
        $this->guard($lot);

        if (in_array($state, [LotQualityState::REJECTED, LotQualityState::HELD], true) && blank($reason) && $state === LotQualityState::REJECTED) {
            throw ValidationException::withMessages([
                'reason' => __('inventories::lot-quality.errors.reason-required'),
            ]);
        }

        // A rejected lot stays rejected: its stock is scrapped or written
        // off, and releasing it would make the remainder sellable again
        // (review 2026-12-16).
        $current = Lot::withoutGlobalScopes()->whereKey($lot->getKey())->value('quality_state');

        if ($state === LotQualityState::RELEASED
            && ($current instanceof LotQualityState ? $current : LotQualityState::tryFrom((string) $current)) === LotQualityState::REJECTED) {
            throw ValidationException::withMessages([
                'lot' => __('inventories::lot-quality.errors.rejected-final'),
            ]);
        }

        return $this->writeState($lot, $state, $reason, $checklist, Auth::guard('web')->id());
    }

    protected function writeState(Lot $lot, LotQualityState $state, ?string $reason, ?array $checklist, ?int $actorId): Lot
    {
        return DB::transaction(function () use ($lot, $state, $reason, $checklist, $actorId): Lot {
            $locked = Lot::withoutGlobalScopes()->whereKey($lot->getKey())->lockForUpdate()->firstOrFail();

            LotQualityDecision::query()->create([
                'lot_id'        => $locked->id,
                'state'         => $state,
                'reason'        => $reason,
                'checklist'     => $checklist,
                'maker_id'      => $locked->creator_id,
                'decided_by_id' => $actorId,
            ]);

            $locked->forceFill(['quality_state' => $state])->save();

            return $locked->refresh();
        });
    }

    protected function guard(Lot $lot): void
    {
        $companyId = (int) $lot->company_id;

        PluginEntitlement::assertForCompany('inventories', $companyId);

        if (! app(CompanyContext::class)->mayWriteTo($companyId)) {
            throw ValidationException::withMessages([
                'company' => __('inventories::lot-quality.errors.other-company'),
            ]);
        }

        $user = Auth::guard('web')->user();

        if (! $user instanceof User || ! $user->can(self::PERMISSION_RELEASE)) {
            throw ValidationException::withMessages([
                'permission' => __('inventories::lot-quality.errors.not-allowed'),
            ]);
        }
    }

    protected function hasStockOnHand(Lot $lot): bool
    {
        return ProductQuantity::withoutGlobalScopes()
            ->where('lot_id', $lot->id)
            ->whereHas('location', function ($query) {
                $query->where('type', LocationType::INTERNAL)->where('is_scrap', false);
            })
            ->where('quantity', '>', 0)
            ->exists();
    }

    /**
     * True when any of this lot has already left internal stock. A partial
     * delivery would otherwise let a release be reversed while customers
     * already hold the rest.
     */
    public function hasLeftStock(Lot $lot): bool
    {
        return MoveLine::withoutGlobalScopes()
            ->where('lot_id', $lot->id)
            ->where('state', MoveState::DONE)
            ->whereHas('sourceLocation', function ($query) {
                $query->where('type', LocationType::INTERNAL)->where('is_scrap', false);
            })
            ->whereHas('destinationLocation', function ($query) {
                $query->where('type', '!=', LocationType::INTERNAL)
                    ->orWhere('is_scrap', true);
            })
            ->exists();
    }

    protected function isOwnStock(?Location $location, ?int $companyId): bool
    {
        return $location !== null
            && $location->type === LocationType::INTERNAL
            && ($location->company_id === null || $companyId === null || (int) $location->company_id === $companyId);
    }
}
