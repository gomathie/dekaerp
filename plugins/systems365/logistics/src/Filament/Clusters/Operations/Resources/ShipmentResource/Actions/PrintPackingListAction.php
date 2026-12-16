<?php

namespace Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource\Actions;

use Filament\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Support\SupportServiceProvider;
use Systems365\Support\Traits\PDFHandler;

/**
 * The packing list (WP-20, G7): every package of the shipment with its size
 * and weight, beside the waybill (WP-6) and on the same letterhead. It uses
 * no number of its own, so printing it consumes nothing.
 */
class PrintPackingListAction extends Action
{
    use PDFHandler;

    public static function getDefaultName(): ?string
    {
        return 'printPackingList';
    }

    public function download(Shipment $record): StreamedResponse
    {
        // Same two checks as the waybill: the record, and the shipment
        // company's switch (Gate::before lets a Super Admin skip the policy).
        Gate::authorize('view', $record);

        LogisticsAccess::ensureEnabled((int) $record->company_id);

        $record->load([
            'company.partner.state',
            'company.partner.country',
            'customer',
            'pickupAddress',
            'deliveryAddress.state',
            'deliveryAddress.country',
            'lines.packageType',
        ]);

        $pdf = $this->generatePDF(view('logistics::pdf.packing-list', [
            'record' => $record,
            'isRtl'  => SupportServiceProvider::isRtl(),
        ])->render());

        return response()->streamDownload(
            function () use ($pdf): void {
                echo $pdf->output();
            },
            static::fileName($record->name),
            ['Content-Type' => 'application/pdf'],
        );
    }

    /**
     * Shipment numbers may hold slashes, which Symfony refuses in a
     * download name (see PrintWaybillAction::fileName()).
     */
    public static function fileName(?string $shipmentNumber): string
    {
        return 'packing-list-'.str_replace(['/', '\\'], '-', (string) $shipmentNumber).'.pdf';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('logistics::parcels.packing-list.action'))
            ->icon('heroicon-o-clipboard-document-list')
            ->color('gray')
            ->visible(fn (Shipment $record): bool => Auth::user()?->can('view', $record) ?? false)
            ->action(fn (Shipment $record): StreamedResponse => $this->download($record));
    }
}
