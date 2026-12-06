<?php

namespace Systems365\CustomerMessage\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * A customer message by email. Sent at once by the sending step, never
 * queued again. The body is plain text typed by staff and is escaped in
 * the view; nothing typed is rendered as HTML.
 */
class CustomerMessageMail extends Mailable
{
    public function __construct(
        public string $subjectLine,
        public string $body,
        public string $companyName,
        public string $fromAddress,
        public ?string $unsubscribeUrl,
    ) {}

    public function envelope(): Envelope
    {
        // From is the company's own address only on its own mail server; the
        // relay rejects any other (CompanyMailer::fromAddress).
        return new Envelope(
            from: new Address($this->fromAddress, $this->companyName),
            subject: $this->subjectLine,
        );
    }

    public function headers(): Headers
    {
        // Lets mail apps show their own "Unsubscribe" button.
        return new Headers(text: array_filter([
            'List-Unsubscribe' => $this->unsubscribeUrl ? '<'.$this->unsubscribeUrl.'>' : null,
        ]));
    }

    public function content(): Content
    {
        return new Content(view: 'customer-messages::mail.message');
    }
}
