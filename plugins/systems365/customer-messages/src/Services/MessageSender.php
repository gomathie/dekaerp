<?php

namespace Systems365\CustomerMessage\Services;

use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Systems365\CustomerMessage\Enums\Channel;
use Systems365\CustomerMessage\Enums\MessageStatus;
use Systems365\CustomerMessage\Enums\RecipientStatus;
use Systems365\CustomerMessage\Jobs\SendMessageStep;
use Systems365\CustomerMessage\Mail\CustomerMessageMail;
use Systems365\CustomerMessage\Models\CompanySetting;
use Systems365\CustomerMessage\Models\Message;
use Systems365\CustomerMessage\Models\Recipient;
use Systems365\CustomerMessage\Support\CustomerMessageAccess;
use Systems365\CustomerMessage\Support\PhoneNumbers;
use Systems365\Partner\Models\Partner;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyMailer;
use Systems365\Support\Services\CompanySms;
use Throwable;

/**
 * Moves a message from draft to sent. The only writer of status, counts and
 * recipient rows.
 *
 * Every rule is repeated here, whoever acts: a super-admin Gate::before skips
 * the policy, and the sending job has no user at all.
 */
class MessageSender
{
    public const LANG = 'customer-messages::messages';

    /** One step stops after this many seconds; the next step is queued. */
    public const STEP_SECONDS = 40;

    /** A message still sending with no progress for this long is restarted. */
    public const STALLED_MINUTES = 5;

    public function __construct(
        protected MessageAudience $audience,
        protected OptOuts $optOuts,
    ) {}

    /**
     * Send now (`$sendAt` null) or at a set time.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function schedule(Message $message, ?CarbonInterface $sendAt, ?User $actor): Message
    {
        $this->authorize($actor, $message, 'send');

        if (! $message->status->isEditable()) {
            throw ValidationException::withMessages(['status' => __(self::LANG.'.errors.already-sent')]);
        }

        $this->assertSendable($message);

        if ($sendAt !== null && $sendAt->isPast()) {
            $sendAt = null;
        }

        if ($sendAt !== null && $sendAt->gt(now()->addYear())) {
            throw ValidationException::withMessages(['send_at' => __(self::LANG.'.errors.too-far')]);
        }

        $message->forceFill([
            'status'          => MessageStatus::Scheduled,
            'send_at'         => $sendAt ?? now(),
            'scheduled_by_id' => $actor?->getKey(),
        ])->save();

        if ($sendAt === null) {
            // After commit: a job picked up before the row is visible would
            // find nothing to send.
            DB::afterCommit(fn () => $this->start($message->getKey()));
        }

        return $message;
    }

    /**
     * A scheduled message goes back to draft. Refused once it has started.
     */
    public function cancel(Message $message, ?User $actor): void
    {
        $this->authorize($actor, $message, 'send');

        $changed = Message::withoutGlobalScopes()
            ->whereKey($message->getKey())
            ->where('status', MessageStatus::Scheduled->value)
            ->update(['status' => MessageStatus::Draft->value, 'updated_at' => now()]);

        if ($changed === 0) {
            throw ValidationException::withMessages(['status' => __(self::LANG.'.errors.already-sent')]);
        }

        $message->refresh();
    }

    /**
     * Send the message to the person preparing it, to see how it reads.
     *
     * @return array{sms: bool|null, email: bool|null}
     */
    public function sendTest(Message $message, ?User $actor, ?string $phone): array
    {
        $this->authorize($actor, $message, 'send');
        $this->assertSendable($message, needsCustomers: false);

        // Each test is a real SMS paid for by the company.
        $key = 'customer-messages-test:'.$actor->getKey();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['test' => __(self::LANG.'.errors.too-many-tests')]);
        }

        RateLimiter::hit($key, 600);

        $company = $this->company($message);
        $result = ['sms' => null, 'email' => null];

        if ($message->send_sms) {
            $number = PhoneNumbers::international($phone, $company->country?->phone_code);

            if ($number === null) {
                throw ValidationException::withMessages(['phone' => __(self::LANG.'.errors.test-phone')]);
            }

            $result['sms'] = app(CompanySms::class)->send(
                $company->getKey(),
                $number,
                $this->smsText($message, (string) $actor->name, $company),
            );
        }

        if ($message->send_email && filled($actor->email)) {
            $result['email'] = $this->mail($message, $company, (string) $actor->email, (string) $actor->name, null);
        }

        return $result;
    }

    /**
     * Start every scheduled message that is due, and restart any that
     * stopped half way (a worker restart, a deploy). Run every minute.
     */
    public function startDue(): int
    {
        $due = $this->dueMessages()->pluck('id');

        foreach ($due as $id) {
            $this->start((int) $id);
        }

        $stalled = $this->stalledMessages()->pluck('id');

        foreach ($stalled as $id) {
            SendMessageStep::dispatch((int) $id);
        }

        return $due->count() + $stalled->count();
    }

    /**
     * Whether startDue() would do anything (see ScheduledWork).
     */
    public function hasDue(): bool
    {
        return $this->dueMessages()->exists() || $this->stalledMessages()->exists();
    }

    /**
     * @return Builder<Message>
     */
    protected function dueMessages(): Builder
    {
        return Message::withoutGlobalScopes()
            ->where('status', MessageStatus::Scheduled->value)
            ->where('send_at', '<=', now());
    }

    /**
     * @return Builder<Message>
     */
    protected function stalledMessages(): Builder
    {
        return Message::withoutGlobalScopes()
            ->where('status', MessageStatus::Sending->value)
            ->where('updated_at', '<', now()->subMinutes(self::STALLED_MINUTES));
    }

    /**
     * Scheduled to sending happens once: the update is conditional, so a
     * second caller (the minute command and "Send now" together) changes
     * nothing and queues nothing.
     *
     * Status and counts are written with query updates, not model saves:
     * the job has no user, and the read-only guard refuses every no-user
     * model write into a company whose trial ended. A message the company
     * scheduled before then is still delivered.
     */
    public function start(int $messageId): bool
    {
        $started = Message::withoutGlobalScopes()
            ->whereKey($messageId)
            ->where('status', MessageStatus::Scheduled->value)
            ->where('send_at', '<=', now())
            ->update([
                'status'     => MessageStatus::Sending->value,
                'started_at' => now(),
                'updated_at' => now(),
            ]);

        if ($started === 0) {
            return false;
        }

        SendMessageStep::dispatch($messageId);

        return true;
    }

    /**
     * One bounded step: build the recipient list once, then send to as many
     * as fit in STEP_SECONDS, then queue the next step or finish.
     */
    public function runStep(int $messageId): void
    {
        $message = Message::withoutGlobalScopes()->find($messageId);

        if (! $message || $message->status !== MessageStatus::Sending) {
            return;
        }

        // Every company has messages (user, 2026-12-07), so this stops only
        // a message with no company: there is no customer list to read.
        // Superseded 2026-12-07: it also held a message whose company had
        // switched messages off after scheduling; that switch is gone.
        if (! CustomerMessageAccess::enabledFor((int) $message->company_id)) {
            return;
        }

        $company = $this->company($message);

        if (! Recipient::query()->where('message_id', $messageId)->exists()) {
            $this->buildRecipients($message, $company);
        }

        $deadline = microtime(true) + self::STEP_SECONDS;

        while (microtime(true) < $deadline) {
            if (! $this->sendNext($message, $company)) {
                break;
            }
        }

        Message::withoutGlobalScopes()->whereKey($messageId)->update(['updated_at' => now()]);

        if (Recipient::query()->where('message_id', $messageId)->where('status', RecipientStatus::Pending->value)->exists()) {
            SendMessageStep::dispatch($messageId);

            return;
        }

        $this->finish($messageId);
    }

    /**
     * The message as the customer reads it. Placeholders only: the body is
     * never evaluated.
     */
    public function render(string $body, string $customerName, string $companyName): string
    {
        return strtr($body, [
            '{name}'    => $customerName,
            '{company}' => $companyName,
        ]);
    }

    public function smsText(Message $message, string $customerName, Company $company): string
    {
        $text = $this->render((string) $message->body, $customerName, (string) $company->name);
        $footer = trim((string) CompanySetting::forCompany((int) $company->getKey())->sms_footer);

        return $footer === '' ? $text : $text."\n".$footer;
    }

    /**
     * Characters and parts of an SMS. Plain GSM text fits 160 characters in
     * one part and 153 per part after that; any other character (an emoji,
     * some accents) drops that to 70 and 67.
     *
     * @return array{characters: int, parts: int}
     */
    public static function smsSize(string $text): array
    {
        $gsm = '@£$¥èéùìòÇ'."\n".'Øø'."\r".'ÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&\'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà^{}\\[~]|€';
        $characters = mb_strlen($text);
        $plain = true;

        foreach (mb_str_split($text) as $character) {
            if (mb_strpos($gsm, $character) === false) {
                $plain = false;

                break;
            }
        }

        [$single, $multi] = $plain ? [160, 153] : [70, 67];

        return [
            'characters' => $characters,
            'parts'      => $characters === 0 ? 0 : ($characters <= $single ? 1 : (int) ceil($characters / $multi)),
        ];
    }

    /**
     * @throws ValidationException
     */
    public function assertSendable(Message $message, bool $needsCustomers = true): void
    {
        $errors = [];

        if (! $message->send_sms && ! $message->send_email) {
            $errors['send_sms'] = __(self::LANG.'.errors.no-channel');
        }

        if (blank($message->body)) {
            $errors['body'] = __(self::LANG.'.errors.no-body');
        }

        if ($message->send_email && blank($message->subject)) {
            $errors['subject'] = __(self::LANG.'.errors.no-subject');
        }

        // Bulk SMS goes only through the company's own provider (HiTrace:
        // mNotify), never DEKA's MSG91 fallback, which is for DEKA's own
        // payment notices.
        if ($message->send_sms && ! CompanySms::provider((int) $message->company_id)) {
            $errors['send_sms'] = __(self::LANG.'.errors.no-sms-provider');
        }

        if ($needsCustomers && $errors === [] && ! $this->audienceQuery($message)->exists()) {
            $errors['audience'] = __(self::LANG.'.errors.no-customers');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @throws AuthorizationException
     */
    public function authorize(?User $actor, Message $message, string $ability): void
    {
        if (! CustomerMessageAccess::allows($actor, (int) $message->company_id, $ability)) {
            throw new AuthorizationException(__(self::LANG.'.errors.not-allowed'));
        }
    }

    protected function audienceQuery(Message $message)
    {
        return $this->audience->query(
            (int) $message->company_id,
            $message->audience,
            $message->tag_id,
            (array) $message->partner_ids,
        );
    }

    /**
     * One row per customer and channel, written once. A customer who said
     * no is skipped unless the message is an important notice (user,
     * 2026-12-05: some messages are critical).
     */
    protected function buildRecipients(Message $message, Company $company): void
    {
        $callingCode = $company->country?->phone_code;

        $this->audienceQuery($message)
            ->select(['partners_partners.id', 'partners_partners.name', 'partners_partners.mobile', 'partners_partners.phone', 'partners_partners.email'])
            ->orderBy('partners_partners.id')
            ->chunk(500, function ($partners) use ($message, $callingCode): void {
                $optedOut = $message->is_important
                    ? []
                    : $this->optOuts->optedOutAmong((int) $message->company_id, $partners->modelKeys());

                $rows = [];

                foreach ($partners as $partner) {
                    $skippedBecauseNo = in_array((int) $partner->id, $optedOut, true);

                    if ($message->send_sms) {
                        $raw = filled($partner->mobile) ? $partner->mobile : $partner->phone;
                        $number = PhoneNumbers::international($raw, $callingCode);

                        $rows[] = $this->row($message, $partner, Channel::Sms, $number, match (true) {
                            $skippedBecauseNo => 'opted-out',
                            blank($raw)       => 'no-number',
                            $number === null  => 'invalid-number',
                            default           => null,
                        });
                    }

                    if ($message->send_email) {
                        $email = filter_var((string) $partner->email, FILTER_VALIDATE_EMAIL) ?: null;

                        $rows[] = $this->row($message, $partner, Channel::Email, $email, match (true) {
                            $skippedBecauseNo      => 'opted-out',
                            blank($partner->email) => 'no-email',
                            $email === null        => 'invalid-email',
                            default                => null,
                        });
                    }
                }

                // A second delivery of the same step inserts nothing.
                DB::table('customer_messages_recipients')->insertOrIgnore($rows);
            });
    }

    /**
     * @return array<string, mixed>
     */
    protected function row(Message $message, Partner $partner, Channel $channel, ?string $address, ?string $skipReason): array
    {
        return [
            'message_id' => $message->getKey(),
            'company_id' => $message->company_id,
            'partner_id' => $partner->getKey(),
            'channel'    => $channel->value,
            'address'    => $address,
            'status'     => ($skipReason ? RecipientStatus::Skipped : RecipientStatus::Pending)->value,
            'reason'     => $skipReason,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * Send to one pending recipient. The row is locked and skipped by any
     * other worker, so two steps running at once never send twice. A crash
     * between sending and saving rolls the row back to pending, so that one
     * customer can receive it twice: at least once, never zero.
     */
    protected function sendNext(Message $message, Company $company): bool
    {
        return DB::transaction(function () use ($message, $company): bool {
            $recipient = Recipient::query()
                ->where('message_id', $message->getKey())
                ->where('status', RecipientStatus::Pending->value)
                ->orderBy('id')
                ->lock('for update skip locked')
                ->first();

            if (! $recipient) {
                return false;
            }

            $name = (string) (Partner::withoutGlobalScopes()->whereKey($recipient->partner_id)->value('name') ?? '');

            $sent = $recipient->channel === Channel::Sms
                ? $this->sendSms($message, $company, (string) $recipient->address, $name)
                : $this->mail($message, $company, (string) $recipient->address, $name, $recipient);

            $recipient->forceFill([
                'status'  => $sent ? RecipientStatus::Sent : RecipientStatus::Failed,
                'reason'  => $sent ? null : ($recipient->channel === Channel::Sms ? 'sms-failed' : 'email-failed'),
                'sent_at' => $sent ? now() : null,
            ])->save();

            return true;
        });
    }

    protected function sendSms(Message $message, Company $company, string $number, string $name): bool
    {
        // Checked per customer: a provider switched off half way stops
        // the rest instead of falling back to DEKA's account.
        if (! CompanySms::provider((int) $company->getKey())) {
            return false;
        }

        return app(CompanySms::class)->send((int) $company->getKey(), $number, $this->smsText($message, $name, $company));
    }

    protected function mail(Message $message, Company $company, string $email, string $name, ?Recipient $recipient): bool
    {
        $unsubscribeUrl = $recipient && ! $message->is_important
            ? url(URL::signedRoute('customer-messages.unsubscribe', ['recipient' => $recipient->getKey()], absolute: false))
            : null;

        $mail = new CustomerMessageMail(
            subjectLine: $this->render((string) $message->subject, $name, (string) $company->name),
            body: $this->render((string) $message->body, $name, (string) $company->name),
            companyName: (string) $company->name,
            fromAddress: CompanyMailer::fromAddress((int) $company->getKey()),
            unsubscribeUrl: $unsubscribeUrl,
        );

        try {
            CompanyMailer::deliver((int) $company->getKey(), fn ($mailer) => $mailer->to($email)->send($mail));

            return true;
        } catch (Throwable) {
            // CompanyMailer reported a company server failure without its
            // message; nothing about the customer is logged here.
            return false;
        }
    }

    protected function finish(int $messageId): void
    {
        $counts = Recipient::query()
            ->where('message_id', $messageId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        Message::withoutGlobalScopes()
            ->whereKey($messageId)
            ->where('status', MessageStatus::Sending->value)
            ->update([
                'status'        => MessageStatus::Sent->value,
                'finished_at'   => now(),
                'sent_count'    => (int) ($counts[RecipientStatus::Sent->value] ?? 0),
                'failed_count'  => (int) ($counts[RecipientStatus::Failed->value] ?? 0),
                'skipped_count' => (int) ($counts[RecipientStatus::Skipped->value] ?? 0),
                'updated_at'    => now(),
            ]);
    }

    protected function company(Message $message): Company
    {
        return Company::withoutGlobalScopes()->with('country')->findOrFail($message->company_id);
    }
}
