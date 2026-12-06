<?php

namespace Systems365\Inventory\Filament\Clusters\Settings\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Models\Account;
use Systems365\Inventory\Models\CompanySetting;
use Systems365\Inventory\Models\ValuationLayer;
use Systems365\Inventory\Services\StockValuation;
use Systems365\PluginManager\Package;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\Clusters\Settings;

/**
 * Stock valuation for the current company (I1, 2026-12-01): shows whether
 * it is periodic or perpetual and switches it to perpetual, booking its
 * opening stock at cost.
 *
 * Active Super Admins only (I1-D3: staff switch a company after reviewing
 * its costs; a switch is a production data change the user approves).
 * canAccess() hides the page; the action asks again, because a Livewire call
 * can be replayed by anyone signed in. No Shield permission, like Zoho import.
 * The company is the one the admin is working in, never one from the request;
 * "All companies" mode has no company and refuses.
 */
class ManageStockValuation extends Page
{
    protected const LANG = 'inventories::filament/clusters/settings/pages/manage-stock-valuation';

    protected static ?string $cluster = Settings::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-scale';

    protected static string|\UnitEnum|null $navigationGroup = 'Inventory';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'inventory/stock-valuation';

    protected string $view = 'inventories::filament.clusters.settings.pages.manage-stock-valuation';

    public static function mayManage(?object $user): bool
    {
        return $user instanceof User && $user->is_active && $user->isSuperAdmin() && Package::isPluginInstalled('accounts');
    }

    public static function canAccess(): bool
    {
        return static::mayManage(auth()->user());
    }

    public static function getNavigationLabel(): string
    {
        return __(self::LANG.'.title');
    }

    public function getTitle(): string
    {
        return __(self::LANG.'.title');
    }

    /**
     * @return array{company: ?string, perpetual: bool, since: ?string, layers: int, value: float}
     */
    public function status(): array
    {
        $companyId = current_company_id();
        $settings = $companyId ? CompanySetting::forCompany($companyId) : null;

        return [
            'company'   => current_company()?->name,
            'perpetual' => (bool) $settings?->isPerpetual(),
            'since'     => $settings?->perpetual_since?->format('Y-m-d H:i'),
            'layers'    => $companyId ? ValuationLayer::withoutGlobalScopes()->where('company_id', $companyId)->count() : 0,
            'value'     => $companyId ? (float) ValuationLayer::withoutGlobalScopes()->where('company_id', $companyId)->sum('value') : 0.0,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('switchToPerpetual')
                ->label(__(self::LANG.'.switch.label'))
                ->icon('heroicon-o-arrow-path')
                ->visible(fn (): bool => ! $this->status()['perpetual'] && filled(current_company_id()))
                ->modalHeading(__(self::LANG.'.switch.label'))
                ->modalDescription(__(self::LANG.'.switch.description'))
                ->schema([
                    Select::make('stock_valuation_account_id')
                        ->label(__(self::LANG.'.switch.valuation'))
                        ->options(fn (): array => static::accountOptions())
                        ->default(fn (): ?int => static::accountNamed('Stock Valuation'))
                        ->searchable()
                        ->required(),
                    Select::make('stock_input_account_id')
                        ->label(__(self::LANG.'.switch.input'))
                        ->options(fn (): array => static::accountOptions())
                        ->default(fn (): ?int => static::accountNamed('Stock Interim (Received)'))
                        ->searchable()
                        ->required(),
                    Select::make('cost_of_goods_account_id')
                        ->label(__(self::LANG.'.switch.cost'))
                        ->options(fn (): array => static::accountOptions())
                        ->default(fn (): ?int => static::accountOfType(AccountType::EXPENSE_DIRECT_COST))
                        ->searchable()
                        ->required(),
                    Select::make('opening_account_id')
                        ->label(__(self::LANG.'.switch.opening'))
                        ->helperText(__(self::LANG.'.switch.opening-help'))
                        ->options(fn (): array => static::accountOptions())
                        ->default(fn (): ?int => static::accountOfType(AccountType::EQUITY_UNAFFECTED))
                        ->searchable()
                        ->required(),
                    DatePicker::make('opening_date')
                        ->label(__(self::LANG.'.switch.opening-date'))
                        ->helperText(__(self::LANG.'.switch.opening-date-help'))
                        ->default(now()->toDateString())
                        ->maxDate(now()->toDateString())
                        ->required(),
                ])
                ->action(function (array $data, StockValuation $valuation): void {
                    try {
                        if (! static::mayManage(auth()->user())) {
                            throw new AuthorizationException;
                        }

                        $companyId = current_company_id();

                        if (! $companyId) {
                            throw ValidationException::withMessages(['company' => __(self::LANG.'.switch.no-company')]);
                        }

                        $count = $valuation->switchToPerpetual(
                            $companyId,
                            (int) $data['stock_valuation_account_id'],
                            (int) $data['stock_input_account_id'],
                            (int) $data['cost_of_goods_account_id'],
                            (int) $data['opening_account_id'],
                            openingDate: Carbon::parse($data['opening_date']),
                        );

                        Notification::make()->success()
                            ->title(__(self::LANG.'.switch.done', ['count' => $count]))
                            ->send();
                    } catch (ValidationException $exception) {
                        Notification::make()->danger()->title(collect($exception->errors())->flatten()->first())->send();
                    } catch (AuthorizationException) {
                        Notification::make()->danger()->title(__(self::LANG.'.switch.refused'))->send();
                    }
                }),
        ];
    }

    /**
     * The current company's own active accounts, "code name".
     *
     * @return array<int, string>
     */
    protected static function accountOptions(): array
    {
        $companyId = current_company_id();

        if (! $companyId) {
            return [];
        }

        return Account::withoutGlobalScopes()
            ->where('deprecated', false)
            ->where(owned_by_company($companyId))
            ->orderBy('code')
            ->get(['id', 'code', 'name'])
            ->mapWithKeys(fn (Account $account): array => [$account->id => trim($account->code.' '.$account->name)])
            ->all();
    }

    protected static function accountNamed(string $name): ?int
    {
        $companyId = current_company_id();

        return $companyId ? Account::withoutGlobalScopes()
            ->where('deprecated', false)
            ->where(owned_by_company($companyId))
            ->where('name', $name)
            ->orderBy('code')
            ->value('id') : null;
    }

    protected static function accountOfType(AccountType $type): ?int
    {
        $companyId = current_company_id();

        return $companyId ? Account::withoutGlobalScopes()
            ->where('deprecated', false)
            ->where(owned_by_company($companyId))
            ->where('account_type', $type)
            ->orderBy('code')
            ->value('id') : null;
    }
}
