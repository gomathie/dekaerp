<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentStatus;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Filament\Resources\PaymentResource\Pages\CreatePayment;
use Systems365\Account\Models\Payment;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\PaymentResource\Pages\CreatePayment as AccountingCustomerCreatePayment;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\PaymentResource\Pages\CreatePayment as AccountingVendorCreatePayment;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\PaymentResource\Pages\CreatePayment as CustomerCreatePayment;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\PaymentResource\Pages\CreatePayment as VendorCreatePayment;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * UF-044f (upstream #1809): a payment saved without a payment type was posted
 * as a supplier entry of 0.00, and a customer payment created from the
 * Customers menu could carry the supplier partner type. The form now requires
 * the type, each Customers/Vendors create page fixes the partner type, and
 * `PaymentRegistrar::postPayment()` refuses a payment with no type whichever
 * path posts it.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    DB::table('plugins')->updateOrInsert(
        ['name' => 'accounts'],
        ['is_installed' => true, 'is_active' => true, 'updated_at' => now()],
    );

    Package::$plugins = Plugin::all()->keyBy('name');

    URL::resolveMissingNamedRoutesUsing(fn () => '#');

    AccountHelper::actingAsAdmin();
});

function paymentTypeDraftWithoutType(): Payment
{
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, AccountHelper::partner());
    AccountHelper::productLine($invoice, AccountHelper::account('income'), qty: 1, priceUnit: 100);
    AccountHelper::post($invoice);
    AccountHelper::pay($invoice);

    $draft = Payment::withoutGlobalScopes()->latest('id')->firstOrFail()->replicate();
    $draft->forceFill([
        'state'        => PaymentStatus::DRAFT,
        'move_id'      => null,
        'name'         => null,
        'payment_type' => null,
    ])->saveQuietly();

    return $draft->refresh();
}

it('refuses to confirm a payment that has no payment type', function () {
    $payment = paymentTypeDraftWithoutType();

    expect($payment->payment_type)->toBeNull();

    expect(fn () => AccountFacade::postPayment($payment))
        ->toThrow(Exception::class, __('accounts::system.payment.missing-payment-type'));

    expect($payment->refresh()->state)->toBe(PaymentStatus::DRAFT);
});

it('gives a customer payment the customer partner type and a vendor payment the supplier type', function () {
    $partnerType = fn (string $page): mixed => (new ReflectionClass($page))->getDefaultProperties()['partnerType'];

    expect($partnerType(CustomerCreatePayment::class))->toBe('customer')
        ->and($partnerType(AccountingCustomerCreatePayment::class))->toBe('customer')
        ->and($partnerType(VendorCreatePayment::class))->toBe('supplier')
        ->and($partnerType(AccountingVendorCreatePayment::class))->toBe('supplier')
        ->and($partnerType(CreatePayment::class))->toBeNull();
});

it('has the missing payment type message in every language', function () {
    foreach (['en', 'ar', 'es', 'fr', 'pt_BR', 'ru', 'sw'] as $locale) {
        $lines = require __DIR__.'/../../../resources/lang/'.$locale.'/system.php';

        expect($lines['payment']['missing-payment-type'] ?? null)->toBeString()->not->toBeEmpty();
    }
});
