<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Systems365\CustomerMessage\Enums\Audience;
use Systems365\CustomerMessage\Enums\MessageStatus;
use Systems365\CustomerMessage\Mail\CustomerMessageMail;
use Systems365\CustomerMessage\Models\CompanySetting;
use Systems365\CustomerMessage\Models\Message;
use Systems365\CustomerMessage\Models\Recipient;
use Systems365\CustomerMessage\Services\MessageAudience;
use Systems365\CustomerMessage\Services\MessageSender;
use Systems365\CustomerMessage\Services\OptOuts;
use Systems365\CustomerMessage\Support\PhoneNumbers;
use Systems365\Partner\Models\Partner;
use Systems365\Partner\Models\Tag;
use Systems365\Support\Models\Country;

require_once __DIR__.'/../Helpers/CustomerMessageHelper.php';

beforeEach(function (): void {
    CustomerMessageHelper::install();
    Http::preventStrayRequests();
    Mail::fake();

    $this->company = CustomerMessageHelper::company();
    $this->user = CustomerMessageHelper::sender($this->company);
    $this->sender = app(MessageSender::class);
});

it('sends an email to each chosen customer with the placeholders filled in and the body escaped', function () {
    $customer = CustomerMessageHelper::customer($this->company, ['name' => 'Ama <b>Mensah</b>']);
    $message = CustomerMessageHelper::message($this->company, ['partner_ids' => [$customer->id]]);

    $this->sender->schedule($message, null, $this->user);

    expect($message->fresh()->status)->toBe(MessageStatus::Sent)
        ->and($message->fresh()->sent_count)->toBe(1);

    Mail::assertSent(CustomerMessageMail::class, function (CustomerMessageMail $mail) use ($customer): bool {
        $html = $mail->render();

        return $mail->hasTo($customer->email)
            && str_contains($html, 'Merry Christmas Ama &lt;b&gt;Mensah&lt;/b&gt;')
            && ! str_contains($html, '<b>Mensah</b>')
            && $mail->unsubscribeUrl !== null;
    });
});

/**
 * Bulk SMS goes only through the company's own SMS account (HiTrace:
 * mNotify), never DEKA's MSG91 account.
 */
it('refuses SMS when the company has no SMS account of its own', function () {
    $customer = CustomerMessageHelper::customer($this->company);
    $message = CustomerMessageHelper::message($this->company, [
        'partner_ids' => [$customer->id],
        'send_sms'    => true,
        'send_email'  => false,
    ]);

    expect(fn () => $this->sender->schedule($message, null, $this->user))
        ->toThrow(ValidationException::class, __('customer-messages::messages.errors.no-sms-provider'));

    expect($message->fresh()->status)->toBe(MessageStatus::Draft);
    Http::assertNothingSent();
});

it('sends SMS through the company provider and turns a local number into an international one', function () {
    $this->company->forceFill(['country_id' => Country::query()->where('phone_code', '233')->value('id')])->saveQuietly();
    CustomerMessageHelper::smsProvider($this->company);
    Http::fake(['https://api.mnotify.com/*' => Http::response(['status' => 'success', 'code' => '2000', 'summary' => ['international_dropped' => 0]], 200)]);

    $customer = CustomerMessageHelper::customer($this->company, ['mobile' => '024 412 3456']);
    $message = CustomerMessageHelper::message($this->company, [
        'partner_ids' => [$customer->id],
        'send_sms'    => true,
        'send_email'  => false,
    ]);

    $this->sender->schedule($message, null, $this->user);

    expect(Recipient::query()->where('message_id', $message->id)->value('address'))->toBe('+233244123456')
        ->and($message->fresh()->sent_count)->toBe(1);

    Http::assertSent(fn ($request): bool => $request->data()['recipient'] === ['233244123456']);
});

it('skips a customer who said no, unless the message is an important notice', function () {
    $yes = CustomerMessageHelper::customer($this->company);
    $no = CustomerMessageHelper::customer($this->company);
    app(OptOuts::class)->optOut($this->company->id, $no->id, OptOuts::SOURCE_STAFF, $this->user);

    $ordinary = CustomerMessageHelper::message($this->company, ['partner_ids' => [$yes->id, $no->id], 'audience' => Audience::Picked]);
    $this->sender->schedule($ordinary, null, $this->user);

    expect(Recipient::query()->where('message_id', $ordinary->id)->where('partner_id', $no->id)->value('reason'))->toBe('opted-out')
        ->and($ordinary->fresh()->sent_count)->toBe(1)
        ->and($ordinary->fresh()->skipped_count)->toBe(1);

    $important = CustomerMessageHelper::message($this->company, [
        'partner_ids'  => [$yes->id, $no->id],
        'is_important' => true,
    ]);
    $this->sender->schedule($important, null, $this->user);

    expect($important->fresh()->sent_count)->toBe(2)
        ->and($important->fresh()->important_by_id)->toBe($this->user->id);

    // No unsubscribe link on an important notice: it reaches people who said no.
    Mail::assertSent(CustomerMessageMail::class, fn (CustomerMessageMail $mail): bool => $mail->hasTo($no->email) && $mail->unsubscribeUrl === null);
});

/**
 * A tag or "all customers" is the company's own contacts only. A contact
 * from another company, even with the same tag, is never messaged.
 */
it('reaches only the company\'s own contacts for a tag', function () {
    $other = CustomerMessageHelper::company();
    $tag = Tag::withoutGlobalScopes()->create(['name' => 'VIP '.uniqid(), 'company_id' => $this->company->id]);

    $own = CustomerMessageHelper::customer($this->company);
    $foreign = Partner::withoutGlobalScopes()->create([
        'account_type' => 'individual',
        'name'         => 'Other company customer',
        'email'        => 'other@example.test',
        'company_id'   => $other->id,
    ]);
    DB::table('partners_partner_tag')->insert([
        ['partner_id' => $own->id, 'tag_id' => $tag->id],
        ['partner_id' => $foreign->id, 'tag_id' => $tag->id],
    ]);

    $ids = app(MessageAudience::class)->query($this->company->id, Audience::Tag, $tag->id, [])->pluck('id')->all();

    expect($ids)->toBe([$own->id]);
});

it('does not send to another company\'s contact named by id', function () {
    $other = CustomerMessageHelper::company();
    $foreign = Partner::withoutGlobalScopes()->create([
        'account_type' => 'individual',
        'name'         => 'Other company customer',
        'email'        => 'other@example.test',
        'company_id'   => $other->id,
    ]);
    $message = CustomerMessageHelper::message($this->company, ['partner_ids' => [$foreign->id]]);

    expect(fn () => $this->sender->schedule($message, null, $this->user))
        ->toThrow(ValidationException::class, __('customer-messages::messages.errors.no-customers'));

    Mail::assertNothingSent();
});

it('refuses a user of another company, whoever has the permission', function () {
    $customer = CustomerMessageHelper::customer($this->company);
    $message = CustomerMessageHelper::message($this->company, ['partner_ids' => [$customer->id]]);

    $outsider = CustomerMessageHelper::sender(CustomerMessageHelper::company());

    expect(fn () => $this->sender->schedule($message, null, $outsider))->toThrow(AuthorizationException::class);
    expect($message->fresh()->status)->toBe(MessageStatus::Draft);
});

it('keeps a scheduled message until it is due, then sends it once', function () {
    $customer = CustomerMessageHelper::customer($this->company);
    $message = CustomerMessageHelper::message($this->company, ['partner_ids' => [$customer->id]]);

    $this->sender->schedule($message, now()->addDay(), $this->user);

    expect($this->sender->startDue())->toBe(0)
        ->and($message->fresh()->status)->toBe(MessageStatus::Scheduled);

    $this->travel(2)->days();
    Auth::guard('web')->logout();

    // The minute command runs with nobody signed in.
    expect($this->sender->startDue())->toBe(1)
        ->and($message->fresh()->status)->toBe(MessageStatus::Sent);

    // A second delivery of the command or the step changes nothing.
    expect($this->sender->start($message->id))->toBeFalse();
    $this->sender->runStep($message->id);

    Mail::assertSent(CustomerMessageMail::class, 1);
    expect(Recipient::query()->where('message_id', $message->id)->count())->toBe(1);
});

it('stops a scheduled message and keeps it as a draft', function () {
    $customer = CustomerMessageHelper::customer($this->company);
    $message = CustomerMessageHelper::message($this->company, ['partner_ids' => [$customer->id]]);

    $this->sender->schedule($message, now()->addDay(), $this->user);
    $this->sender->cancel($message, $this->user);

    expect($message->fresh()->status)->toBe(MessageStatus::Draft);

    $this->travel(2)->days();
    expect($this->sender->startDue())->toBe(0);
    Mail::assertNothingSent();
});

/**
 * Inverted on purpose, 2026-12-07 (user: customer messages merged into
 * Contacts, every company). This test was "holds a message that is sending
 * when the company switches messages off": the per-company switch held a
 * scheduled message until it was switched on again. The switch is gone, so
 * a company whose old settings row still says "off" sends like any other.
 */
it('sends a scheduled message for a company whose old switch was left off', function () {
    $customer = CustomerMessageHelper::customer($this->company);
    $message = CustomerMessageHelper::message($this->company, ['partner_ids' => [$customer->id]]);
    $this->sender->schedule($message, now()->addMinute(), $this->user);

    DB::table('customer_messages_company_settings')->insert([
        'company_id'  => $this->company->id,
        'is_enabled'  => false,
        'disabled_at' => now(),
        'created_at'  => now(),
        'updated_at'  => now(),
    ]);

    expect(CompanySetting::forCompany($this->company->id)->is_enabled)->toBeFalse();

    $this->travel(2)->minutes();
    $this->sender->startDue();

    expect($message->fresh()->status)->toBe(MessageStatus::Sent);
    Mail::assertSent(CustomerMessageMail::class, 1);
});

it('turns stored numbers into the international form', function (?string $number, ?string $expected) {
    expect(PhoneNumbers::international($number, '233'))->toBe($expected);
})->with([
    'local with spaces'  => ['024 412 3456', '+233244123456'],
    'already plus'       => ['+233 24 412 3456', '+233244123456'],
    'double zero'        => ['00233244123456', '+233244123456'],
    'code without plus'  => ['233244123456', '+233244123456'],
    'letters'            => ['call me', null],
    'too short'          => ['0244', null],
    'empty'              => [null, null],
]);

it('counts SMS parts the way phones split them', function () {
    expect(MessageSender::smsSize(str_repeat('a', 160)))->toBe(['characters' => 160, 'parts' => 1])
        ->and(MessageSender::smsSize(str_repeat('a', 161)))->toBe(['characters' => 161, 'parts' => 2])
        ->and(MessageSender::smsSize('Hello 🎄'))->toBe(['characters' => 7, 'parts' => 1])
        ->and(MessageSender::smsSize(str_repeat('🎄', 71)))->toBe(['characters' => 71, 'parts' => 2]);
});

it('does not let a sent message be edited or deleted', function () {
    $customer = CustomerMessageHelper::customer($this->company);
    $message = CustomerMessageHelper::message($this->company, ['partner_ids' => [$customer->id]]);
    $this->sender->schedule($message, null, $this->user);

    expect($this->user->can('update', $message->fresh()))->toBeFalse()
        ->and($this->user->can('delete', $message->fresh()))->toBeFalse()
        ->and(fn () => $this->sender->schedule($message->fresh(), null, $this->user))->toThrow(ValidationException::class);
});

/**
 * 2026-12-20: every scheduled command starts a second copy of the
 * application. This one ran every minute to find nothing, so the scheduler
 * now asks first.
 */
it('starts the minute command only when a message is waiting', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event): bool => str_contains((string) $event->command, 'customer-messages:send-due'));
    $customer = CustomerMessageHelper::customer($this->company);
    $message = CustomerMessageHelper::message($this->company, ['partner_ids' => [$customer->id]]);
    $this->sender->schedule($message, now()->addHour(), $this->user);

    expect($event->filtersPass(app()))->toBeFalse();

    $this->travel(61)->minutes();

    expect($event->filtersPass(app()))->toBeTrue();

    Message::withoutGlobalScopes()->whereKey($message->id)->update(['status' => MessageStatus::Sending->value, 'updated_at' => now()]);

    expect($event->filtersPass(app()))->toBeFalse();

    $this->travel(6)->minutes();

    expect($event->filtersPass(app()))->toBeTrue();
});
