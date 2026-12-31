<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentState;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\PaymentRegister;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * UF-051 (upstream #1874): matching a company-currency payment against a
 * foreign invoice read `$currency->rate`, a column that does not exist, so
 * the payment was converted 1:1 and took the wrong amount off the invoice.
 * The rate is now the line company's own rate on the line's date.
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

    $this->income = AccountHelper::account('income');
    $this->partner = AccountHelper::partner();

    $this->foreign = AccountHelper::otherCurrency();
    $this->foreign->rates()->withoutGlobalScopes()->delete();
    AccountHelper::setCurrencyRate($this->foreign, 2.0, now()->subYears(2)->toDateString());
    AccountHelper::setCurrencyRate($this->foreign, 4.0, now()->toDateString());

    $this->invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $this->partner, null, [
        'currency_id'  => $this->foreign->id,
        'invoice_date' => now()->subYear()->toDateString(),
        'date'         => now()->subYear()->toDateString(),
    ]);
    AccountHelper::productLine($this->invoice, $this->income, qty: 2, priceUnit: 100);
    AccountHelper::post($this->invoice);

    $this->receiveInCompanyCurrency = function (float $amount) {
        // The #1874 path: Pay from a journal in the company currency.
        $move = $this->invoice->refresh();
        $journal = AccountHelper::bankJournal();
        $companyCurrency = AccountHelper::currency();

        $register = new PaymentRegister;
        $register->lines = $move->lines;
        $register->company = $move->company;
        $register->currency = $companyCurrency;
        $register->currency_id = $companyCurrency->id;
        $register->payment_type = PaymentType::RECEIVE;
        $register->journal_id = $journal->id;
        $register->journal = $journal;
        $register->computePaymentMethodLineId();

        $paymentRegister = PaymentRegister::create([
            'currency_id'                 => $companyCurrency->id,
            'journal_id'                  => $journal->id,
            'payment_method_line_id'      => $register->payment_method_line_id,
            'company_id'                  => $move->company_id,
            'partner_id'                  => $move->partner_id,
            'payment_type'                => PaymentType::RECEIVE,
            'payment_date'                => now()->toDateString(),
            'amount'                      => $amount,
            'installments_mode'           => 'full',
            'payment_difference_handling' => 'open',
            'communication'               => $move->name,
        ]);

        $paymentRegister->lines()->sync($move->paymentTermLines->pluck('id')->all());
        $paymentRegister->refresh();
        $paymentRegister->computeFromLines();
        $paymentRegister->forceFill(['currency_id' => $companyCurrency->id, 'amount' => $amount])->save();

        AccountFacade::createPayments($paymentRegister);

        return $this->invoice->refresh()->lines->firstWhere('display_type', DisplayType::PAYMENT_TERM);
    };
});

it('takes a company-currency payment off a foreign invoice at the company rate of the payment date', function () {
    // 25 in company currency at today's 4.0 is 100 of the invoice's 200.
    $receivable = ($this->receiveInCompanyCurrency)(25);

    expect((float) abs($receivable->amount_residual_currency))->toBe(100.0)
        ->and($this->invoice->payment_state)->toBe(PaymentState::PARTIAL);
});

it('never uses another company\'s rate when matching a company-currency payment', function () {
    $other = Company::factory()->create(['currency_id' => AccountHelper::currency()->id]);

    DB::table('currency_rates')->insert([
        'currency_id' => $this->foreign->id,
        'company_id'  => $other->id,
        'rate'        => 10.0,
        'name'        => now()->toDateString(),
        'creator_id'  => DB::table('users')->value('id'),
        'created_at'  => now(),
        'updated_at'  => now(),
    ]);

    $receivable = ($this->receiveInCompanyCurrency)(25);

    expect((float) abs($receivable->amount_residual_currency))->toBe(100.0);
});

it('settles a foreign invoice paid in its own currency', function () {
    AccountHelper::pay($this->invoice);

    $receivable = $this->invoice->refresh()->lines->firstWhere('display_type', DisplayType::PAYMENT_TERM);

    expect($this->invoice->payment_state)->toBe(PaymentState::PAID)
        ->and((float) abs($receivable->amount_residual_currency))->toBe(0.0);
});
