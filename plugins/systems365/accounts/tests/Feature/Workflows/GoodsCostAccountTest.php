<?php

use Systems365\Account\Enums\AccountType;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Category;
use Systems365\Account\Models\Product;
use Systems365\Account\Settings\DefaultAccountSettings;
use Systems365\Product\Enums\ProductType;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/AccountHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('accounts');

    AccountHelper::actingAsAdmin();

    $this->companyId = AccountHelper::company()->id;

    // A category with no accounts of its own, so the fallback is what decides.
    $this->categoryId = Category::query()->create(['name' => 'No accounts '.uniqid()])->id;
});

/**
 * User decision 2026-12-01: goods bought to resell are a cost of sales. With
 * no account on the product or its category they used to fall back to the
 * general "Expenses" account with office costs, so gross margin could not be
 * read. They now fall back to the company's cost-of-goods-sold account;
 * services keep the general expense account, and an account set on the
 * product still wins.
 */
it('books goods without their own account to cost of goods sold', function () {
    $goods = Product::query()->findOrFail(AccountHelper::product(['type' => ProductType::GOODS, 'category_id' => $this->categoryId])->id);

    $expense = $goods->getAccounts($this->companyId)['expense'];

    expect($expense)->not->toBeNull()
        ->and($expense->account_type)->toBe(AccountType::EXPENSE_DIRECT_COST)
        ->and($expense->id)->toBe(Product::goodsCostAccountId($this->companyId));
});

it('keeps services on the general expense account', function () {
    $service = Product::query()->findOrFail(AccountHelper::product(['type' => ProductType::SERVICE, 'category_id' => $this->categoryId])->id);

    expect($service->getAccounts($this->companyId)['expense']?->id)
        ->toBe(Account::resolveForCompany(settings(DefaultAccountSettings::class)->expense_account_id, $this->companyId));
});

it('lets an account set on the goods product win', function () {
    $own = AccountHelper::account('expense');
    $goods = AccountHelper::product(['type' => ProductType::GOODS, 'category_id' => $this->categoryId]);
    $goods->property_account_expense_id = $own->id;
    $goods->save();

    expect(Product::query()->findOrFail($goods->id)->getAccounts($this->companyId)['expense']?->id)->toBe($own->id);
});
