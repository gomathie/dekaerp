<?php

namespace Systems365\Account;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;
use Systems365\Account\Models\CompanySetting;
use Systems365\Account\Models\Product;
use Systems365\Account\Services\BaseCurrencyChange;
use Systems365\Account\Services\QuickPayment;
use Systems365\Support\Filament\Resources\CompanyResource\Support\CompanySchemaRegistry;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;

/**
 * "Change base currency" on the company edit page (D-CR-4, 2026-11-13).
 *
 * The plain currency field stays refused by CompanyObserver once entries
 * exist; this action is the only way past it, and every rule lives in
 * BaseCurrencyChange. Contributed through CompanySchemaRegistry because
 * `support` must not reference `accounts`.
 */
class CompanyCurrencyContributions
{
    /**
     * Registry contributions accumulate and packageBooted() can run more than
     * once, which would render the section twice.
     */
    protected static bool $registered = false;

    public static function register(): void
    {
        if (static::$registered) {
            return;
        }

        static::$registered = true;

        CompanySchemaRegistry::form('main.after', fn (): array => [static::baseCurrencySection()]);
        CompanySchemaRegistry::form('main.after', fn (): array => [static::saleCurrencySection()]);
        CompanySchemaRegistry::form('main.after', fn (): array => [static::goodsCostSection()]);
        CompanySchemaRegistry::form('main.after', fn (): array => [static::writeOffSection()]);
    }

    /**
     * "Ask which currency each sale is in" (plan #10 MC-2, TRACE365, user
     * 2026-11-24). A company's own working preference, so whoever may edit
     * the company may set it. Not a company column: dehydrated(false) keeps
     * it out of the company's attributes, and the row is written to
     * accounts_company_settings (never the default-company fallback store).
     */
    protected static function saleCurrencySection(): Section
    {
        return Section::make(__('accounts::filament/contributions/company.sale-currency.title'))
            ->description(__('accounts::filament/contributions/company.sale-currency.description'))
            ->icon('heroicon-o-question-mark-circle')
            ->visible(fn (string $operation): bool => $operation === 'edit')
            ->schema([
                Toggle::make('ask_sale_currency')
                    ->label(__('accounts::filament/contributions/company.sale-currency.field'))
                    ->helperText(__('accounts::filament/contributions/company.sale-currency.helper'))
                    ->dehydrated(false)
                    ->afterStateHydrated(fn (Toggle $component, ?Company $record) => $component->state(
                        $record ? CompanySetting::forCompany($record->getKey())->ask_sale_currency : false,
                    ))
                    ->saveRelationshipsUsing(function (?Company $record, $state): void {
                        if (! $record instanceof Company) {
                            return;
                        }

                        CompanySetting::withoutGlobalScopes()->updateOrCreate(
                            ['company_id' => $record->getKey()],
                            ['ask_sale_currency' => (bool) $state],
                        );
                    }),
            ])
            ->collapsible();
    }

    /**
     * The account that takes the cost of goods bought to resell when neither
     * the product nor its category names one (user, 2026-12-07, HiTrace). A
     * company's own choice, kept in accounts_company_settings like the switch
     * above. The list and the save both go through
     * Product::goodsCostAccountsQuery(), so only the company's own active
     * cost-of-sales accounts can be chosen: a submitted id from another
     * company's chart is dropped, not stored.
     */
    protected static function goodsCostSection(): Section
    {
        return Section::make(__('accounts::filament/contributions/company.goods-cost.title'))
            ->description(__('accounts::filament/contributions/company.goods-cost.description'))
            ->icon('heroicon-o-archive-box')
            ->visible(fn (string $operation): bool => $operation === 'edit')
            ->schema([
                Select::make('goods_cost_account_id')
                    ->label(__('accounts::filament/contributions/company.goods-cost.field'))
                    ->helperText(__('accounts::filament/contributions/company.goods-cost.helper'))
                    ->options(fn (?Company $record): array => $record
                        ? Product::goodsCostAccountsQuery($record->getKey())
                            ->orderBy('code')
                            ->get()
                            ->mapWithKeys(fn ($account): array => [$account->id => trim($account->code.' '.$account->name)])
                            ->all()
                        : [])
                    ->searchable()
                    ->dehydrated(false)
                    ->afterStateHydrated(fn (Select $component, ?Company $record) => $component->state(
                        $record ? CompanySetting::forCompany($record->getKey())->goods_cost_account_id : null,
                    ))
                    ->saveRelationshipsUsing(function (?Company $record, $state): void {
                        if (! $record instanceof Company) {
                            return;
                        }

                        $accountId = $state && Product::goodsCostAccountsQuery($record->getKey())->whereKey((int) $state)->exists()
                            ? (int) $state
                            : null;

                        $setting = CompanySetting::withoutGlobalScopes()->firstOrNew(['company_id' => $record->getKey()]);
                        $setting->forceFill(['goods_cost_account_id' => $accountId])->save();
                    }),
            ])
            ->collapsible();
    }

    /**
     * The account Write off posts to (invoice parity plan IZ-D3, user 2026-12-11): set
     * once per company here, only shown in the write-off dialog, so every
     * write-off of a company lands on the same account. Kept in
     * accounts_company_settings (never the default-company fallback store).
     * The list and the save both go through QuickPayment::expenseAccounts(),
     * so a submitted id from another company's chart, or a non-expense
     * account, is dropped, not stored.
     */
    protected static function writeOffSection(): Section
    {
        return Section::make(__('accounts::filament/contributions/company.write-off.title'))
            ->description(__('accounts::filament/contributions/company.write-off.description'))
            ->icon('heroicon-o-scissors')
            ->visible(fn (string $operation): bool => $operation === 'edit')
            ->schema([
                Select::make('write_off_account_id')
                    ->label(__('accounts::filament/contributions/company.write-off.field'))
                    ->helperText(__('accounts::filament/contributions/company.write-off.helper'))
                    ->options(fn (?Company $record): array => $record ? QuickPayment::expenseAccounts($record->getKey()) : [])
                    ->searchable()
                    ->dehydrated(false)
                    ->afterStateHydrated(fn (Select $component, ?Company $record) => $component->state(
                        $record ? CompanySetting::forCompany($record->getKey())->write_off_account_id : null,
                    ))
                    ->saveRelationshipsUsing(function (?Company $record, $state): void {
                        if (! $record instanceof Company) {
                            return;
                        }

                        $accountId = $state && array_key_exists((int) $state, QuickPayment::expenseAccounts($record->getKey()))
                            ? (int) $state
                            : null;

                        $setting = CompanySetting::withoutGlobalScopes()->firstOrNew(['company_id' => $record->getKey()]);
                        $setting->forceFill(['write_off_account_id' => $accountId])->save();
                    }),
            ])
            ->collapsible();
    }

    protected static function baseCurrencySection(): Section
    {
        return Section::make(__('accounts::filament/contributions/company.base-currency.title'))
            ->description(__('accounts::filament/contributions/company.base-currency.description'))
            ->icon('heroicon-o-banknotes')
            ->visible(fn (string $operation): bool => $operation === 'edit' && BaseCurrencyChange::mayChange(Auth::guard('web')->user()))
            ->schema([
                Actions::make([
                    Action::make('changeBaseCurrency')
                        ->label(__('accounts::filament/contributions/company.base-currency.action'))
                        ->icon('heroicon-o-arrows-right-left')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading(__('accounts::filament/contributions/company.base-currency.action'))
                        ->modalDescription(fn (?Company $record): string => __(
                            'accounts::filament/contributions/company.base-currency.warning',
                            ['count' => $record ? app(BaseCurrencyChange::class)->postedEntryCount($record) : 0],
                        ))
                        ->schema([
                            Select::make('currency_id')
                                ->label(__('accounts::filament/contributions/company.base-currency.fields.currency'))
                                ->options(fn (): array => Currency::query()->where('active', true)->orderBy('name')->pluck('full_name', 'id')->all())
                                ->searchable()
                                ->required(),
                            Textarea::make('reason')
                                ->label(__('accounts::filament/contributions/company.base-currency.fields.reason'))
                                ->maxLength(1000),
                        ])
                        ->action(function (array $data, ?Company $record): void {
                            if (! $record instanceof Company) {
                                return;
                            }

                            app(BaseCurrencyChange::class)->change($record, (int) $data['currency_id'], (string) ($data['reason'] ?? ''));

                            Notification::make()
                                ->success()
                                ->title(__('accounts::filament/contributions/company.base-currency.changed'))
                                ->send();
                        }),
                ]),
            ])
            ->collapsible()
            ->collapsed();
    }
}
