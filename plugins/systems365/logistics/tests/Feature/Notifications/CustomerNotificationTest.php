<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Mail\ShipmentNoticeMail;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\TrackingLink;
use Systems365\Logistics\Services\ShipmentWorkflow;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\CompanySmsProvider;
use Systems365\Support\Services\CompanySms;

require_once __DIR__.'/../../Helpers/LogisticsHelper.php';

beforeEach(function () {
    LogisticsHelper::install();
    Mail::fake();
});

function notifyingCompany(bool $email = true, bool $sms = false): Company
{
    $company = LogisticsHelper::enable(LogisticsHelper::company());

    CompanySetting::forCompany($company->id)
        ->forceFill(['company_id' => $company->id, 'notify_customer_email' => $email, 'notify_customer_sms' => $sms])
        ->save();

    return $company;
}

function customerShipment(Company $company, array $overrides = []): Shipment
{
    $customer = Partner::factory()->create([
        'company_id' => $company->id,
        'email'      => 'buyer@example.com',
        'mobile'     => '+233244000222',
    ]);

    return LogisticsHelper::shipment($company, array_merge([
        'customer_id'          => $customer->id,
        'state'                => ShipmentState::IN_TRANSIT,
        'expected_delivery_at' => now()->addDay()->setTime(15, 30),
    ], $overrides));
}

function giveOwnSmsProvider(Company $company): void
{
    $provider = new CompanySmsProvider;
    $provider->forceFill([
        'company_id'  => $company->id,
        'provider'    => 'mnotify_bms',
        'options'     => ['api_key' => 'test', 'sender_id' => 'DEKA'],
        'is_active'   => true,
        'verified_at' => now(),
    ])->save();
}

it('emails the customer when a shipment goes out for delivery, with the expected delivery and a tracking link (WP-16)', function () {
    $company = notifyingCompany();
    $shipment = customerShipment($company);

    app(ShipmentWorkflow::class)->transition($shipment, ShipmentState::OUT_FOR_DELIVERY);

    Mail::assertSent(ShipmentNoticeMail::class, function (ShipmentNoticeMail $mail) use ($shipment): bool {
        return $mail->hasTo('buyer@example.com')
            && $mail->title === __('logistics::tracking.notices.out-for-delivery.title', ['number' => $shipment->name])
            && str_contains($mail->body, $shipment->expected_delivery_at->translatedFormat('j M Y H:i'))
            && str_contains((string) $mail->trackingUrl, '/logistics/track#');
    });

    expect(TrackingLink::query()->where('shipment_id', $shipment->id)->count())->toBe(1);
});

it('tells the customer nothing while the company has notifications off (WP-16)', function () {
    $company = notifyingCompany(email: false);
    $shipment = customerShipment($company);

    app(ShipmentWorkflow::class)->transition($shipment, ShipmentState::OUT_FOR_DELIVERY);

    Mail::assertNothingSent();
    expect(TrackingLink::query()->count())->toBe(0);
});

it('notifies on delivered and failed, never on internal steps (WP-16)', function () {
    $company = notifyingCompany();
    $workflow = app(ShipmentWorkflow::class);

    $draft = customerShipment($company, ['state' => ShipmentState::DRAFT]);
    $workflow->confirm($draft);
    Mail::assertNothingSent();

    $delivered = customerShipment($company, ['state' => ShipmentState::OUT_FOR_DELIVERY]);
    $workflow->transition($delivered, ShipmentState::DELIVERED);
    Mail::assertSent(ShipmentNoticeMail::class, fn (ShipmentNoticeMail $mail): bool => $mail->title === __('logistics::tracking.notices.delivered.title', ['number' => $delivered->name]));

    $failed = customerShipment($company, ['state' => ShipmentState::OUT_FOR_DELIVERY]);
    $workflow->transition($failed, ShipmentState::FAILED_DELIVERY);
    Mail::assertSent(ShipmentNoticeMail::class, fn (ShipmentNoticeMail $mail): bool => $mail->title === __('logistics::tracking.notices.failed.title', ['number' => $failed->name]));
});

it('sends nothing when the state change is rolled back (WP-16)', function () {
    $company = notifyingCompany();
    $shipment = customerShipment($company);

    try {
        DB::transaction(function () use ($shipment): void {
            app(ShipmentWorkflow::class)->transition($shipment, ShipmentState::OUT_FOR_DELIVERY);

            throw new RuntimeException('rolled back');
        });
    } catch (RuntimeException) {
    }

    Mail::assertNothingSent();
});

it('sends only the latest state when two changes share one transaction (WP-16)', function () {
    $company = notifyingCompany();
    $shipment = customerShipment($company, ['state' => ShipmentState::PICKED_UP]);

    DB::transaction(function () use ($shipment): void {
        app(ShipmentWorkflow::class)->transition($shipment, ShipmentState::IN_TRANSIT);
        app(ShipmentWorkflow::class)->transition($shipment, ShipmentState::OUT_FOR_DELIVERY);
    });

    Mail::assertSentCount(1);
    Mail::assertSent(ShipmentNoticeMail::class, fn (ShipmentNoticeMail $mail): bool => $mail->title === __('logistics::tracking.notices.out-for-delivery.title', ['number' => $shipment->name]));
});

it('refuses to notify a delivery contact of another company, and mails nobody instead (WP-16)', function () {
    $company = notifyingCompany();
    $stranger = Partner::factory()->create(['company_id' => LogisticsHelper::company()->id, 'email' => 'stranger@example.com']);
    $shipment = customerShipment($company, ['delivery_address_id' => $stranger->id]);

    app(ShipmentWorkflow::class)->transition($shipment, ShipmentState::OUT_FOR_DELIVERY);

    Mail::assertNothingSent();
    expect($shipment->fresh()->state)->toBe(ShipmentState::OUT_FOR_DELIVERY);
});

it('texts the customer only through the company\'s own SMS provider, never DEKA\'s (WP-16, D16)', function () {
    $company = notifyingCompany(email: false, sms: true);

    $sms = Mockery::mock(CompanySms::class);
    $sms->shouldReceive('send')->once()->with($company->id, '+233244000222', Mockery::on(fn (string $text): bool => str_contains($text, '/logistics/track#')))->andReturn(true);
    app()->instance(CompanySms::class, $sms);

    // Switched on but no provider of its own: nothing is sent.
    app(ShipmentWorkflow::class)->transition(customerShipment($company), ShipmentState::OUT_FOR_DELIVERY);

    giveOwnSmsProvider($company);
    app(ShipmentWorkflow::class)->transition(customerShipment($company), ShipmentState::OUT_FOR_DELIVERY);
});

it('never lets a failed message undo or stop the shipment (WP-16)', function () {
    $company = notifyingCompany(email: false, sms: true);
    giveOwnSmsProvider($company);
    $shipment = customerShipment($company);

    $sms = Mockery::mock(CompanySms::class);
    $sms->shouldReceive('send')->andThrow(new RuntimeException('provider down'));
    app()->instance(CompanySms::class, $sms);

    $result = app(ShipmentWorkflow::class)->transition($shipment, ShipmentState::OUT_FOR_DELIVERY);

    expect($result->state)->toBe(ShipmentState::OUT_FOR_DELIVERY)
        ->and($shipment->fresh()->state)->toBe(ShipmentState::OUT_FOR_DELIVERY);
});

it('escapes the customer\'s own text in the email (WP-16)', function () {
    $company = notifyingCompany();
    $shipment = customerShipment($company);
    $shipment->forceFill(['name' => 'SH-<b>1</b>'])->save();

    app(ShipmentWorkflow::class)->transition($shipment, ShipmentState::OUT_FOR_DELIVERY);

    Mail::assertSent(ShipmentNoticeMail::class, fn (ShipmentNoticeMail $mail): bool => str_contains($mail->render(), 'SH-&lt;b&gt;1&lt;/b&gt;')
        && ! str_contains($mail->render(), 'SH-<b>1</b>'));
});
