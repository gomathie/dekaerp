<?php

namespace Systems365\Inventory\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\OperationType as OperationTypeKind;
use Systems365\Inventory\Enums\PickBatchState;
use Systems365\Inventory\Models\Delivery;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\PickBatch;
use Systems365\Inventory\Models\PickBatchOperation;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Throwable;

/**
 * Batch picking (I6; user 2026-12-02, I6-D1 and I6-D2).
 *
 * One warehouse, ready outgoing deliveries, any customers. Validating the
 * batch calls TransferWorkflow::complete() on each delivery. There is no
 * second validate, and no trip: Logistics reads PickBatch::deliveries().
 */
class PickBatches
{
    public const PERMISSION_VALIDATE = 'validate_inventory_pick::batch';

    public function start(PickBatch $batch): PickBatch
    {
        return DB::transaction(function () use ($batch): PickBatch {
            $batch = $this->lock($batch);
            $this->guard($batch, self::PERMISSION_VALIDATE);
            $this->assertState($batch, PickBatchState::DRAFT, 'inventories::pick-batches.errors.not-draft');

            $memberships = $batch->memberships()->get();

            if ($memberships->isEmpty()) {
                throw ValidationException::withMessages([
                    'operations' => __('inventories::pick-batches.errors.empty'),
                ]);
            }

            // The form may attach rows without the model hook. Saving them
            // here is what claims the delivery (open_operation_id) and
            // refuses a second open batch, before the round leaves draft.
            foreach ($memberships as $row) {
                $row->save();
            }

            $batch->forceFill(['state' => PickBatchState::IN_PROGRESS])->save();

            return $batch->refresh();
        });
    }

    /**
     * @return array{done: list<string>, failed: array<string, string>}
     */
    public function validate(PickBatch $batch): array
    {
        $batch = DB::transaction(function () use ($batch): PickBatch {
            $locked = $this->lock($batch);
            $this->guard($locked, self::PERMISSION_VALIDATE);
            $this->assertState($locked, PickBatchState::IN_PROGRESS, 'inventories::pick-batches.errors.not-started');

            return $locked;
        });

        $done = [];
        $failed = [];

        foreach ($batch->deliveries() as $delivery) {
            $name = $delivery->name ?: (string) $delivery->getKey();

            if ($delivery->state === OperationState::DONE) {
                $done[] = $name;

                continue;
            }

            $asDelivery = Delivery::withoutGlobalScopes()->whereKey($delivery->getKey())->first();

            // The batch permission is not the delivery permission. Someone who
            // may run a round still may not validate a delivery they cannot update.
            if (! $asDelivery || ! $this->actor()->can('update', $asDelivery)) {
                $failed[$name] = __('inventories::pick-batches.errors.delivery-forbidden');

                continue;
            }

            try {
                DB::transaction(function () use ($batch, $delivery): void {
                    $fresh = Operation::withoutGlobalScopes()
                        ->whereKey($delivery->getKey())
                        ->where('company_id', $batch->company_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $fresh || $fresh->state === OperationState::DONE) {
                        return;
                    }

                    if ($fresh->state !== OperationState::ASSIGNED) {
                        throw ValidationException::withMessages([
                            'delivery' => __('inventories::pick-batches.errors.not-ready'),
                        ]);
                    }

                    app(TransferWorkflow::class)->complete($fresh);
                });

                $done[] = $name;
            } catch (Throwable $exception) {
                $failed[$name] = $exception instanceof ValidationException
                    ? collect($exception->errors())->flatten()->first()
                    : $exception->getMessage();
            }
        }

        if ($failed === []) {
            $this->finish($batch);
        }

        return ['done' => $done, 'failed' => $failed];
    }

    public function cancel(PickBatch $batch): PickBatch
    {
        return DB::transaction(function () use ($batch): PickBatch {
            $batch = $this->lock($batch);
            $this->guard($batch, 'update_inventory_pick::batch');

            if (! in_array($batch->state, [PickBatchState::DRAFT, PickBatchState::IN_PROGRESS], true)) {
                throw ValidationException::withMessages([
                    'state' => __('inventories::pick-batches.errors.cannot-cancel'),
                ]);
            }

            $validated = $batch->deliveries()->contains(
                fn (Operation $delivery): bool => $delivery->state === OperationState::DONE
            );

            // A delivery this batch already validated is stock that has moved.
            // Cancelling the round must not pretend that did not happen.
            if ($validated) {
                throw ValidationException::withMessages([
                    'state' => __('inventories::pick-batches.errors.already-validated'),
                ]);
            }

            $this->release($batch);

            $batch->forceFill(['state' => PickBatchState::CANCELLED])->save();

            return $batch->refresh();
        });
    }

    /**
     * Whether this delivery may join the batch. Called from the membership
     * row as it is saved, so the form cannot attach a receipt, another
     * warehouse, or a delivery that is already in an open batch.
     */
    public function assertDelivery(PickBatch $batch, int $operationId, ?int $ignoreMembershipId = null): void
    {
        $this->assertCompany((int) $batch->company_id);

        $delivery = Operation::withoutGlobalScopes()
            ->with(['operationType' => fn ($query) => $query->withoutGlobalScopes()])
            ->find($operationId);

        $type = $delivery?->operationType;
        $warehouseId = $type?->warehouse_id;

        if (! $delivery
            || (int) $delivery->company_id !== (int) $batch->company_id
            || $type?->type !== OperationTypeKind::OUTGOING
            || (int) $warehouseId !== (int) $batch->warehouse_id
            || $delivery->state !== OperationState::ASSIGNED
        ) {
            throw ValidationException::withMessages([
                'operations' => __('inventories::pick-batches.errors.not-eligible'),
            ]);
        }

        $taken = PickBatchOperation::withoutGlobalScopes()
            ->where('open_operation_id', $operationId)
            ->when($ignoreMembershipId, fn ($query) => $query->whereKeyNot($ignoreMembershipId))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'operations' => __('inventories::pick-batches.errors.already-batched'),
            ]);
        }
    }

    /**
     * Combined pick list: one row per product and source location, naming
     * each delivery and its customer (a batch may mix customers).
     *
     * @return Collection<int, array{product: string, location: string, quantity: float, lines: list<array{delivery: string, customer: ?string, quantity: float}>}>
     */
    public function pickList(PickBatch $batch): Collection
    {
        $this->assertCompany((int) $batch->company_id);

        $grouped = [];

        foreach ($batch->deliveries() as $delivery) {
            foreach ($delivery->moves as $move) {
                if ($move->state === MoveState::CANCELED) {
                    continue;
                }

                $key = $move->product_id.'-'.$move->source_location_id;

                $grouped[$key] ??= [
                    'product'  => (string) $move->product?->name,
                    'location' => (string) ($move->sourceLocation?->full_name ?? $move->sourceLocation?->name),
                    'quantity' => 0.0,
                    'lines'    => [],
                ];

                $quantity = (float) $move->product_uom_qty;
                $grouped[$key]['quantity'] += $quantity;
                $grouped[$key]['lines'][] = [
                    'delivery' => (string) $delivery->name,
                    'customer' => $delivery->partner?->name,
                    'quantity' => $quantity,
                ];
            }
        }

        return collect($grouped)->sortBy(['location', 'product'])->values();
    }

    protected function finish(PickBatch $batch): void
    {
        DB::transaction(function () use ($batch): void {
            $locked = $this->lock($batch);
            $this->release($locked);
            $locked->forceFill(['state' => PickBatchState::DONE])->save();
        });
    }

    /**
     * Query update, not the model: the saving hook refuses changes once the
     * batch has left draft, and it would put the open flag back.
     */
    protected function release(PickBatch $batch): void
    {
        PickBatchOperation::withoutGlobalScopes()
            ->where('pick_batch_id', $batch->getKey())
            ->update(['open_operation_id' => null]);
    }

    protected function lock(PickBatch $batch): PickBatch
    {
        $locked = PickBatch::withoutGlobalScopes()->whereKey($batch->getKey())->lockForUpdate()->first();

        if (! $locked) {
            throw ValidationException::withMessages([
                'batch' => __('inventories::pick-batches.errors.missing'),
            ]);
        }

        return $locked;
    }

    protected function guard(PickBatch $batch, string $permission): void
    {
        $this->assertCompany((int) $batch->company_id);

        if (! $this->actor()->can($permission)) {
            throw ValidationException::withMessages([
                'permission' => __('inventories::pick-batches.errors.not-allowed'),
            ]);
        }
    }

    protected function assertCompany(int $companyId): void
    {
        PluginEntitlement::assertForCompany('inventories', $companyId);

        if (! app(CompanyContext::class)->mayWriteTo($companyId)) {
            throw ValidationException::withMessages([
                'company' => __('inventories::pick-batches.errors.other-company'),
            ]);
        }
    }

    protected function assertState(PickBatch $batch, PickBatchState $state, string $message): void
    {
        if ($batch->state !== $state) {
            throw ValidationException::withMessages([
                'state' => __($message),
            ]);
        }
    }

    protected function actor(): User
    {
        $user = Auth::guard('web')->user();

        if (! $user instanceof User) {
            throw ValidationException::withMessages([
                'permission' => __('inventories::pick-batches.errors.not-allowed'),
            ]);
        }

        return $user;
    }
}
