<?php

namespace Systems365\Barcode\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Component;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\OperationType;

class Dashboard extends Component
{
    public function render(): View
    {
        return view('barcode::livewire.dashboard', [
            'operationTypes' => $this->operationTypes(),
        ])->layout('barcode::layouts.app', [
            'title' => __('barcode::app.title'),
        ]);
    }

    private function operationTypes(): Collection
    {
        return OperationType::query()
            ->with('warehouse:id,name')
            ->select('inventories_operation_types.*')
            ->selectSub(
                Operation::query()
                    ->selectRaw('count(*)')
                    ->whereColumn('inventories_operations.operation_type_id', 'inventories_operation_types.id')
                    ->whereNotIn('state', [
                        OperationState::DRAFT->value,
                        OperationState::DONE->value,
                        OperationState::CANCELED->value,
                    ]),
                'waiting_count'
            )
            ->orderBy('sort')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (OperationType $operationType): string => $operationType->name.'|'.$operationType->type?->value.'|'.$operationType->warehouse_id)
            ->map(function (Collection $operationTypes) {
                $primaryOperationType = $operationTypes->first();
                $primaryOperationType->waiting_count = $operationTypes->sum('waiting_count');

                return $primaryOperationType;
            })
            ->values();
    }
}
