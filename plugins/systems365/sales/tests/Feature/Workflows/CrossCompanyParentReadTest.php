<?php

use Illuminate\Support\Facades\Http;
use Systems365\Account\Events\MovePaid;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Partner\Models\Partner;
use Systems365\Sale\Listeners\SendSMSNotificationListener;
use Systems365\Sale\Models\Order;
use Systems365\Support\Models\CompanySmsProvider;
use Systems365\Support\Services\CompanySms;

require_once __DIR__.'/../../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('sales');
});

it('copies a cross-company order partner into the address defaults during its model hook', function () {
    $companyA = CompanyHelper::company();
    $companyB = CompanyHelper::company();

    CompanyHelper::actingAsCompanyUser($companyA);

    $partner = Partner::factory()->create(['company_id' => $companyA->id]);

    CompanyHelper::actingAsCompanyUser($companyB);

    $order = Order::factory()->create([
        'company_id'           => $companyB->id,
        'partner_id'           => $partner->id,
        'partner_shipping_id'  => null,
        'partner_invoice_id'   => null,
    ]);

    expect($order->partner_shipping_id)->toBe($partner->id)
        ->and($order->partner_invoice_id)->toBe($partner->id);
});

it('notifies a cross-company order customer when a payment event has no company session', function () {
    Http::fake(['https://api.twilio.com/*' => Http::response(['sid' => 'SM-test'], 201)]);

    $companyA = CompanyHelper::company();
    $companyB = CompanyHelper::company();

    CompanyHelper::actingAsCompanyUser($companyA);

    $partner = Partner::factory()->create([
        'company_id' => $companyA->id,
        'mobile'     => '+260970000000',
    ]);

    CompanyHelper::actingAsCompanyUser($companyB);

    $order = Order::factory()->create([
        'company_id'  => $companyB->id,
        'partner_id'  => $partner->id,
    ]);
    $journal = Journal::factory()->sale()->create([
        'company_id'  => $companyB->id,
        'currency_id' => $companyB->currency_id,
    ]);
    $move = Move::factory()->invoice()->posted()->create([
        'company_id'  => $companyB->id,
        'currency_id' => $companyB->currency_id,
        'journal_id'  => $journal->id,
    ]);
    $order->accountMoves()->attach($move->id);

    $provider = new CompanySmsProvider;
    $provider->forceFill([
        'company_id'  => $companyB->id,
        'provider'    => 'twilio',
        'options'     => ['account_sid' => 'AC'.str_repeat('a', 32), 'auth_token' => 'Synthetic-token', 'sender_id' => '+12025550100'],
        'is_active'   => true,
        'verified_at' => now(),
    ])->save();

    CompanyHelper::actingAsCompanyUser($companyA);

    (new SendSMSNotificationListener(app(CompanySms::class)))->handle(new MovePaid($move));

    Http::assertSent(fn ($request): bool => str_starts_with($request->url(), 'https://api.twilio.com/2010-04-01/Accounts/AC'.str_repeat('a', 32).'/Messages.json')
        && $request->data()['To'] === $partner->mobile
        && str_contains($request->data()['Body'], $partner->name));

    // 2026-12-19: the same read lifts soft deletes, and a deleted customer
    // was texted when a payment arrived. They are not told anything more.
    $partner->delete();
    (new SendSMSNotificationListener(app(CompanySms::class)))->handle(new MovePaid($move));

    Http::assertSentCount(1);
});
