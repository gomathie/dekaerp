<?php

namespace Systems365\Account\Models;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Account\Casts\CompanyProperty;
use Systems365\Account\Database\Factories\ProductFactory;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Settings\DefaultAccountSettings;
use Systems365\Chatter\Traits\HasChatter;
use Systems365\Chatter\Traits\HasLogActivity;
use Systems365\Field\Traits\HasCustomFields;
use Systems365\Product\Enums\ProductType;
use Systems365\Product\Models\Product as BaseProduct;
use Systems365\Support\Models\Scopes\CompaniesScope;

class Product extends BaseProduct
{
    use HasChatter, HasCustomFields, HasLogActivity;

    public const ACTIVITY_PLAN_PLUGIN = 'accounts';

    public function __construct(array $attributes = [])
    {
        $this->mergeFillable([
            'property_account_income_id',
            'property_account_expense_id',
            'image',
            'service_type',
            'sale_line_warn',
            'expense_policy',
            'invoice_policy',
            'sale_line_warn_msg',
            'sales_ok',
            'purchase_ok',
        ]);

        parent::__construct($attributes);
    }

    /**
     * A new variant takes its parent's sales and purchase taxes and invoicing
     * policy. UF-047 (upstream #1928): Generate variants (in Products, which
     * cannot name Accounts) copied price and unit but no taxes, and tax lookup
     * reads only the variant's own, so every variant was sold without VAT.
     * Only fills what the variant does not have yet; the parent is read past
     * the scopes by key, and only taxes of the variant's own company or shared
     * ones are copied.
     */
    public static function inheritParentTaxes(BaseProduct $variant): void
    {
        if (! $variant->parent_id) {
            return;
        }

        $parent = static::withoutGlobalScopes()->find($variant->parent_id);
        $child = static::withoutGlobalScopes()->find($variant->id);

        if (! $parent || ! $child) {
            return;
        }

        $companyTaxes = fn ($relation) => $relation->withoutGlobalScopes()
            ->where(fn ($query) => $query->whereNull('accounts_taxes.company_id')
                ->when($child->company_id, fn ($q) => $q->orWhere('accounts_taxes.company_id', $child->company_id)))
            ->pluck('accounts_taxes.id')
            ->all();

        foreach (['productTaxes', 'supplierTaxes'] as $relation) {
            if ($child->{$relation}()->withoutGlobalScopes()->exists()) {
                continue;
            }

            $child->{$relation}()->syncWithoutDetaching($companyTaxes($parent->{$relation}()));
        }

        if (! $child->invoice_policy && $parent->invoice_policy) {
            static::withoutGlobalScopes()->whereKey($child->id)
                ->update(['invoice_policy' => $parent->getRawOriginal('invoice_policy')]);
        }
    }

    protected array $logAttributes = [
        'type',
        'name',
        'service_tracking',
        'reference',
        'barcode',
        'price',
        'cost',
        'volume',
        'weight',
        'description',
        'description_purchase',
        'description_sale',
        'enable_sales',
        'enable_purchase',
        'is_favorite',
        'is_configurable',
        'parent.name'   => 'Parent',
        'category.name' => 'Category',
        'company.name'  => 'Company',
        'creator.name'  => 'Creator',
    ];

    public function propertyAccountIncome(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'property_account_income_id')
            ->where('deprecated', false)
            ->whereNotIn('account_type', [
                AccountType::ASSET_RECEIVABLE,
                AccountType::LIABILITY_PAYABLE,
                AccountType::ASSET_CASH,
                AccountType::LIABILITY_CREDIT_CARD,
                AccountType::OFF_BALANCE,
            ]);
    }

    public function propertyAccountExpense(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'property_account_expense_id')
            ->where('deprecated', false)
            ->whereNotIn('account_type', [
                AccountType::ASSET_RECEIVABLE,
                AccountType::LIABILITY_PAYABLE,
                AccountType::ASSET_CASH,
                AccountType::LIABILITY_CREDIT_CARD,
                AccountType::OFF_BALANCE,
            ]);
    }

    /**
     * Per-company income and expense accounts. Named so CompanyProperty
     * can read a preloaded set instead of one query per product.
     */
    public function companyProperties(): HasMany
    {
        return $this->hasMany(ProductCompanyAccount::class, 'product_id');
    }

    public function companyAccountValue(string $field, ?int $companyId = null): mixed
    {
        return CompanyProperty::valueFor($this, ProductCompanyAccount::class, 'product_id', $field, $companyId);
    }

    public function getAccounts(?int $companyId = null): array
    {
        $settings = settings(DefaultAccountSettings::class);

        // Goods bought to resell are a cost of sales, not an office expense
        // (user, 2026-12-01). With no account on the product or its category,
        // they fell back to the general "Expenses" account with rent and fuel,
        // so gross margin could not be read. A company without a direct-cost
        // account keeps the old fallback. Posted lines keep their account
        // (UF-030), so this changes only lines not yet posted.
        $expenseFallback = $this->isGoods()
            ? (static::goodsCostAccountId($companyId) ?? $settings->expense_account_id)
            : $settings->expense_account_id;

        // Perpetual valuation (I1, 2026-12-01): in a company that records stock
        // value as goods move, a bill for stocked goods clears Stock Interim
        // (Received), which the receipt credited. Booking it to an expense too
        // would count the cost twice, once on the bill and again as cost of
        // goods sold on delivery. Inventory supplies the rule (Accounts does
        // not depend on Inventory); it answers null for everything else.
        $stockInputId = static::$stockInputAccountUsing
            ? (static::$stockInputAccountUsing)($this, $companyId ?: current_company_id())
            : null;

        return [
            'income'  => $this->resolveAccount('property_account_income_id', $settings->income_account_id, $companyId),
            'expense' => $stockInputId
                ? Account::withoutGlobalScopes()->find($stockInputId)
                : $this->resolveAccount('property_account_expense_id', $expenseFallback, $companyId),
        ];
    }

    /**
     * Set by Inventory: the Stock Interim (Received) account id for a stocked
     * product in a perpetual company, else null.
     *
     * @var (Closure(self, ?int): ?int)|null
     */
    public static ?Closure $stockInputAccountUsing = null;

    public function isGoods(): bool
    {
        return $this->type === ProductType::GOODS;
    }

    /**
     * The company's cost-of-goods-sold account: the one it chose on its
     * company page (user, 2026-12-07), else its first active direct-cost
     * account by code. A chosen account that was since retired, retyped or
     * is not the company's own is ignored, so goods never land on it.
     */
    public static function goodsCostAccountId(?int $companyId = null): ?int
    {
        $companyId = $companyId ?: current_company_id();

        if (! $companyId) {
            return null;
        }

        $accounts = static::goodsCostAccountsQuery($companyId);
        $chosenId = CompanySetting::forCompany($companyId)->goods_cost_account_id;

        if ($chosenId && (clone $accounts)->whereKey($chosenId)->exists()) {
            return $chosenId;
        }

        return $accounts->orderBy('code')->value('id');
    }

    /**
     * The active cost-of-sales accounts a company may use: the one rule for
     * the fallback above and for the choice on the company page.
     */
    public static function goodsCostAccountsQuery(int $companyId): Builder
    {
        return Account::withoutGlobalScopes()
            ->where('account_type', AccountType::EXPENSE_DIRECT_COST)
            ->where('deprecated', false)
            ->where(owned_by_company($companyId));
    }

    protected function resolveAccount(string $field, mixed $fallbackId, ?int $companyId): ?Account
    {
        $accountId = $this->companyAccountValue($field, $companyId)
            ?: ($this->parent_id ? $this->parent?->companyAccountValue($field, $companyId) : null)
            ?: $this->category?->accountFromHierarchy($field, $companyId)
            ?: Account::resolveForCompany($fallbackId, $companyId);

        return $accountId
            ? Account::withoutGlobalScope(CompaniesScope::class)->find($accountId)
            : null;
    }

    public function getAccountsFromFiscalPosition($fiscalPosition = null, ?int $companyId = null)
    {
        $accounts = $this->getAccounts($companyId);

        $fiscalPosition = $fiscalPosition ?? new FiscalPosition;

        $result = [];

        foreach ($accounts as $key => $account) {
            $result[$key] = $account ? $fiscalPosition->mapAccount($account) : null;
        }

        return $result;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function productTaxes()
    {
        return $this->belongsToMany(Tax::class, 'accounts_product_taxes', 'product_id', 'tax_id');
    }

    public function supplierTaxes()
    {
        return $this->belongsToMany(Tax::class, 'accounts_product_supplier_taxes', 'product_id', 'tax_id');
    }

    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }
}
