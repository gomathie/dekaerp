<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource\Actions\ShareTrackingLinkAction;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\TrackingLink;
use Systems365\Logistics\Services\TrackingLinks;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Services\CompanyContext;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

beforeEach(function () {
    LogisticsHelper::install();
});

/**
 * A shipment with notes that must never reach the public page, and a link to
 * it issued by someone allowed to share it.
 *
 * @return array{0: Shipment, 1: string, 2: string}
 */
function trackedShipment($company): array
{
    $shipment = CompanyHelper::asNobody(fn () => LogisticsHelper::shipment($company, [
        'state'                    => ShipmentState::IN_TRANSIT,
        'customer_reference'       => 'PO-7781',
        'instructions'             => 'Gate code 4411, ask for Kofi',
        'is_confidential'          => true,
        'confidential_description' => 'Payroll cash envelopes',
    ]));

    CompanyHelper::actingAsCompanyUser($company, ['view_any_logistics_shipment', 'view_logistics_shipment', 'update_logistics_shipment']);

    $url = app(TrackingLinks::class)->share($shipment);

    return [$shipment, (string) parse_url($url, PHP_URL_FRAGMENT), $url];
}

/**
 * A customer's phone: no login, no session company.
 */
function asTrackingGuest(): void
{
    Auth::guard('web')->logout();
    Auth::guard('web')->forgetUser();
    Auth::shouldUse('web');

    session()->flush();
    app()->forgetInstance(CompanyContext::class);
}

it('puts the token in the address fragment and stores only its hash (WP-16, §0b)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    [, $token, $url] = trackedShipment($company);

    expect($url)->toStartWith(route('logistics.tracking.landing').'#')
        ->and(parse_url($url, PHP_URL_PATH))->not->toContain($token)
        ->and($token)->toMatch('/\A[A-Za-z0-9]{64}\z/');

    $link = TrackingLink::withoutGlobalScopes()->sole();

    expect($link->token_hash)->toBe(hash('sha256', $token))
        ->and((int) $link->company_id)->toBe($company->id)
        ->and($link->expires_at->isFuture())->toBeTrue();
});

it('opens the landing page with no login, no index and no referrer (WP-16)', function () {
    asTrackingGuest();

    $this->get(route('logistics.tracking.landing'))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertCookieMissing(config('session.cookie'));
});

it('shows the shipment and its progress, never its notes or confidential contents (WP-16)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    [$shipment, $token] = trackedShipment($company);

    asTrackingGuest();

    $this->post(route('logistics.tracking.status'), ['token' => $token])
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
        ->assertSee($shipment->name)
        ->assertSee('PO-7781')
        ->assertSee(ShipmentState::IN_TRANSIT->getLabel())
        ->assertDontSee('Gate code 4411')
        ->assertDontSee('Payroll cash envelopes');

    $link = TrackingLink::withoutGlobalScopes()->sole();

    expect($link->opened_count)->toBe(1)
        ->and($link->last_opened_at)->not->toBeNull()
        ->and(Auth::guard('web')->check())->toBeFalse();
});

it('gives the same 404 for a malformed, unknown, expired or revoked link (WP-16)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    [$shipment, $token] = trackedShipment($company);
    $link = TrackingLink::withoutGlobalScopes()->sole();

    asTrackingGuest();

    $status = route('logistics.tracking.status');

    $this->post($status, ['token' => 'short'])->assertNotFound();
    $this->post($status)->assertNotFound();
    $this->post($status, ['token' => str_repeat('a', 64)])->assertNotFound();

    $link->forceFill(['expires_at' => now()->subMinute()])->save();
    $this->post($status, ['token' => $token])->assertNotFound()->assertDontSee($shipment->name);

    $link->forceFill(['expires_at' => now()->addDay(), 'revoked_at' => now()])->save();
    $this->post($status, ['token' => $token])->assertNotFound()->assertDontSee($company->name);
});

it('stops answering once the shipment is deleted or its company turns Logistics off (WP-16)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    [$shipment, $token] = trackedShipment($company);
    $status = route('logistics.tracking.status');

    Shipment::withoutGlobalScopes()->whereKey($shipment->id)->update(['deleted_at' => now()]);
    asTrackingGuest();
    $this->post($status, ['token' => $token])->assertNotFound();

    Shipment::withoutGlobalScopes()->whereKey($shipment->id)->update(['deleted_at' => null]);
    $this->post($status, ['token' => $token])->assertOk();

    LogisticsHelper::disable($company);
    asTrackingGuest();
    $this->post($status, ['token' => $token])->assertNotFound();
});

it('limits how often one link can be read (WP-16)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    config(['logistics.tracking.per_token_per_minute' => 2]);

    [, $token] = trackedShipment($company);

    asTrackingGuest();

    $status = route('logistics.tracking.status');

    $this->post($status, ['token' => $token])->assertOk();
    $this->post($status, ['token' => $token])->assertOk();
    $this->post($status, ['token' => $token])->assertStatus(429);
});

it('refuses to share a link without permission to change the shipment (WP-16)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    $shipment = CompanyHelper::asNobody(fn () => LogisticsHelper::shipment($company));

    $viewer = CompanyHelper::actingAsCompanyUser($company, ['view_any_logistics_shipment', 'view_logistics_shipment']);

    expect(TrackingLinks::mayShare($viewer, $shipment))->toBeFalse();

    expect(fn () => app(TrackingLinks::class)->share($shipment))->toThrow(AuthorizationException::class);
    expect(TrackingLink::withoutGlobalScopes()->count())->toBe(0);
});

it('opens WhatsApp with the tracking link and the customer\'s own number (user, 2026-12-24)', function () {
    $company = LogisticsHelper::enable(LogisticsHelper::company());
    $shipment = CompanyHelper::asNobody(fn () => LogisticsHelper::shipment($company));
    Partner::withoutGlobalScopes()->whereKey($shipment->customer_id)->update(['mobile' => '+260 97 1234567']);

    $whatsApp = ShareTrackingLinkAction::whatsAppUrl($shipment, 'https://example.test/track#abc');

    expect($whatsApp)->toStartWith('https://wa.me/260971234567?text=')
        ->and(rawurldecode($whatsApp))->toContain('https://example.test/track#abc');
});
