<?php

namespace Systems365\Account;

use Filament\Panel;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Systems365\Account\Casts\CompanyProperty;
use Systems365\Account\Console\Commands\CheckTaxDistributionLines;
use Systems365\Account\Console\Commands\SendInvoiceReminders;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Events\MovePaid;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Facades\Tax as TaxFacade;
use Systems365\Account\Filament\Resources\PartnerResource\Schemas\AccountPartnerSchema;
use Systems365\Account\Filament\Resources\ProductResource\Schemas\AccountProductSchema;
use Systems365\Account\Livewire\InvoiceSummary;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\CategoryCompanyAccount;
use Systems365\Account\Models\FiscalPosition;
use Systems365\Account\Models\Invoice;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\PartnerCompanyProperty;
use Systems365\Account\Models\Payment;
use Systems365\Account\Models\PaymentMethodLine;
use Systems365\Account\Models\PaymentTerm;
use Systems365\Account\Models\Product as AccountProduct;
use Systems365\Account\Models\ProductCompanyAccount;
use Systems365\Account\Models\Tax;
use Systems365\Account\Observers\CompanyObserver;
use Systems365\Account\Services\QuickPayment;
use Systems365\Account\Settings\DefaultAccountSettings;
use Systems365\Chatter\Services\ChatterCleanupService;
use Systems365\Partner\Filament\Resources\PartnerResource\Support\PartnerSchemaRegistry;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Product\Filament\Resources\ProductResource\Support\ProductSchemaRegistry;
use Systems365\Product\Models\Category;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Security\Services\PushNotifications;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Services\AppCapabilities;
use Systems365\Support\Services\SequenceService;

class AccountServiceProvider extends PackageServiceProvider
{
    public static string $name = 'accounts';

    public static string $viewNamespace = 'accounts';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasTranslations()
            ->hasRoutes(['api', 'web'])
            ->hasMigrations([
                '2025_01_29_044430_create_accounts_payment_terms_table',
                '2025_01_29_064646_create_accounts_payment_due_terms_table',
                '2025_01_29_134156_create_accounts_incoterms_table',
                '2025_01_29_134157_create_accounts_tax_groups_table',
                '2025_01_30_054952_create_accounts_accounts_table',
                '2025_01_30_054955_create_accounts_account_companies_table',
                '2025_01_30_061945_create_accounts_account_tags_table',
                '2025_01_30_083208_create_accounts_taxes_table',
                '2025_01_30_123324_create_accounts_tax_partition_lines_table',
                '2025_01_31_073645_create_accounts_journals_table',
                '2025_01_31_095921_create_accounts_journal_accounts_table',
                '2025_01_31_125419_create_accounts_tax_tax_relations_table',
                '2025_02_03_054613_create_accounts_account_taxes_table',
                '2025_02_03_055117_create_accounts_account_account_tags_table',
                '2025_02_03_055709_create_accounts_account_journals_table',
                '2025_02_03_121847_create_accounts_fiscal_positions_table',
                '2025_02_03_131858_create_accounts_fiscal_position_taxes_table',
                '2025_02_03_131860_create_accounts_fiscal_position_accounts_table',
                '2025_02_03_144139_create_accounts_cash_roundings_table',
                '2025_02_04_082243_alter_products_products_table',
                '2025_02_04_104958_create_accounts_product_taxes_table',
                '2025_02_04_111337_create_accounts_product_supplier_taxes_table',
                '2025_02_10_073440_create_accounts_reconciles_table',
                '2025_02_10_075022_create_accounts_payment_methods_table',
                '2025_02_10_075607_create_accounts_payment_method_lines_table',
                '2025_02_11_041318_create_accounts_bank_statements_table',
                '2025_02_11_055302_create_accounts_bank_statement_lines_table',
                '2025_02_11_055302_create_accounts_account_payments_table',
                '2025_02_11_055303_create_accounts_account_moves_table',
                '2025_02_11_071210_create_accounts_account_move_lines_table',
                '2025_02_11_100912_add_move_id_column_to_accounts_bank_statement_lines_table',
                '2025_02_11_115401_create_accounts_full_reconciles_table',
                '2025_02_11_120712_create_accounts_partial_reconciles_table',
                '2025_02_11_121630_add_columns_to_accounts_moves_table',
                '2025_02_11_121635_add_columns_to_accounts_account_payments_table',
                '2025_02_11_121635_add_columns_to_accounts_moves_lines_table',
                '2025_02_17_064828_create_accounts_payment_registers_table',
                '2025_02_17_070121_create_accounts_account_payment_register_move_lines_table',
                '2025_02_24_123300_add_additional_columns_to_partners_partners_table',
                '2025_02_24_124300_create_accounts_accounts_move_line_taxes_table',
                '2025_02_27_112520_create_accounts_accounts_move_reversals_table',
                '2025_02_27_132520_create_accounts_accounts_move_reversal_move_table',
                '2025_02_27_142520_create_accounts_accounts_move_reversal_new_move_table',
                '2025_02_28_142520_create_accounts_accounts_move_payment_table',
                '2025_04_10_053345_alter_accounts_account_moves_table',
                '2025_04_10_053349_alter_accounts_account_move_lines_table',
                '2025_08_11_043945_alter_accounts_reconciles_table',
                '2025_08_11_044151_alter_accounts_payments_methods_table',
                '2025_08_11_044258_alter_accounts_bank_statements_table',
                '2025_08_11_044445_alter_accounts_account_payments_table',
                '2025_08_11_044603_alter_accounts_bank_statement_lines_table',
                '2025_08_11_044842_alter_accounts_account_move_lines_table',
                '2025_08_11_044931_alter_accounts_partial_reconciles_table',
                '2025_08_04_062050_alter_accounts_taxes_table',
                '2025_08_01_091957_alter_accounts_payment_terms_table',
                '2025_10_23_082243_alter_products_categories_table',
                '2025_11_19_081920_alter_accounts_account_move_lines_table',
                '2025_12_09_103848_alter_accounts_payment_method_lines_table',
                '2025_12_16_074557_add_journal_id_in_accounts_accounts_move_reversals_table',
                '2026_01_15_060822_backfill_customer_and_supplier_rank_in_partners_table',
                '2026_02_16_063000_alter_partners_partners_table',
                '2026_02_25_044931_alter_accounts_full_reconciles_table',
                '2026_03_03_120000_alter_accounts_journals_bank_account_foreign_key',
                '2026_04_17_000001_add_parent_id_to_accounts_accounts_table',
                '2026_07_21_110000_fix_bank_cash_journal_default_accounts',
                '2026_07_21_120000_null_company_on_payment_terms',
                '2026_07_30_090000_create_products_product_company_accounts_table',
                '2026_07_30_120000_create_products_category_company_accounts_table',
                '2026_07_30_120001_create_partners_partner_company_properties_table',
                '2026_08_03_130000_seed_accounts_sequences',
                '2026_11_12_100000_create_accounts_lock_dates_table',
                '2026_11_13_000001_add_date_and_payment_to_accounts_bank_statement_lines',
                '2026_11_19_000001_backfill_payment_method_lines_for_bank_and_cash_journals',
                '2026_11_19_000002_set_up_accounting_for_companies_without_it',
                // Cash, Bank transfer and Mobile Money for every company (user, 2026-11-20).
                '2026_11_20_000001_provision_payment_ways_for_companies',
                // A contact's default currency (TRACE365, user 2026-11-23).
                '2026_11_23_000001_add_default_currency_to_partners_partners',
                // "Ask which currency each sale is in" (plan #10 MC-2, 2026-11-24).
                '2026_11_24_000001_add_sale_currency_question',
                // Remembered statement columns and balance check (plan #9 R-4, 2026-11-25).
                '2026_11_25_100001_add_statement_import_columns_to_accounts_journals',
                // Line labels longer than 255 characters (Zoho import, 2026-11-26).
                '2026_11_26_000001_widen_accounts_account_move_lines_name',
                // Expenses paid from a bank or cash journal (plan #10 Z1, 2026-11-26).
                '2026_11_26_100001_create_accounts_expenses_table',
                '2026_11_26_100002_add_amount_includes_tax_to_accounts_expenses',
                '2026_11_28_211147_add_invoice_reminders',
                // CR-6 repair: companies onboarded before v1.18.36 (2026-12-03).
                '2026_12_03_000001_set_up_accounting_for_companies_created_by_onboarding',
                // Invoice rate kept to 12 decimals: weak company currencies (2026-12-04).
                '2026_12_04_000001_widen_invoice_currency_rate_precision',
                // The company's chosen cost-of-goods-sold account (HiTrace, 2026-12-07).
                '2026_12_07_000001_add_goods_cost_account_to_accounts_company_settings',
                '2026_12_11_000001_create_accounts_invoice_follow_ups_table',
                '2026_12_11_000002_add_write_off_account_to_accounts_company_settings',
                // Invoice share links (invoice parity plan IZ-8).
                '2026_12_11_000003_create_accounts_invoice_share_links_table',
                // Driver collections, pending Mobile Money and cash handover (plan 11 WF-8).
                '2026_12_14_000001_add_driver_collection_columns',
                // Which price list priced the invoice (plan 09 PL-D8).
                '2026_12_14_000002_add_price_list_id_to_accounts_account_moves',
                // UF-044n: journal colours that are not #rrggbb blocked the edit form.
                '2026_12_17_000001_clear_invalid_journal_colors',
            ])
            ->runsMigrations()
            ->hasCommands([SendInvoiceReminders::class, CheckTaxDistributionLines::class])
            ->hasSettings([
                '2025_12_02_094021_create_accounts_default_accounts_settings',
                '2025_12_02_094021_create_accounts_taxes_settings',
                '2025_12_02_094021_create_customer_invoice_settings',
            ])
            ->runsSettings()
            ->hasDependencies([
                'products',
            ])
            ->hasSeeder('Systems365\\Account\\Database\Seeders\\DatabaseSeeder')
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->installDependencies()
                    ->runsMigrations()
                    ->runsSeeders();
            })
            ->hasUninstallCommand(function (UninstallCommand $command) {
                $command->endWith(function () {
                    ChatterCleanupService::purgeForModels([Move::class, Payment::class]);

                    SequenceService::purge(scopeModels: [Journal::class]);
                });
            });
    }

    /**
     * IZ-8 (invoice parity plan): anyone can call the invoice share page, so it is limited
     * per token and per address. The token is hashed into the key: the
     * plaintext is a live credential and does not belong in the cache store.
     */
    protected function registerInvoiceShareRateLimiter(): void
    {
        RateLimiter::for('invoice-share-link', fn (Request $request): array => [
            Limit::perMinute(30)->by('invoice-share-link:token:'.hash('sha256', (string) $request->route('token'))),
            Limit::perMinute(120)->by('invoice-share-link:ip:'.$request->ip()),
        ]);
    }

    public function packageBooted(): void
    {
        $this->app->booted(function (): void {
            // Package boot may repeat after installation; register once per application.
            if ($this->app->runningInConsole() && $this->app->bound(Schedule::class) && ! $this->app->bound('accounts.reminders.scheduled')) {
                $this->app->instance('accounts.reminders.scheduled', true);
                $this->app->make(Schedule::class)->command('invoices:send-reminders')->dailyAt('08:00')->withoutOverlapping();
            }
        });

        Livewire::component('invoice-summary', InvoiceSummary::class);

        $this->registerInvoiceShareRateLimiter();

        $this->registerCustomCss();

        $this->flushCompanyPropertiesOnSave();

        $this->contributeProductSchema();

        $this->inheritVariantTaxes();

        $this->contributePartnerSchema();

        $this->registerObservers();

        $this->registerAppCapabilities();

        $this->registerPaymentPush();
    }

    /**
     * Phone alert when a customer invoice is paid (2026-12-31), to the
     * people for whom the app shows invoices in that company (the
     * `accounting` flag: module on and invoice viewAny). The invoice number
     * only, never the amount or the customer. `id` is the invoice's id: the
     * event carries the invoice, and the app opens it.
     *
     * Once per application (container marker): packageBooted() can run
     * again, and a second listener would buzz every phone twice.
     */
    protected function registerPaymentPush(): void
    {
        if ($this->app->bound('accounts.payment-push')) {
            return;
        }

        $this->app->instance('accounts.payment-push', true);

        Event::listen(MovePaid::class, function (MovePaid $event): void {
            $move = $event->move;

            if ($move->move_type !== MoveType::OUT_INVOICE || ! $move->company_id) {
                return;
            }

            app(PushNotifications::class)->toFlag(
                (int) $move->company_id,
                'accounting',
                'payment',
                (int) $move->getKey(),
                'accounts::push.payment-received.title',
                'accounts::push.payment-received.body',
                ['invoice' => (string) $move->name],
            );
        });
    }

    /**
     * The mobile app's invoice flags (`GET /me`), from the rules the
     * invoice API and the Record payment button already apply. Keyed, so a
     * second boot replaces them.
     */
    protected function registerAppCapabilities(): void
    {
        $invoices = fn (User $user, int $companyId): bool => PluginEntitlement::enabledForCompany(static::$name, $companyId)
            && $user->can('viewAny', Invoice::class);

        AppCapabilities::flag('accounting', $invoices);

        // The web's one rule (QuickPayment::mayRecordPayment(), user
        // 2026-11-26) and the invoice update the pay endpoint asks: the app
        // offers Record payment only to someone both allow.
        AppCapabilities::flag('payments', fn (User $user, int $companyId): bool => $invoices($user, $companyId)
            && QuickPayment::mayRecordPayment()
            && $user->can('update_account_invoice'));
    }

    /**
     * UF-047 (upstream #1928): a variant made by Products' Generate variants
     * takes its parent's taxes here, because Products must not name Accounts.
     * Guarded per application (not a static flag), so a rebuilt test
     * application attaches it again.
     */
    protected function inheritVariantTaxes(): void
    {
        if (! Package::isPluginInstalled(static::$name) || $this->app->bound('accounts.variant-taxes.listening')) {
            return;
        }

        $this->app->instance('accounts.variant-taxes.listening', true);

        Event::listen('eloquent.created: *', function (string $event, array $payload): void {
            $model = $payload[0] ?? null;

            if ($model instanceof Product && $model->parent_id) {
                AccountProduct::inheritParentTaxes($model);
            }
        });
    }

    protected function flushCompanyPropertiesOnSave(): void
    {
        if (! Package::isPluginInstalled(static::$name)) {
            return;
        }

        Event::listen('eloquent.saved: *', function (string $event, array $payload): void {
            $model = $payload[0] ?? null;

            match (true) {
                $model instanceof Partner  => CompanyProperty::flush($model, PartnerCompanyProperty::class, 'partner_id'),
                $model instanceof Product  => CompanyProperty::flush($model, ProductCompanyAccount::class, 'product_id'),
                $model instanceof Category => CompanyProperty::flush($model, CategoryCompanyAccount::class, 'category_id'),
                default                    => null,
            };
        });
    }

    /**
     * Blocks changing a company's currency once journal items exist for it -
     * the entries would no longer match the company currency.
     */
    protected function registerObservers(): void
    {
        if (! Package::isPluginInstalled(static::$name)) {
            return;
        }

        Company::observe(CompanyObserver::class);

        CompanyCurrencyContributions::register();
    }

    /**
     * Schema registries are static and packageBooted() runs more than once
     * (install flow, test bootstrapper), so each contribution must register
     * once (AGENTS.md). Unguarded, the contact and product forms carried the
     * Accounting fields 82 times in a long test run, and the structure
     * snapshots recorded that (found 2026-11-22). Production boots once per
     * request, so users never saw it.
     */
    protected static bool $partnerSchemaContributed = false;

    protected static bool $productSchemaContributed = false;

    protected function contributePartnerSchema(): void
    {
        if (static::$partnerSchemaContributed || ! Package::isPluginInstalled(static::$name)) {
            return;
        }

        static::$partnerSchemaContributed = true;

        PartnerSchemaRegistry::form('sales.fields', fn () => AccountPartnerSchema::salesFields());
        PartnerSchemaRegistry::form('salesPurchase.append', fn () => AccountPartnerSchema::salesPurchaseAppend());
        PartnerSchemaRegistry::form('tabs.append', fn () => AccountPartnerSchema::invoicingTab(), 10);
        PartnerSchemaRegistry::form('tabs.append', fn () => AccountPartnerSchema::internalNotesTab(), 20);

        PartnerSchemaRegistry::infolist('sales.fields', fn () => AccountPartnerSchema::salesEntries());
        PartnerSchemaRegistry::infolist('salesPurchase.append', fn () => AccountPartnerSchema::salesPurchaseAppendInfolist());
        PartnerSchemaRegistry::infolist('tabs.append', fn () => AccountPartnerSchema::invoicingTabInfolist(), 10);
        PartnerSchemaRegistry::infolist('tabs.append', fn () => AccountPartnerSchema::internalNotesTabInfolist(), 20);

        Partner::contributeFillable([
            'message_bounce',
            'supplier_rank',
            'customer_rank',
            'invoice_warning',
            'autopost_bills',
            'credit_limit',
            'ignore_abnormal_invoice_date',
            'ignore_abnormal_invoice_amount',
            'invoice_sending_method',
            'invoice_edi_format_store',
            'trust',
            'invoice_warn_msg',
            'debit_limit',
            'peppol_endpoint',
            'peppol_eas',
            'sale_warn',
            'comment',
            'sale_warn_msg',
            'property_account_payable_id',
            'property_account_receivable_id',
            'property_account_position_id',
            'property_payment_term_id',
            'property_supplier_payment_term_id',
            'property_outbound_payment_method_line_id',
            'property_inbound_payment_method_line_id',
            'default_currency_id',
        ]);

        Partner::contributeCasts([
            'property_account_payable_id'              => CompanyProperty::class.':'.PartnerCompanyProperty::class.',partner_id',
            'property_account_receivable_id'           => CompanyProperty::class.':'.PartnerCompanyProperty::class.',partner_id',
            'property_account_position_id'             => CompanyProperty::class.':'.PartnerCompanyProperty::class.',partner_id',
            'property_payment_term_id'                 => CompanyProperty::class.':'.PartnerCompanyProperty::class.',partner_id',
            'property_supplier_payment_term_id'        => CompanyProperty::class.':'.PartnerCompanyProperty::class.',partner_id',
            'property_inbound_payment_method_line_id'  => CompanyProperty::class.':'.PartnerCompanyProperty::class.',partner_id',
            'property_outbound_payment_method_line_id' => CompanyProperty::class.':'.PartnerCompanyProperty::class.',partner_id',
        ]);

        Partner::resolveRelationUsing(CompanyProperty::RELATION, fn (Partner $partner) => $partner->hasMany(
            PartnerCompanyProperty::class,
            'partner_id',
        ));

        PartnerSchemaRegistry::eagerLoad([CompanyProperty::RELATION]);

        Partner::resolveRelationUsing('propertyAccountPayable', fn (Partner $partner) => $partner->belongsTo(Account::class, 'property_account_payable_id'));
        Partner::resolveRelationUsing('propertyAccountReceivable', fn (Partner $partner) => $partner->belongsTo(Account::class, 'property_account_receivable_id'));
        Partner::resolveRelationUsing('propertyAccountPosition', fn (Partner $partner) => $partner->belongsTo(FiscalPosition::class, 'property_account_position_id'));
        Partner::resolveRelationUsing('propertyPaymentTerm', fn (Partner $partner) => $partner->belongsTo(PaymentTerm::class, 'property_payment_term_id'));
        Partner::resolveRelationUsing('propertySupplierPaymentTerm', fn (Partner $partner) => $partner->belongsTo(PaymentTerm::class, 'property_supplier_payment_term_id'));
        Partner::resolveRelationUsing('propertyOutboundPaymentMethodLine', fn (Partner $partner) => $partner->belongsTo(PaymentMethodLine::class, 'property_outbound_payment_method_line_id'));
        Partner::resolveRelationUsing('propertyInboundPaymentMethodLine', fn (Partner $partner) => $partner->belongsTo(PaymentMethodLine::class, 'property_inbound_payment_method_line_id'));
        // The contact's default currency (DocumentCurrency, TRACE365 2026-11-23).
        Partner::resolveRelationUsing('defaultCurrency', fn (Partner $partner) => $partner->belongsTo(Currency::class, 'default_currency_id'));
    }

    protected function contributeProductSchema(): void
    {
        if (static::$productSchemaContributed || ! Package::isPluginInstalled(static::$name)) {
            return;
        }

        static::$productSchemaContributed = true;

        ProductSchemaRegistry::form('right.pricing.fields', fn () => AccountProductSchema::taxFields());
        ProductSchemaRegistry::form('left.append', fn () => AccountProductSchema::policySection());
        ProductSchemaRegistry::form('hidden', fn () => AccountProductSchema::hiddenFields());
        ProductSchemaRegistry::eagerLoad(['productTaxes', 'supplierTaxes', CompanyProperty::RELATION]);

        ProductSchemaRegistry::companyDefaultFields([
            'property_account_income_id' => fn (?int $companyId) => Account::resolveForCompany(
                settings(DefaultAccountSettings::class)->income_account_id,
                $companyId,
            ),
            'property_account_expense_id' => fn (?int $companyId) => Account::resolveForCompany(
                settings(DefaultAccountSettings::class)->expense_account_id,
                $companyId,
            ),
        ]);

        ProductSchemaRegistry::companyDependentFields([
            'accounts_product_taxes'          => Tax::class,
            'accounts_product_supplier_taxes' => Tax::class,
            'property_account_income_id'      => Account::class,
            'property_account_expense_id'     => Account::class,
        ]);

        Product::contributeFillable([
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

        Product::resolveRelationUsing('productTaxes', fn (Product $product) => $product->belongsToMany(
            Tax::class,
            'accounts_product_taxes',
            'product_id',
            'tax_id',
        ));

        Product::resolveRelationUsing('supplierTaxes', fn (Product $product) => $product->belongsToMany(
            Tax::class,
            'accounts_product_supplier_taxes',
            'product_id',
            'tax_id',
        ));

        Product::contributeCasts([
            'property_account_income_id'  => CompanyProperty::class.':'.ProductCompanyAccount::class.',product_id',
            'property_account_expense_id' => CompanyProperty::class.':'.ProductCompanyAccount::class.',product_id',
        ]);

        Product::resolveRelationUsing(CompanyProperty::RELATION, fn (Product $product) => $product->hasMany(
            ProductCompanyAccount::class,
            'product_id',
        ));

        Category::contributeCasts([
            'property_account_income_id'       => CompanyProperty::class.':'.CategoryCompanyAccount::class.',category_id',
            'property_account_expense_id'      => CompanyProperty::class.':'.CategoryCompanyAccount::class.',category_id',
            'property_account_down_payment_id' => CompanyProperty::class.':'.CategoryCompanyAccount::class.',category_id',
        ]);

        Category::resolveRelationUsing(CompanyProperty::RELATION, fn (Category $category) => $category->hasMany(
            CategoryCompanyAccount::class,
            'category_id',
        ));

        Product::resolveRelationUsing('propertyAccountIncome', fn (Product $product) => $product->belongsTo(
            Account::class,
            'property_account_income_id',
        )
            ->where('deprecated', false)
            ->whereNotIn('account_type', [
                AccountType::ASSET_RECEIVABLE,
                AccountType::LIABILITY_PAYABLE,
                AccountType::ASSET_CASH,
                AccountType::LIABILITY_CREDIT_CARD,
                AccountType::OFF_BALANCE,
            ]));

        Product::resolveRelationUsing('propertyAccountExpense', fn (Product $product) => $product->belongsTo(
            Account::class,
            'property_account_expense_id',
        )
            ->where('deprecated', false)
            ->whereNotIn('account_type', [
                AccountType::ASSET_RECEIVABLE,
                AccountType::LIABILITY_PAYABLE,
                AccountType::ASSET_CASH,
                AccountType::LIABILITY_CREDIT_CARD,
                AccountType::OFF_BALANCE,
            ]));
    }

    public function registerCustomCss(): void
    {
        FilamentAsset::register([
            Css::make('accounts', __DIR__.'/../resources/dist/accounts.css'),
        ], 'accounts');
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(AccountPlugin::make());
        });

        $loader = AliasLoader::getInstance();

        $loader->alias('tax', TaxFacade::class);
        $loader->alias('account', AccountFacade::class);

        $this->app->singleton('tax', TaxManager::class);
        $this->app->singleton('account', AccountManager::class);
    }
}
