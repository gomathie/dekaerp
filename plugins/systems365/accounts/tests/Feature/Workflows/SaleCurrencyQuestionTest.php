<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\CreateInvoice;
use Systems365\Account\Models\CompanySetting;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\SaleCurrencyQuestion;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Models\Plugin;
use Systems365\PluginManager\Package;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

/**
 * "Ask which currency each sale is in" (plan #10 MC-2, TRACE365, user
 * 2026-11-24).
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
});

/**
 * Lets the company choose between its base currency and $foreign only.
 */
function allowSaleCurrencies(Company $company, Currency $foreign, bool $ask = true): void
{
    $foreign->forceFill(['active' => true])->save();

    DB::table('company_currencies')->where('company_id', $company->getKey())->delete();
    DB::table('company_currencies')->insert([
        ['company_id' => $company->getKey(), 'currency_id' => $company->currency_id],
        ['company_id' => $company->getKey(), 'currency_id' => $foreign->getKey()],
    ]);

    CompanySetting::withoutGlobalScopes()->updateOrCreate(['company_id' => $company->getKey()], ['ask_sale_currency' => $ask]);
}

it('keeps a confirmed rate through every recompute and drops it when the currency changes alone', function () {
    $foreign = AccountHelper::otherCurrency();
    AccountHelper::setCurrencyRate($foreign, 10.0, now()->subDay()->toDateString());

    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $this->partner, null, ['currency_id' => $foreign->getKey()]);

    expect((float) $invoice->invoice_currency_rate)->toBe(10.0);

    $invoice->forceFill([
        'invoice_currency_rate'      => 12.5,
        'currency_rate_source'       => Move::RATE_MANUAL,
        'currency_rate_confirmed_by' => auth()->id(),
    ])->save();

    AccountHelper::productLine($invoice, $this->income, qty: 1, priceUnit: 125);
    AccountHelper::compute($invoice);

    // Saving again (a date change) used to re-read the rate table.
    $invoice->refresh()->update(['invoice_date' => now()->subDays(2)->toDateString()]);

    $line = $invoice->refresh()->lines->firstWhere('display_type', DisplayType::PRODUCT);

    expect((float) $invoice->invoice_currency_rate)->toBe(12.5)
        ->and($invoice->currency_rate_source)->toBe(Move::RATE_MANUAL)
        // 125 in the invoice's currency at 12.5 per company unit is 10.
        ->and(abs((float) $line->balance))->toBe(10.0);

    // Another currency without a new rate: the old rate must not price it.
    $invoice->update(['currency_id' => AccountHelper::currency()->getKey()]);
    $invoice->refresh();

    expect((float) $invoice->invoice_currency_rate)->toBe(1.0)
        ->and($invoice->currency_rate_source)->toBeNull()
        ->and($invoice->currency_rate_confirmed_by)->toBeNull();
});

it('lets no payload pin a rate: the source and the confirming user are not fillable', function () {
    $move = new Move(['currency_rate_source' => Move::RATE_MANUAL, 'currency_rate_confirmed_by' => 1]);

    expect($move->currency_rate_source)->toBeNull()
        ->and($move->currency_rate_confirmed_by)->toBeNull();
});

it('asks only when switched on and the company has more than one currency, base first', function () {
    $company = AccountHelper::company();
    $foreign = AccountHelper::otherCurrency();
    $question = app(SaleCurrencyQuestion::class);

    allowSaleCurrencies($company, $foreign, ask: false);

    expect($question->isAsked($company->getKey()))->toBeFalse();

    CompanySetting::withoutGlobalScopes()->where('company_id', $company->getKey())->update(['ask_sale_currency' => true]);

    expect($question->isAsked($company->getKey()))->toBeTrue()
        ->and(array_key_first($question->options($company->getKey())))->toBe((int) $company->currency_id);

    // Only its own currency left: nothing to ask.
    DB::table('company_currencies')->where('company_id', $company->getKey())->where('currency_id', $foreign->getKey())->delete();

    expect($question->isAsked($company->getKey()))->toBeFalse()
        ->and($question->isAsked(null))->toBeFalse();
});

it('shows a rate the way people read it, warns when it is old, and offers none when there is none', function () {
    $company = AccountHelper::company()->load('currency');
    $question = app(SaleCurrencyQuestion::class);

    $old = Currency::factory()->create(['active' => true]);
    AccountHelper::setCurrencyRate($old, 0.05, now()->subDays(10)->toDateString());

    $none = Currency::factory()->create(['active' => true]);

    $feed = $question->feedRate($old, $company);
    $shown = $question->display($feed['rate'], $company->currency, $old);

    expect($feed['rate'])->toBe(0.05)
        ->and($feed['stale'])->toBeTrue()
        // 0.05 per company unit reads as "1 foreign = 20 company".
        ->and($shown)->toMatchArray(['from' => $old->name, 'to' => $company->currency->name, 'amount' => 20.0, 'baseFirst' => false])
        ->and($question->fromDisplay(20.0, false))->toBe(0.05)
        ->and($question->fromDisplay(11.8, true))->toBe(11.8)
        ->and($question->feedRate($none, $company))->toBeNull();

    expect(fn () => $question->fromDisplay(0.0, true))->toThrow(InvalidArgumentException::class);
});

it('keeps a corrected rate from the currency chips and does not open the dialog', function () {
    // Superseded 2026-11-27 (plan 10 D2): the invoice used to open a blocking
    // dialog. The choice is now chips on the form. Quotations still open it.
    $company = Company::query()->findOrFail(current_company_id());
    $foreign = AccountHelper::otherCurrency();
    allowSaleCurrencies($company, $foreign);
    AccountHelper::setCurrencyRate($foreign, 10.0, now()->toDateString());

    $customer = Partner::factory()->create(['company_id' => $company->getKey()]);

    $component = Livewire::test(CreateInvoice::class);

    expect($component->get('defaultAction'))->toBeNull();

    $component
        ->assertFormFieldVisible('sale_currency_chip')
        ->fillForm(['partner_id' => $customer->getKey(), 'sale_currency_chip' => $foreign->getKey()])
        ->call('applySaleCurrencyChoice', $foreign->getKey(), 12.5)
        ->assertSet('data.currency_id', $foreign->getKey())
        ->assertSet('saleCurrencyRate', 12.5)
        ->call('create')
        ->assertHasNoFormErrors();

    $invoice = Move::query()->withoutGlobalScopes()->latest('id')->firstOrFail();

    expect((float) $invoice->invoice_currency_rate)->toBe(12.5)
        ->and($invoice->currency_rate_source)->toBe(Move::RATE_MANUAL)
        ->and((int) $invoice->currency_rate_confirmed_by)->toBe((int) auth()->id());
});

/**
 * MC-2 rate bar (2026-11-24): the confirmed rate stays visible under the
 * currency, and says so when a currency change has dropped it.
 */
it('shows the kept rate under the currency, who confirmed it, and when it no longer applies', function () {
    $company = AccountHelper::company()->load('currency');
    $foreign = AccountHelper::otherCurrency();
    $question = app(SaleCurrencyQuestion::class);
    $lang = 'accounts::filament/resources/invoice/pages/create-invoice.sale-currency';

    $label = $question->label(12.5, $company->currency, $foreign);

    expect($label)->toBe('1 '.$company->currency->name.' = 12.5 '.$foreign->name)
        // Following the feed: nothing to say.
        ->and($question->keptRateText($foreign->getKey(), $company))->toBeNull()
        ->and($question->keptRateText($foreign->getKey(), $company, null, [$foreign->getKey(), 12.5]))->toBe(__($lang.'.kept', ['rate' => $label]))
        ->and($question->keptRateText($company->currency_id, $company, null, [$foreign->getKey(), 12.5]))->toBe(__($lang.'.dropped'));

    AccountHelper::setCurrencyRate($foreign, 10.0, now()->subDay()->toDateString());
    $invoice = AccountHelper::invoice(MoveType::OUT_INVOICE, $this->partner, null, ['currency_id' => $foreign->getKey()]);
    $invoice->forceFill([
        'invoice_currency_rate'      => 12.5,
        'currency_rate_source'       => Move::RATE_MANUAL,
        'currency_rate_confirmed_by' => auth()->id(),
    ])->save();

    expect($question->keptRateText($foreign->getKey(), $company, $invoice->refresh()))
        ->toBe(__($lang.'.kept-by', ['rate' => $label, 'name' => auth()->user()->name]));
});

it('offers "Currency and rate" on a new invoice once the question is on', function () {
    $company = Company::query()->findOrFail(current_company_id());
    $foreign = AccountHelper::otherCurrency();
    allowSaleCurrencies($company, $foreign);
    AccountHelper::setCurrencyRate($foreign, 10.0, now()->toDateString());

    Livewire::test(CreateInvoice::class)
        ->assertActionVisible('askSaleCurrency')
        ->callAction('askSaleCurrency', data: ['currency_id' => $foreign->getKey(), 'rate' => 12.5])
        // The dialog's answer fills the required chip too.
        ->assertSet('data.sale_currency_chip', $foreign->getKey())
        ->assertSee(__('accounts::filament/resources/invoice/pages/create-invoice.sale-currency.kept', [
            'rate' => app(SaleCurrencyQuestion::class)->label(12.5, $company->currency, $foreign),
        ]));
});

it('skips the chips when the customer already has a default currency', function () {
    $company = Company::query()->findOrFail(current_company_id());
    $foreign = AccountHelper::otherCurrency();
    allowSaleCurrencies($company, $foreign);

    $customer = Partner::factory()->create(['company_id' => $company->getKey()]);
    $customer->forceFill(['default_currency_id' => $company->currency_id])->save();

    expect(app(SaleCurrencyQuestion::class)->shownAsChips($customer->getKey(), $company->getKey()))->toBeFalse()
        ->and(app(SaleCurrencyQuestion::class)->shownAsChips(null, $company->getKey()))->toBeTrue()
        ->and(app(SaleCurrencyQuestion::class)->choice($company->getKey(), 0, 12.5))->toBeNull();

    Livewire::test(CreateInvoice::class)
        ->fillForm(['partner_id' => $customer->getKey()])
        ->assertFormFieldHidden('sale_currency_chip')
        ->assertSet('defaultAction', null);
});

/**
 * Screens 1-3 (user, 2026-12-05): a company that sells in several
 * currencies is asked on every new invoice, with nothing preselected, and
 * the customer's currency is remembered so the question comes once.
 */
it('asks the currency on a new invoice when the company lists several, and refuses to save without one', function () {
    $company = Company::query()->findOrFail(current_company_id());
    $foreign = AccountHelper::otherCurrency();
    // The switch is off: the company's own list is enough.
    allowSaleCurrencies($company, $foreign, ask: false);

    $customer = Partner::factory()->create(['company_id' => $company->getKey()]);
    $before = Move::query()->withoutGlobalScopes()->count();

    Livewire::test(CreateInvoice::class)
        ->assertFormFieldVisible('sale_currency_chip')
        ->assertFormFieldHidden('currency_id')
        ->assertSet('data.sale_currency_chip', null)
        ->fillForm(['partner_id' => $customer->getKey()])
        ->call('create')
        ->assertHasFormErrors(['sale_currency_chip' => 'required'])
        ->assertSee(__('accounts::filament/resources/invoice/pages/create-invoice.sale-currency.choose-first'));

    expect(Move::query()->withoutGlobalScopes()->count())->toBe($before);

    // A company with no list and the switch off keeps the Currency list.
    DB::table('company_currencies')->where('company_id', $company->getKey())->delete();

    expect(app(SaleCurrencyQuestion::class)->sellsInSeveralCurrencies($company->getKey()))->toBeFalse();
});

it('marks the customer\'s last used currency on the chips without choosing it', function () {
    // User 2026-12-05 ("marked, still asked"): no tick box, nothing written
    // to the contact; the last invoice's currency is only a tag.
    $company = Company::query()->findOrFail(current_company_id());
    $foreign = AccountHelper::otherCurrency();
    allowSaleCurrencies($company, $foreign);
    AccountHelper::setCurrencyRate($foreign, 10.0, now()->toDateString());
    $question = app(SaleCurrencyQuestion::class);

    $customer = AccountHelper::partner();
    $customer->forceFill(['default_currency_id' => null])->save();

    expect($question->lastUsedCurrency($customer->getKey(), $company->getKey()))->toBeNull();

    AccountHelper::invoice(MoveType::OUT_INVOICE, $customer, null, ['currency_id' => $foreign->getKey()]);

    expect($question->lastUsedCurrency($customer->getKey(), $company->getKey()))->toBe($foreign->getKey())
        ->and($question->lastUsedCurrency(null, $company->getKey()))->toBeNull();

    Livewire::test(CreateInvoice::class)
        ->fillForm(['partner_id' => $customer->getKey()])
        ->assertFormFieldVisible('sale_currency_chip')
        ->assertSet('data.sale_currency_chip', null)
        ->assertSee(__('accounts::filament/resources/invoice/pages/create-invoice.sale-currency.last-used', ['currency' => $foreign->name]))
        ->call('create')
        ->assertHasFormErrors(['sale_currency_chip' => 'required']);

    expect($customer->refresh()->default_currency_id)->toBeNull();

    // A cancelled invoice is not "last used".
    AccountHelper::invoice(MoveType::OUT_INVOICE, $customer, null, [
        'currency_id' => (int) $company->currency_id,
        'state'       => MoveState::CANCEL,
    ]);

    expect($question->lastUsedCurrency($customer->getKey(), $company->getKey()))->toBe($foreign->getKey());
});

it('shows the customer\'s own currency, and Change brings the chips back', function () {
    $company = Company::query()->findOrFail(current_company_id());
    $foreign = AccountHelper::otherCurrency();
    allowSaleCurrencies($company, $foreign);
    AccountHelper::setCurrencyRate($foreign, 10.0, now()->toDateString());

    $customer = Partner::factory()->create(['company_id' => $company->getKey()]);
    $customer->forceFill(['default_currency_id' => $foreign->getKey()])->save();

    Livewire::test(CreateInvoice::class)
        ->fillForm(['partner_id' => $customer->getKey()])
        ->assertSee($ownCurrency = __('accounts::filament/resources/invoice/pages/create-invoice.sale-currency.contact-currency'))
        ->assertFormFieldHidden('sale_currency_chip')
        ->assertFormFieldHidden('currency_id')
        ->assertSet('data.currency_id', $foreign->getKey())
        ->call('changeSaleCurrency')
        ->assertSet('changingSaleCurrency', true)
        ->assertFormFieldVisible('sale_currency_chip')
        ->assertDontSee($ownCurrency)
        ->fillForm(['sale_currency_chip' => (int) $company->currency_id])
        ->call('create')
        ->assertHasNoFormErrors();

    $invoice = Move::query()->withoutGlobalScopes()->latest('id')->firstOrFail();

    // A one-off sale in the company currency; the customer keeps theirs.
    expect((int) $invoice->currency_id)->toBe((int) $company->currency_id)
        ->and((int) $customer->refresh()->default_currency_id)->toBe($foreign->getKey());
});

it('leaves the feed rate unpinned and asks nothing when the switch is off', function () {
    $company = Company::query()->findOrFail(current_company_id());
    $foreign = AccountHelper::otherCurrency();
    allowSaleCurrencies($company, $foreign);
    AccountHelper::setCurrencyRate($foreign, 10.0, now()->toDateString());

    Livewire::test(CreateInvoice::class)
        ->callAction('askSaleCurrency', data: ['currency_id' => $foreign->getKey(), 'rate' => 10.0])
        ->assertSet('saleCurrencyRate', null)
        ->assertSet('data.currency_id', $foreign->getKey());

    CompanySetting::withoutGlobalScopes()->where('company_id', $company->getKey())->update(['ask_sale_currency' => false]);

    expect(Livewire::test(CreateInvoice::class)->get('defaultAction'))->toBeNull();
});

it('reads the company and its currency once when the new invoice form opens', function () {
    // Sentry DEKAERP-2D (2026-11-30): the currency helper texts and the rate
    // field's visibility re-read the company and its currency on every
    // evaluation, about ten times per page. Seven before this fix in this
    // setup; what remains is one read each for the form, the page's question
    // and the chips.
    $company = Company::query()->findOrFail(current_company_id());
    $foreign = AccountHelper::otherCurrency();
    allowSaleCurrencies($company, $foreign);

    $companyReads = 0;
    DB::listen(function ($query) use (&$companyReads): void {
        if (str_contains($query->sql, 'from "companies" where "companies"."id" = ?')) {
            $companyReads++;
        }
    });

    Livewire::test(CreateInvoice::class)->assertFormFieldVisible('sale_currency_chip');

    expect($companyReads)->toBeLessThanOrEqual(4);
});
