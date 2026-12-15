<?php

namespace Systems365\Logistics\Filament\Clusters\Operations\Resources\TripResource\Actions;

use Filament\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\RoutePlanner;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Support\SupportServiceProvider;
use Systems365\Support\Traits\PDFHandler;

/**
 * The trip manifest (WP-22, G9): every shipment on the trip with its
 * packages, weight and volume, the loading order, and the stops in route
 * order. Built like the waybill (WP-6). The shared money-document layout
 * (support::pdfs.document) has prices and totals and does not fit.
 *
 * It lists customers and their goods, so it needs the trip's view right and
 * the shipment list right, as the dispatch board does. Shipments and stops
 * are read by the trip's key and company, not the session's, so the
 * manifest is the same whichever company the dispatcher is looking at.
 */
class PrintManifestAction extends Action
{
    use PDFHandler;

    public static function getDefaultName(): ?string
    {
        return 'printManifest';
    }

    public function download(Trip $record): StreamedResponse
    {
        Gate::authorize('view', $record);
        Gate::authorize('viewAny', Shipment::class);

        LogisticsAccess::ensureEnabled((int) $record->company_id);

        $trip = Trip::withoutGlobalScopes()
            ->whereKey($record->getKey())
            ->with([
                'company'   => fn ($query) => $query->with(['partner.state', 'partner.country']),
                'vehicle'   => fn ($query) => $query->withoutGlobalScopes(),
                'trailer'   => fn ($query) => $query->withoutGlobalScopes(),
                'driver'    => fn ($query) => $query->withoutGlobalScopes(),
            ])
            ->firstOrFail();

        $shipments = Shipment::withoutGlobalScopes()
            ->where('company_id', $trip->company_id)
            ->whereNull('logistics_shipments.deleted_at')
            ->join('logistics_trip_shipments', 'logistics_trip_shipments.shipment_id', '=', 'logistics_shipments.id')
            ->where('logistics_trip_shipments.trip_id', $trip->getKey())
            ->orderByRaw('logistics_trip_shipments.loading_sequence IS NULL, logistics_trip_shipments.loading_sequence')
            ->orderBy('logistics_shipments.name')
            ->select('logistics_shipments.*', 'logistics_trip_shipments.loading_sequence')
            ->with([
                'customer' => fn ($query) => $query->withoutGlobalScopes(),
                'lines'    => fn ($query) => $query->withoutGlobalScopes()->with(['packageType' => fn ($type) => $type->withoutGlobalScopes()]),
            ])
            ->get();

        $pdf = $this->generatePDF(view('logistics::pdf.manifest', [
            'trip'      => $trip,
            'shipments' => $shipments,
            'stops'     => app(RoutePlanner::class)->stops($trip),
            'isRtl'     => SupportServiceProvider::isRtl(),
        ])->render());

        return response()->streamDownload(
            function () use ($pdf): void {
                echo $pdf->output();
            },
            static::fileName($trip->name),
            ['Content-Type' => 'application/pdf'],
        );
    }

    /**
     * Trip numbers carry a sequence prefix that may hold slashes, which
     * Symfony refuses in a download name (the waybill's lesson).
     */
    public static function fileName(?string $tripNumber): string
    {
        return 'manifest-'.str_replace(['/', '\\'], '-', (string) $tripNumber).'.pdf';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->label(__('logistics::documents/manifest.action.label'))
            ->icon('heroicon-o-clipboard-document-list')
            ->color('gray')
            ->visible(fn (Trip $record): bool => (Auth::user()?->can('view', $record) ?? false)
                && (Auth::user()?->can('viewAny', Shipment::class) ?? false))
            ->action(fn (Trip $record): StreamedResponse => $this->download($record));
    }
}
