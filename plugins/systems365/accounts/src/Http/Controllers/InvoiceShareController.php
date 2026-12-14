<?php

namespace Systems365\Account\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Systems365\Account\Filament\Resources\InvoiceResource\Actions\PreviewAction;
use Systems365\Account\Models\InvoiceShareLink;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\InvoiceShareLinks;
use Systems365\Account\Support\MoveDocument;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Traits\PDFHandler;

/**
 * IZ-8 (invoice parity plan): the public page of a shared invoice and its PDF.
 *
 * No session and no sign-in (see routes/web.php): the token is the only
 * credential. Anything that must not be shown answers a plain 404, the same
 * for an unknown, expired, disabled or cancelled link, so a caller learns
 * nothing about which. The invoice is rendered with its own company forced
 * as the context, because a public request has no session company and the
 * document reads company-scoped relations.
 */
class InvoiceShareController
{
    use PDFHandler;

    /**
     * Never indexed, never cached by a shared proxy, and the token never
     * leaves in a Referer header when the PDF or the company logo loads.
     */
    protected const HEADERS = [
        'X-Robots-Tag'    => 'noindex, nofollow, noarchive',
        'Referrer-Policy' => 'no-referrer',
        'Cache-Control'   => 'no-store, private',
    ];

    public function __construct(protected InvoiceShareLinks $links) {}

    public function show(string $token): Response
    {
        [$link, $move] = $this->resolveOrFail($token);

        $this->links->recordOpen($link);

        $html = $this->render($move, [
            'view' => 'accounts::invoice.share-bar',
            'data' => [
                'pdfUrl'    => route('accounts.invoice-share.pdf', ['token' => $token]),
                'expiresAt' => $link->expires_at,
            ],
        ]);

        return response($html, 200, self::HEADERS);
    }

    public function pdf(string $token): Response
    {
        [, $move] = $this->resolveOrFail($token);

        $output = $this->generatePDF($this->render($move))->output();
        $fileName = Str::slug(PreviewAction::fileName($move)).'.pdf';

        return response($output, 200, [
            ...self::HEADERS,
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }

    /**
     * @return array{0: InvoiceShareLink, 1: Move}
     */
    protected function resolveOrFail(string $token): array
    {
        return $this->links->resolve($token) ?? abort(404);
    }

    /**
     * @param  array{view: string, data: array<string, mixed>}|null  $webBar
     */
    protected function render(Move $move, ?array $webBar = null): string
    {
        return app(CompanyContext::class)->runFor((int) $move->company_id, fn (): string => view('support::pdfs.document', [
            'document' => MoveDocument::data($move),
            'webBar'   => $webBar,
        ])->render());
    }
}
