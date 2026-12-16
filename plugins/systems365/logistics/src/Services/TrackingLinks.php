<?php

namespace Systems365\Logistics\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Systems365\Logistics\Enums\ShipmentEventType;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\ShipmentEvent;
use Systems365\Logistics\Models\TrackingLink;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Support\Models\Company;

/**
 * WP-16 (§6a G3, §6b O9): the customer's tracking page for one shipment.
 *
 * Every rule of the link is here, and nowhere else:
 * - The token is 64 random characters, returned once, stored only as a
 *   SHA-256 hash and compared only as a hash.
 * - The address carries the token in its fragment (`/logistics/track#...`),
 *   never in a path: the platform keeps request paths in its logs for months
 *   (WP-5b §0b). The page posts the fragment to the status route in the body.
 * - A link expires after `logistics.tracking.days` (30). Anything that must
 *   not be shown - unknown, expired or revoked link, a deleted shipment, a
 *   company that switched Logistics off - gets one answer, so a caller
 *   learns nothing about which.
 * - The page shows the state, the expected delivery and the customer-facing
 *   milestones only. Never notes, charges, cargo, addresses, people, the
 *   confidential description or anything a dispatcher typed: a forwarded
 *   link is read by whoever receives it.
 */
class TrackingLinks
{
    protected const TOKEN_LENGTH = 64;

    /**
     * The shape a token must have before anything is looked up: a guess of
     * another shape costs no query.
     */
    public const TOKEN_PATTERN = '[A-Za-z0-9]{64}';

    /**
     * Milestones a customer may see. Holds, positions, assignments, POD and
     * invoicing are the company's own business.
     *
     * @var array<int, ShipmentEventType>
     */
    public const PUBLIC_EVENTS = [
        ShipmentEventType::CONFIRMED,
        ShipmentEventType::PICKED_UP,
        ShipmentEventType::IN_TRANSIT,
        ShipmentEventType::OUT_FOR_DELIVERY,
        ShipmentEventType::DELIVERED,
        ShipmentEventType::DELIVERY_FAILED,
        ShipmentEventType::DELIVERY_RETRIED,
        ShipmentEventType::RETURNED,
        ShipmentEventType::CANCELLED,
    ];

    /**
     * Who may hand a customer a tracking link: whoever may change that
     * shipment (update permission, Logistics on for its company). Checked
     * here because Gate::before lets a Super Admin skip policies and a
     * Livewire call can be forged.
     */
    public static function mayShare(?object $user, Shipment $shipment): bool
    {
        return $user !== null
            && LogisticsAccess::enabledFor((int) $shipment->company_id)
            && Gate::forUser($user)->allows('update', $shipment);
    }

    /**
     * A link for a person in the panel to copy (WhatsApp, a phone call).
     */
    public function share(Shipment $shipment): string
    {
        // Re-read under the company scope, as everywhere else: an id from the
        // browser is only a pointer.
        $shipment = Shipment::query()->whereKey($shipment->getKey())->firstOrFail();

        LogisticsAccess::ensureEnabled((int) $shipment->company_id);
        Gate::authorize('update', $shipment);

        return $this->issue($shipment);
    }

    /**
     * Make a link and return its address. Only for share() above and for
     * CustomerNotifications, which runs after a state change the workflow
     * has already authorised. The address is returned here and nowhere else:
     * it is not stored, logged or recoverable.
     */
    public function issue(Shipment $shipment): string
    {
        $token = Str::random(self::TOKEN_LENGTH);

        $link = new TrackingLink;
        // company_id comes from the shipment (InheritsParentCompany), never
        // from the session.
        $link->forceFill([
            'shipment_id'   => $shipment->getKey(),
            'company_id'    => $shipment->company_id,
            'token_hash'    => static::hash($token),
            'expires_at'    => now()->addDays(max(1, (int) config('logistics.tracking.days', 30))),
            'created_by_id' => Auth::id(),
        ])->save();

        return static::url($token);
    }

    public static function url(string $token): string
    {
        return route('logistics.tracking.landing').'#'.$token;
    }

    /**
     * Disable every link of the shipment that still works.
     */
    public function revokeAll(Shipment $shipment): int
    {
        $shipment = Shipment::query()->whereKey($shipment->getKey())->firstOrFail();

        LogisticsAccess::ensureEnabled((int) $shipment->company_id);
        Gate::authorize('update', $shipment);

        return TrackingLink::withoutGlobalScopes()
            ->where('shipment_id', $shipment->getKey())
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->update(['revoked_at' => now(), 'updated_at' => now()]);
    }

    /**
     * The link and its shipment for a token, or null for anything that must
     * not be shown. Read past the scopes because a public request has no
     * session company; only the row matching the hash is reachable.
     *
     * @return array{0: TrackingLink, 1: Shipment}|null
     */
    public function resolve(?string $token): ?array
    {
        if (! is_string($token) || ! preg_match('/\A'.self::TOKEN_PATTERN.'\z/', $token)) {
            return null;
        }

        $link = TrackingLink::withoutGlobalScopes()
            ->where('token_hash', static::hash($token))
            ->first();

        if (! $link?->isUsable()) {
            return null;
        }

        // withoutGlobalScopes() lifts soft deletes too: a deleted shipment
        // must stop answering.
        $shipment = Shipment::withoutGlobalScopes()
            ->whereKey($link->shipment_id)
            ->whereNull('deleted_at')
            ->first();

        if (! $shipment instanceof Shipment
            || (int) $shipment->company_id !== (int) $link->company_id
            || ! LogisticsAccess::enabledFor((int) $shipment->company_id)) {
            return null;
        }

        return [$link, $shipment];
    }

    /**
     * Count an opening. A query update, not a model save: there is no user,
     * and the read-only guard must not turn a customer's visit into an error
     * (the same exception as invoice share-link opens).
     */
    public function recordOpen(TrackingLink $link): void
    {
        TrackingLink::withoutGlobalScopes()
            ->whereKey($link->getKey())
            ->update([
                'opened_count'   => DB::raw('opened_count + 1'),
                'last_opened_at' => now(),
            ]);
    }

    /**
     * Everything the public page shows, and nothing else. Built here so the
     * view cannot reach a relation by accident.
     *
     * @return array{company: string, number: string, reference: ?string, state: ShipmentState, eta: mixed, delivered_at: mixed, milestones: array<int, array{label: string, at: mixed}>}
     */
    public function publicView(Shipment $shipment): array
    {
        $milestones = ShipmentEvent::withoutGlobalScopes()
            ->where('shipment_id', $shipment->getKey())
            ->where('company_id', $shipment->company_id)
            ->whereIn('type', array_map(fn (ShipmentEventType $type): string => $type->value, self::PUBLIC_EVENTS))
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get(['type', 'occurred_at'])
            ->map(fn (ShipmentEvent $event): array => [
                'label' => $event->type->getLabel(),
                'at'    => $event->occurred_at,
            ])
            ->all();

        $finished = in_array($shipment->state, [ShipmentState::DELIVERED, ShipmentState::RETURNED, ShipmentState::CANCELLED], true);

        return [
            'company'      => (string) Company::withoutGlobalScopes()->whereKey($shipment->company_id)->value('name'),
            'number'       => (string) $shipment->name,
            'reference'    => $shipment->customer_reference,
            'state'        => $shipment->state,
            'eta'          => $finished ? null : $shipment->expected_delivery_at,
            'delivered_at' => $shipment->state === ShipmentState::DELIVERED ? $shipment->actual_delivery_at : null,
            'milestones'   => $milestones,
        ];
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
