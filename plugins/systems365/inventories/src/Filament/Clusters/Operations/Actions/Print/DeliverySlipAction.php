<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Actions\Print;

use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Services\OperationPrintLines;

class DeliverySlipAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'inventories.operations.print.delivery-slip';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('inventories::filament/clusters/operations/actions/print/delivery-slip.label'))
            ->action(function (Operation $record) {
                $rows = app(OperationPrintLines::class)->rows($record);

                $pdf = Pdf::loadView('inventories::filament.clusters.operations.actions.print-delivery-slip', [
                    'records'   => [$record],
                    'printRows' => [$record->getKey() => $rows],
                ]);

                $pdf->setPaper('a4', 'portrait');

                return response()->streamDownload(function () use ($pdf) {
                    echo $pdf->output();
                }, 'Delivery Slip-'.str_replace('/', '_', $record->name).'.pdf');
            });
    }
}
