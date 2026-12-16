<?php

namespace Systems365\Logistics\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * A customer's shipment notice by email (WP-16). The shipment number, the
 * reference and the company name are people's own text, so everything is
 * escaped here; nothing is rendered raw.
 */
class ShipmentNoticeMail extends Mailable
{
    public function __construct(
        public string $title,
        public string $body,
        public string $fromAddress,
        public string $fromName,
        public ?string $trackingUrl,
    ) {}

    public function envelope(): Envelope
    {
        // The company's own address only on its own mail server; the relay
        // rejects any other (CompanyMailer::fromAddress, D16).
        return new Envelope(
            from: new Address($this->fromAddress, $this->fromName),
            subject: $this->title,
        );
    }

    public function content(): Content
    {
        $link = $this->trackingUrl
            ? '<p><a href="'.e($this->trackingUrl).'">'.e(__('logistics::tracking.mail.track')).'</a></p>'
            : '';

        return new Content(htmlString: '<p><strong>'.e($this->title).'</strong></p><p>'.e($this->body).'</p>'.$link);
    }
}
