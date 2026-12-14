<?php

namespace Systems365\Fleet\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The email copy of a vehicle booking notice (Fleet plan B5, VB7: email and
 * in-app). Everything in the body comes from people's own text (names,
 * registration numbers), so it is escaped here; nothing is rendered raw.
 */
class BookingNoticeMail extends Mailable
{
    public function __construct(
        public string $title,
        public string $body,
        public string $fromAddress,
        public ?string $url,
    ) {}

    public function envelope(): Envelope
    {
        // The company's own address only on its own mail server; the relay
        // rejects any other (CompanyMailer::fromAddress).
        return new Envelope(
            from: new Address($this->fromAddress, (string) config('app.name')),
            subject: $this->title,
        );
    }

    public function content(): Content
    {
        $link = $this->url
            ? '<p><a href="'.e($this->url).'">'.e(__('fleet::bookings.mail.open')).'</a></p>'
            : '';

        return new Content(htmlString: '<p><strong>'.e($this->title).'</strong></p><p>'.e($this->body).'</p>'.$link);
    }
}
