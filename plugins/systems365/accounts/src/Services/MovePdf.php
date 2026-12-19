<?php

namespace Systems365\Account\Services;

use Illuminate\Support\Str;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\PreviewAction;
use Systems365\Account\Models\Move;
use Systems365\Account\Support\MoveDocument;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Traits\PDFHandler;

/**
 * The printed invoice outside the admin screens: the shared link (IZ-8) and
 * the mobile app (2026-12-19). One renderer, so a customer, the app and the
 * web Print button all see the same `support::pdfs.document`.
 *
 * Rendered with the document's own company forced as the context: a public
 * request has no session company, and the document reads company-scoped
 * relations. Who may see the document is the caller's check.
 */
class MovePdf
{
    use PDFHandler;

    /**
     * @param  array{view: string, data: array<string, mixed>}|null  $webBar
     */
    public function html(Move $move, ?array $webBar = null): string
    {
        return app(CompanyContext::class)->runFor((int) $move->company_id, fn (): string => view('support::pdfs.document', [
            'document' => MoveDocument::data($move),
            'webBar'   => $webBar,
        ])->render());
    }

    public function output(Move $move): string
    {
        return $this->generatePDF($this->html($move))->output();
    }

    public function fileName(Move $move): string
    {
        return Str::slug(PreviewAction::fileName($move)).'.pdf';
    }
}
