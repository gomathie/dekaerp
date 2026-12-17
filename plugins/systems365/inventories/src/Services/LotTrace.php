<?php

namespace Systems365\Inventory\Services;

use Illuminate\Support\Collection;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\MoveLine;
use Systems365\PluginManager\Support\PluginEntitlement;

/**
 * Backward and forward lot trace (plan 11 WF-6). Reads stay inside the
 * lot's own company, past the scopes, so a job or another company's user
 * cannot follow a lot they should not see by guessing an id.
 */
class LotTrace
{
    /**
     * @return array{lot: Lot, backward: Collection<int, array<string, mixed>>, forward: Collection<int, array<string, mixed>>}
     */
    public function forLot(Lot $lot): array
    {
        PluginEntitlement::assertForCompany('inventories', (int) $lot->company_id);

        $lot = Lot::withoutGlobalScopes()->whereKey($lot->id)->firstOrFail();

        return [
            'lot'      => $lot,
            'backward' => $this->backward($lot),
            'forward'  => $this->forward($lot),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function backward(Lot $lot): Collection
    {
        $outputMoves = Move::withoutGlobalScopes()
            ->where('company_id', $lot->company_id)
            ->whereNotNull('order_id')
            ->whereHas('lines', fn ($query) => $query->where('lot_id', $lot->id))
            ->get();

        $rows = collect();

        foreach ($outputMoves as $move) {
            $components = Move::withoutGlobalScopes()
                ->where('raw_material_order_id', $move->order_id)
                ->where('state', MoveState::DONE)
                ->with(['lines' => fn ($query) => $query->withoutGlobalScopes(), 'product'])
                ->get();

            foreach ($components as $component) {
                foreach ($component->lines as $line) {
                    $rows->push([
                        'order_id'     => $move->order_id,
                        'product'      => $component->product?->name,
                        'lot'          => $line->lot_id
                            ? Lot::withoutGlobalScopes()->whereKey($line->lot_id)->value('name')
                            : $line->lot_name,
                        'quantity'     => (float) $line->qty,
                        'receipt'      => $this->receiptNameForLot($lot->company_id, $line->lot_id),
                    ]);
                }
            }
        }

        return $rows;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function forward(Lot $lot): Collection
    {
        return MoveLine::withoutGlobalScopes()
            ->where('company_id', $lot->company_id)
            ->where('lot_id', $lot->id)
            ->where('state', MoveState::DONE)
            ->whereHas('sourceLocation', function ($query) {
                $query->where('type', LocationType::INTERNAL)->where('is_scrap', false);
            })
            ->whereHas('destinationLocation', function ($query) {
                $query->where('type', '!=', LocationType::INTERNAL)
                    ->orWhere('is_scrap', true);
            })
            ->with(['partner', 'move.operation', 'destinationLocation'])
            ->get()
            ->map(fn (MoveLine $line): array => [
                'customer'  => $line->partner?->name ?? $line->move?->partner?->name,
                'quantity'  => (float) $line->qty,
                'reference' => $line->reference ?? $line->move?->reference,
                'operation' => $line->move?->operation?->name,
                'to'        => $line->destinationLocation?->full_name ?? $line->destinationLocation?->name,
            ]);
    }

    protected function receiptNameForLot(?int $companyId, ?int $lotId): ?string
    {
        if (! $lotId) {
            return null;
        }

        $line = MoveLine::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('lot_id', $lotId)
            ->where('state', MoveState::DONE)
            ->whereHas('sourceLocation', fn ($query) => $query->where('type', LocationType::SUPPLIER))
            ->with('move.operation')
            ->first();

        return $line?->move?->operation?->name ?? $line?->reference;
    }
}
