<?php

namespace Systems365\Logistics\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Mail\ShipmentNoticeMail;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\Shipment;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyMailer;
use Systems365\Support\Services\CompanySms;
use Throwable;

/**
 * WP-16 (§6a G3, D16, §6b O9): tells a shipment's customer when it is on its
 * way, out for delivery, delivered, or could not be delivered, with the
 * expected delivery when known and a tracking link.
 *
 * Every rule is here:
 * - Called only by ShipmentWorkflow::transition(), the one place a state
 *   changes, so every path (panel, dispatch, stop link, API) notifies alike.
 * - Sent after the transaction commits, never from inside it: a rolled-back
 *   change tells nobody, and a mail or SMS failure is reported and never
 *   undoes or stops the shipment.
 * - Per company, off by default (`logistics_company_settings`
 *   notify_customer_email / notify_customer_sms; never the fallback store).
 * - Recipients are the shipment's own customer and delivery contact, read
 *   only through Partner::recipientsForCompany() with the shipment's
 *   company: another company's contact is refused, never mailed.
 * - Email goes through CompanyMailer::deliver() with the shipment's company
 *   (its own server when it has one). SMS only when that company has its
 *   own active provider (D16, as Fleet's booking_sms): never DEKA's MSG91.
 * - Nothing about the customer or the message reaches a log: only the
 *   shipment id and the exception class.
 */
class CustomerNotifications
{
    public const LANG = 'logistics::tracking.notices';

    /**
     * The states a customer hears about, and the notice each one sends.
     * "On its way" is in transit: the goods have left the pickup.
     *
     * @var array<string, string>
     */
    public const NOTICES = [
        'in_transit'       => 'dispatched',
        'out_for_delivery' => 'out-for-delivery',
        'delivered'        => 'delivered',
        'failed_delivery'  => 'failed',
    ];

    public function __construct(protected TrackingLinks $links) {}

    /**
     * Arrange the notice for a state the shipment has just reached. Nothing is
     * sent until the surrounding transaction commits.
     */
    public function queue(Shipment $shipment, ShipmentState $state): void
    {
        $notice = self::NOTICES[$state->value] ?? null;

        if (! $notice || ! $shipment->company_id) {
            return;
        }

        $settings = CompanySetting::forCompany((int) $shipment->company_id);

        if (! $settings->notify_customer_email && ! $settings->notify_customer_sms) {
            return;
        }

        $shipmentId = (int) $shipment->getKey();
        $companyId = (int) $shipment->company_id;

        DB::afterCommit(function () use ($shipmentId, $companyId, $state, $notice): void {
            try {
                $this->send($shipmentId, $companyId, $state, $notice);
            } catch (Throwable $exception) {
                // Never back into the workflow: the shipment has moved on.
                report(new RuntimeException("Shipment {$shipmentId} customer notice failed (".class_basename($exception).').'));
            }
        });
    }

    protected function send(int $shipmentId, int $companyId, ShipmentState $state, string $notice): void
    {
        // Scope-free by key and company: this runs after the request's work,
        // under whoever acted, not necessarily a member of this company.
        $shipment = Shipment::withoutGlobalScopes()
            ->whereKey($shipmentId)
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->first();

        // Moved on within the same transaction (in transit, then out for
        // delivery at once): only the latest state is worth a message.
        if (! $shipment || $shipment->state !== $state) {
            return;
        }

        $settings = CompanySetting::forCompany($companyId);
        $recipients = $this->recipients($shipment);

        $emails = $settings->notify_customer_email
            ? $recipients->pluck('email')->filter()->map(fn ($email): string => mb_strtolower(trim((string) $email)))->unique()->values()
            : collect();

        $phones = $settings->notify_customer_sms && CompanySms::provider($companyId)
            ? $recipients->map(fn (Partner $partner): ?string => $partner->mobile ?: $partner->phone)->filter()->unique()->values()
            : collect();

        if ($emails->isEmpty() && $phones->isEmpty()) {
            return;
        }

        $companyName = (string) Company::withoutGlobalScopes()->whereKey($companyId)->value('name');
        $title = __(self::LANG.'.'.$notice.'.title', ['number' => $shipment->name]);
        $body = $this->body($shipment, $notice, $companyName);
        $trackingUrl = $this->trackingUrl($shipment);

        foreach ($emails as $email) {
            try {
                CompanyMailer::deliver($companyId, fn ($mailer) => $mailer
                    ->to($email)
                    ->send(new ShipmentNoticeMail($title, $body, CompanyMailer::fromAddress($companyId), $companyName ?: (string) config('app.name'), $trackingUrl)));
            } catch (Throwable $exception) {
                report(new RuntimeException("Shipment {$shipmentId} customer email failed (".class_basename($exception).').'));
            }
        }

        $sms = mb_substr($body, 0, 300).($trackingUrl ? ' '.$trackingUrl : '');

        foreach ($phones as $phone) {
            // CompanySms::send() absorbs provider failures and records them.
            app(CompanySms::class)->send($companyId, (string) $phone, $sms);
        }
    }

    /**
     * The customer and, when it is another contact, the delivery address.
     * Refused as a whole when one of them is not this company's or shared.
     *
     * @return Collection<int, Partner>
     */
    protected function recipients(Shipment $shipment): Collection
    {
        $ids = array_values(array_unique(array_filter([
            (int) $shipment->customer_id,
            (int) $shipment->delivery_address_id,
        ])));

        if ($ids === []) {
            return collect();
        }

        try {
            return Partner::recipientsForCompany($ids, (int) $shipment->company_id)->toBase();
        } catch (ValidationException) {
            report(new RuntimeException("Shipment {$shipment->getKey()} has a contact outside its company; no customer notice sent."));

            return collect();
        }
    }

    protected function body(Shipment $shipment, string $notice, string $companyName): string
    {
        $body = __(self::LANG.'.'.$notice.'.body', [
            'number'  => $shipment->name,
            'company' => $companyName,
        ]);

        $eta = $shipment->expected_delivery_at;

        if ($eta && in_array($notice, ['dispatched', 'out-for-delivery'], true)) {
            $body .= ' '.__(self::LANG.'.eta', ['date' => $eta->translatedFormat('j M Y H:i')]);
        }

        return $body;
    }

    /**
     * One link per notice, shared by its email and SMS. Without a link the
     * notice still goes: the message matters more than the page.
     */
    protected function trackingUrl(Shipment $shipment): ?string
    {
        try {
            return $this->links->issue($shipment);
        } catch (Throwable $exception) {
            report(new RuntimeException("Shipment {$shipment->getKey()} tracking link could not be made (".class_basename($exception).').'));

            return null;
        }
    }
}
