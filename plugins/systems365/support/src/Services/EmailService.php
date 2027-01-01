<?php

namespace Systems365\Support\Services;

use Exception;
use Illuminate\Support\Facades\Auth;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\EmailLog;

class EmailService
{
    /**
     * `$companyId` is the record's company (D16): it chooses the company's
     * own mail server, when it has an active one, and its From address.
     * Without it the session's company is used, as before.
     *
     * `$cc` is one address copied on this message (an invoice's "Copy me").
     * Callers pass only the signed-in sender's own address.
     */
    public function send(string $view, string $mailClass, array $payload, array $attachments = [], ?int $companyId = null, ?string $cc = null)
    {
        try {
            $author = Auth::user();
            $companyId ??= current_company_id();

            // The envelope From has to be an address the relay is allowed to
            // send as. Sending as the acting user was rejected with
            // "550-From header sender domain not verified" for every address the
            // provider had not verified - which is every tenant's - and would
            // fail the recipient's DMARC check even where the relay accepted it
            // (Sentry 158147606). The author is still named in the message and
            // stays reachable as the reply-to.
            $payload['from'] = [
                'address'  => CompanyMailer::fromAddress($companyId),
                'name'     => $author?->name ?? config('mail.from.name'),
                'reply_to' => $author?->email,
            ];

            $company = $companyId ? Company::withoutGlobalScopes()->find($companyId) : null;

            if ($company) {
                $payload['from']['company'] = $company->toArray();
            }

            CompanyMailer::deliver($companyId, fn ($mailer) => $mailer
                ->to($payload['to']['address'], '"'.addslashes($payload['to']['name']).'"')
                ->when(filled($cc), fn ($pending) => $pending->cc($cc))
                ->send((new $mailClass($view, $payload))->withAttachments($attachments)));

            $this->logEmail($payload['to']['address'], $payload['to']['name'], $payload['subject'], 'sent');

            return true;
        } catch (Exception $e) {
            $this->logEmail($payload['to']['address'] ?? null, $payload['to']['name'] ?? null, $payload['subject'] ?? null, 'failed', $e->getMessage());

            throw $e;
        }
    }

    /**
     * UF-053c (upstream #1990): typed `string`, a send with no address or name
     * raised a TypeError here, inside the catch, and that TypeError replaced the
     * real mail error. Missing values are logged as empty instead.
     */
    protected function logEmail(?string $recipientEmail, ?string $recipientName, ?string $subject, string $status, ?string $errorMessage = null)
    {
        EmailLog::create([
            'recipient_email' => (string) $recipientEmail,
            'recipient_name'  => (string) $recipientName,
            'subject'         => (string) $subject,
            'status'          => $status,
            'error_message'   => $errorMessage,
            'sent_at'         => now(),
        ]);
    }
}
