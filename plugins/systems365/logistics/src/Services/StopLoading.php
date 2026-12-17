<?php

namespace Systems365\Logistics\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\MoveLine;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Services\LotQuality;
use Systems365\Logistics\Enums\StopType;
use Systems365\Logistics\Models\Stop;
use Systems365\Logistics\Models\StopLine;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Models\TripLoad;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\PluginManager\Support\PluginEntitlement;

/**
 * Load deliveries onto a trip and write stop lines (plan 11 WF-7).
 * Held or rejected lots are refused here, before any line is stored.
 * A second load with the same key returns the stored load.
 */
class StopLoading
{
    /**
     * @param  list<array{stop_id: int, operation_id: int}>  $items
     */
    public function load(Trip $trip, array $items, string $submissionKey): TripLoad
    {
        $companyId = (int) $trip->company_id;

        LogisticsAccess::ensureEnabled($companyId);
        PluginEntitlement::assertForCompany('inventories', $companyId);

        // Super Admin Gate::before skips policies, so loading repeats the
        // ability here. Dispatch or update is enough: a storekeeper may
        // confirm a trip the dispatcher already built.
        $user = Auth::user();

        // A storekeeper on the loading page may confirm a trip the dispatcher
        // already built. Dispatch or update still works for the office.
        if (! $user?->can('dispatch_logistics_trip')
            && ! $user?->can('update_logistics_trip')
            && ! $user?->can('page_water_factory_loading')) {
            throw new AuthorizationException;
        }

        $submissionKey = trim($submissionKey);

        if ($submissionKey === '') {
            throw ValidationException::withMessages([
                'submission_key' => __('logistics::loading.errors.key-required'),
            ]);
        }

        $existing = TripLoad::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('submission_key', $submissionKey)
            ->first();

        if ($existing) {
            return $existing;
        }

        $existingTrip = TripLoad::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('trip_id', $trip->id)
            ->first();

        if ($existingTrip) {
            return $existingTrip;
        }

        return DB::transaction(function () use ($trip, $items, $submissionKey, $companyId): TripLoad {
            $locked = TripLoad::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where(function ($query) use ($submissionKey, $trip): void {
                    $query->where('submission_key', $submissionKey)
                        ->orWhere('trip_id', $trip->id);
                })
                ->lockForUpdate()
                ->first();

            if ($locked) {
                return $locked;
            }

            $load = TripLoad::query()->create([
                'submission_key' => $submissionKey,
                'loaded_at'      => now(),
                'trip_id'        => $trip->id,
                'loaded_by_id'   => Auth::id(),
                'company_id'     => $companyId,
            ]);

            foreach ($items as $item) {
                $this->writeLines($trip, $load, (int) $item['stop_id'], (int) $item['operation_id']);
            }

            if (StopLine::withoutGlobalScopes()->where('trip_id', $trip->id)->where('company_id', $companyId)->doesntExist()) {
                throw ValidationException::withMessages([
                    'items' => __('logistics::loading.errors.nothing-to-load'),
                ]);
            }

            return $load->refresh();
        });
    }

    protected function writeLines(Trip $trip, TripLoad $load, int $stopId, int $operationId): void
    {
        $stop = Stop::withoutGlobalScopes()
            ->whereKey($stopId)
            ->where('company_id', $trip->company_id)
            ->where('type', StopType::DELIVERY)
            ->first();

        if (! $stop || (int) $stop->trip_id !== (int) $trip->id && ! $trip->shipments()->whereKey($stop->shipment_id)->exists()) {
            throw ValidationException::withMessages([
                'stop_id' => __('logistics::loading.errors.stop-unavailable'),
            ]);
        }

        if (! $stop->trip_id) {
            $stop->forceFill(['trip_id' => $trip->id])->save();
        }

        $operation = Operation::withoutGlobalScopes()
            ->whereKey($operationId)
            ->where('company_id', $trip->company_id)
            ->first();

        if (! $operation || in_array($operation->state, [OperationState::DONE, OperationState::CANCELED], true)) {
            throw ValidationException::withMessages([
                'operation_id' => __('logistics::loading.errors.delivery-unavailable'),
            ]);
        }

        $moves = Move::withoutGlobalScopes()
            ->where('operation_id', $operation->id)
            ->where('company_id', $trip->company_id)
            ->get();

        foreach ($moves as $move) {
            $lines = MoveLine::withoutGlobalScopes()
                ->where('move_id', $move->id)
                ->get();

            if ($lines->isEmpty()) {
                $product = \Systems365\Inventory\Models\Product::withoutGlobalScopes()->find($move->product_id);

                // A product that needs QC cannot leave without a named lot.
                // Without this, a delivery that was never reserved would load
                // held stock under an empty lot.
                if ($product?->requires_release) {
                    throw ValidationException::withMessages([
                        'lot_id' => __('logistics::loading.errors.lot-required'),
                    ]);
                }

                StopLine::query()->create([
                    'loaded_qty'   => (float) ($move->product_uom_qty ?: $move->quantity),
                    'stop_id'      => $stop->id,
                    'shipment_id'  => $stop->shipment_id,
                    'trip_id'      => $load->trip_id,
                    'operation_id' => $operation->id,
                    'move_id'      => $move->id,
                    'product_id'   => $move->product_id,
                    'company_id'   => $trip->company_id,
                ]);

                continue;
            }

            foreach ($lines as $line) {
                $this->assertLotMayLeave($line->lot_id ? (int) $line->lot_id : null);
                StopLine::query()->create([
                    'loaded_qty'    => (float) $line->qty,
                    'stop_id'       => $stop->id,
                    'shipment_id'   => $stop->shipment_id,
                    'trip_id'       => $load->trip_id,
                    'operation_id'  => $operation->id,
                    'move_id'       => $move->id,
                    'move_line_id'  => $line->id,
                    'product_id'    => $line->product_id,
                    'lot_id'        => $line->lot_id,
                    'company_id'    => $trip->company_id,
                ]);
            }
        }
    }

    protected function assertLotMayLeave(?int $lotId): void
    {
        if (! $lotId) {
            return;
        }

        $lot = Lot::withoutGlobalScopes()->find($lotId);
        app(LotQuality::class)->assertMayLeave($lot);
    }
}
