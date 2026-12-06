<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Actions\Print;

use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Services\OperationPrintLines;

class PickingOperationAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'inventories.operations.print.picking-operation';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('inventories::filament/clusters/operations/actions/print/picking-operations.label'))
            ->action(function (Operation $record) {
                $rows = app(OperationPrintLines::class)->rows($record);

                $pdf = Pdf::loadView('inventories::filament.clusters.operations.actions.print-picking-operations', [
                    'records'   => [$record],
                    'printRows' => [$record->getKey() => $rows],
                ]);

                $pdf->setPaper('a4', 'portrait');

                return response()->streamDownload(function () use ($pdf) {
                    echo $pdf->output();
                }, 'Picking Operations-'.str_replace('/', '_', $record->name).'.pdf');
            });
    }
}
