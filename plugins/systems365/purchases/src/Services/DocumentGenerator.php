<?php

namespace Systems365\Purchase\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class DocumentGenerator
{
    public function requestForQuotationPdf($record): string
    {
        return $this->render(
            'Request for Quotation-'.str_replace('/', '_', $record->name).'.pdf',
            'purchases::filament.admin.clusters.orders.orders.actions.print-quotation',
            $record
        );
    }

    public function purchaseOrderPdf($record): string
    {
        return $this->render(
            'Purchase Order-'.str_replace('/', '_', $record->name).'.pdf',
            'purchases::filament.admin.clusters.orders.orders.actions.print-purchase-order',
            $record
        );
    }

    protected function render(string $path, string $view, $record): string
    {
        // Why: always render. The old "skip if it exists" check looked at the
        // default disk while the file lives on the public disk, so it never
        // matched; pointed at the right disk it would mail a vendor the PDF of
        // an order as it was before it was edited (2026-12-03).
        Storage::disk('public')->put($path, Pdf::loadView($view, ['records' => [$record]])->output());

        return $path;
    }
}
