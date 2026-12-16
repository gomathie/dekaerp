<?php

namespace Systems365\Logistics\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Systems365\Logistics\Services\TrackingLinks;
use Systems365\Support\Services\CompanyContext;

/**
 * WP-16: the customer's tracking page. No session and no sign-in (see
 * routes/web.php): the token is the only credential, and it never travels
 * in a path. The landing page reads it from the URL fragment and posts it
 * to status(). Anything that must not be shown answers one plain 404, so a
 * caller learns nothing about why.
 */
class TrackingController
{
    /**
     * Never indexed, never cached by a shared proxy, never framed, and no
     * Referer leaves the page.
     */
    protected const HEADERS = [
        'X-Robots-Tag'           => 'noindex, nofollow, noarchive',
        'Referrer-Policy'        => 'no-referrer',
        'Cache-Control'          => 'no-store, private',
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options'        => 'DENY',
    ];

    public function __construct(protected TrackingLinks $links) {}

    public function landing(): Response
    {
        return response()->view('logistics::tracking.landing', [], 200, self::HEADERS);
    }

    public function status(Request $request): Response
    {
        $resolved = $this->links->resolve($request->input('token'));

        if (! $resolved) {
            abort(404);
        }

        [$link, $shipment] = $resolved;

        $this->links->recordOpen($link);

        // Rendered as the shipment's company: a public request has no session
        // company, and the visitor's own sign-in is never read.
        $html = app(CompanyContext::class)->runFor((int) $shipment->company_id, fn (): string => view('logistics::tracking.status', [
            'tracking' => $this->links->publicView($shipment),
        ])->render());

        return response($html, 200, self::HEADERS);
    }
}
