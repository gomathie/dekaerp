<?php

namespace Systems365\Security\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Systems365\Security\Models\Invitation;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;

class UserInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    private Invitation $invitation;

    /**
     * Create a new message instance.
     */
    public function __construct(Invitation $invitation)
    {
        $this->invitation = $invitation;

        // Written in the invitation's language, not the sender's (U145):
        // Laravel renders and sends a mailable inside its own locale.
        $this->locale($invitation->mailLocale());
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('security::mail/user-invitation-mail.user-invitation.subject', [
                'app'     => config('app.name'),
                'company' => $this->companyName(),
            ]),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        // Read scope-free: the mail may be rendered by a queue worker or by staff
        // in another company, where a scoped relation read would return null.
        $inviter = $this->invitation->inviter_id
            ? User::withoutGlobalScopes()->find($this->invitation->inviter_id)
            : null;

        return new Content(
            markdown: 'security::emails.user-invitation',
            with: [
                // One definition, shared with the UI that shows the link when
                // this mail could not be sent, so the two cannot drift apart.
                'acceptUrl'   => $this->invitation->acceptUrl(),
                'companyName' => $this->companyName(),
                'inviterName' => $inviter?->name,
                // In the invitation's language ("18 décembre 2026"), not
                // always English ("Dec 18, 2026", U145).
                'expiresOn'   => now()->addDays(Invitation::ACCEPT_WINDOW_DAYS)->locale($this->invitation->mailLocale())->isoFormat('LL'),
            ]
        );
    }

    /**
     * Read scope-free: the mail may be rendered by a queue worker or by staff
     * in another company, where a scoped read would return null.
     */
    private function companyName(): string
    {
        $company = $this->invitation->default_company_id
            ? Company::withoutGlobalScopes()->find($this->invitation->default_company_id)
            : null;

        return $company?->name ?? config('app.name');
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
