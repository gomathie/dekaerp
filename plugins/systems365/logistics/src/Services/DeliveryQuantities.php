<?php

namespace Systems365\Logistics\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory as InventoryFacade;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\Scrap;
use Systems365\Logistics\Models\Stop;
use Systems365\Logistics\Models\StopLine;
use Systems365\PluginManager\Support\PluginEntitlement;

/**
 * Apply delivered, short, damaged and returned quantities at a stop
 * (plan 13 WF-7). The delivery is completed for the delivered quantity
 * only; Inventory creates the backorder. Damaged goods are scrapped.
 * The invoice is not touched.
 */
class DeliveryQuantities
{
    /**
     * @param  array<int, array{delivered?: float|int|string, short?: float|int|string, damaged?: float|int|string, returned?: float|int|string}>|null  $lines
     */
    public function apply(?Stop $stop, ?array $lines): void
    {
        if (! $stop) {
            return;
        }

        $stopLines = StopLine::withoutGlobalScopes()
            ->where('stop_id', $stop->id)
            ->where('company_id', $stop->company_id)
            ->lockForUpdate()
            ->get();

        if ($stopLines->isEmpty()) {
            return;
        }

        PluginEntitlement::assertForCompany('inventories', (int) $stop->company_id);

        DB::transaction(function () use ($stopLines, $lines): void {
            foreach ($stopLines as $line) {
                $input = $lines[$line->id] ?? $lines[(string) $line->id] ?? [];
                $delivered = $this->qty($input['delivered'] ?? $line->loaded_qty);
                $damaged = $this->qty($input['damaged'] ?? 0);
                $returned = $this->qty($input['returned'] ?? 0);
                $short = array_key_exists('short', $input)
                    ? $this->qty($input['short'])
                    : max(0, (float) $line->loaded_qty - $delivered - $damaged - $returned);

                if ($delivered < 0 || $short < 0 || $damaged < 0 || $returned < 0) {
                    throw ValidationException::withMessages([
                        'lines' => __('logistics::loading.errors.negative'),
                    ]);
                }

                $total = round($delivered + $short + $damaged + $returned, 4);
                $loaded = round((float) $line->loaded_qty, 4);

                if (abs($total - $loaded) > 0.0001) {
                    throw ValidationException::withMessages([
                        'lines' => __('logistics::loading.errors.must-add-up'),
                    ]);
                }

                $line->forceFill([
                    'delivered_qty' => $delivered,
                    'short_qty'     => $short,
                    'damaged_qty'   => $damaged,
                    'returned_qty'  => $returned,
                ])->save();
            }

            foreach ($stopLines->groupBy('operation_id') as $operationId => $group) {
                $this->completeOperation((int) $operationId, $group);
            }
        });
    }

    /**
     * @param  \Illuminate\Support\Collection<int, StopLine>  $lines
     */
    protected function completeOperation(int $operationId, $lines): void
    {
        $operation = Operation::withoutGlobalScopes()->find($operationId);

        if (! $operation || $operation->state === OperationState::DONE) {
            return;
        }

        if ($operation->state === OperationState::DRAFT) {
            $operation = InventoryFacade::confirmTransfer($operation);
        }

        if ($operation->state !== OperationState::ASSIGNED) {
            $operation = InventoryFacade::reserveTransfer($operation);
        }

        $deliveredByMove = [];

        foreach ($lines as $line) {
            $deliveredByMove[$line->move_id] = ($deliveredByMove[$line->move_id] ?? 0) + (float) $line->delivered_qty;
        }

        foreach ($deliveredByMove as $moveId => $qty) {
            $move = Move::withoutGlobalScopes()->find($moveId);

            if (! $move) {
                continue;
            }

            $move->update([
                'quantity'  => $qty,
                'is_picked' => true,
            ]);

            if ($line = $lines->firstWhere('move_id', $moveId)) {
                if ($line->move_line_id) {
                    $move->lines()->whereKey($line->move_line_id)->update(['qty' => $qty, 'is_picked' => true]);
                }
            }
        }

        // cancelBackorder false: the undelivered remainder stays open.
        InventoryFacade::completeTransfer($operation->refresh(), false);

        // Scrap after the delivery is done: reserved stock would otherwise
        // refuse the damaged quantity while the transfer still holds it.
        foreach ($lines as $line) {
            if ((float) $line->damaged_qty > 0) {
                $this->scrapDamaged($line);
            }
        }
    }

    protected function scrapDamaged(StopLine $line): void
    {
        $operation = Operation::withoutGlobalScopes()->find($line->operation_id);
        $scrap = Location::withoutGlobalScopes()
            ->where('company_id', $line->company_id)
            ->where('is_scrap', true)
            ->first();

        if (! $operation || ! $scrap) {
            throw ValidationException::withMessages([
                'lines' => __('logistics::loading.errors.scrap-missing'),
            ]);
        }

        $record = Scrap::query()->create([
            'product_id'              => $line->product_id,
            'uom_id'                  => $line->product?->uom_id,
            'lot_id'                  => $line->lot_id,
            'qty'                     => $line->damaged_qty,
            'source_location_id'      => $operation->source_location_id,
            'destination_location_id' => $scrap->id,
            'company_id'              => $line->company_id,
        ]);

        if ($record->validate() === false) {
            throw ValidationException::withMessages([
                'lines' => __('logistics::loading.errors.scrap-failed'),
            ]);
        }
    }

    protected function qty(mixed $value): float
    {
        return round((float) $value, 4);
    }
}
