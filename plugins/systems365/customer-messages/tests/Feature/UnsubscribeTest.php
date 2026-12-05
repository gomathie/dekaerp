<?php

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Systems365\CustomerMessage\Models\Recipient;
use Systems365\CustomerMessage\Services\MessageSender;
use Systems365\CustomerMessage\Services\OptOuts;

require_once __DIR__.'/../Helpers/CustomerMessageHelper.php';

beforeEach(function (): void {
    CustomerMessageHelper::install();
    Mail::fake();

    $this->company = CustomerMessageHelper::enable(CustomerMessageHelper::company());
    $user = CustomerMessageHelper::sender($this->company);
    $this->customer = CustomerMessageHelper::customer($this->company);

    $message = CustomerMessageHelper::message($this->company, ['partner_ids' => [$this->customer->id]]);
    app(MessageSender::class)->schedule($message, null, $user);

    $this->recipient = Recipient::query()->where('message_id', $message->id)->firstOrFail();
    $this->link = URL::signedRoute('customer-messages.unsubscribe', ['recipient' => $this->recipient->id], absolute: false);
});

/**
 * Mail scanners open every link. Opening it must only show the button.
 */
it('shows a button and does not unsubscribe when the link is opened', function () {
    $this->get($this->link)->assertOk()->assertSee(__('customer-messages::messages.unsubscribe.button'));

    expect(app(OptOuts::class)->isOptedOut($this->company->id, $this->customer->id))->toBeFalse();
});

it('records the opt-out when the customer presses the button', function () {
    $this->withoutMiddleware(ValidateCsrfToken::class)
        ->post(URL::signedRoute('customer-messages.unsubscribe.store', ['recipient' => $this->recipient->id], absolute: false))
        ->assertOk();

    expect(app(OptOuts::class)->isOptedOut($this->company->id, $this->customer->id))->toBeTrue();
});

/**
 * The recipient id alone would let anyone opt out every customer.
 */
it('refuses a link without a valid signature', function () {
    $this->get('/messages/unsubscribe/'.$this->recipient->id)->assertForbidden();
    $this->get($this->link.'x')->assertForbidden();

    expect(app(OptOuts::class)->isOptedOut($this->company->id, $this->customer->id))->toBeFalse();
});
