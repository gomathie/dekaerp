<?php

namespace Systems365\Security;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Systems365\Security\Filament\Resources\CompanyResource;
use Systems365\Security\Filament\Resources\CompanyResource\Pages\ViewCompany;
use Systems365\Security\Filament\Resources\CompanyResource\Schemas\AdministratorPanel;
use Systems365\Security\Models\Company as SecurityCompany;
use Systems365\Security\Models\User;
use Systems365\Security\Services\CompanyAdministratorAccount;
use Systems365\Security\Services\CompanyProvisioningStatus;
use Systems365\Security\Services\SeatCapacityService;
use Systems365\Security\Support\InvitationLanguage;
use Systems365\Support\Filament\Resources\CompanyResource\Support\CompanyOverviewCard;
use Systems365\Support\Filament\Resources\CompanyResource\Support\CompanySchemaRegistry;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;

/**
 * The "Administrator" section on the company form.
 *
 * Two jobs, both asked for by the user (2026-10-23): let a new company's
 * administrator be invited at an address of their own rather than the
 * company's shared mailbox, and let support see who administers an existing
 * company instead of searching the Users list for it. A third since
 * 2026-11-03 (user): set or reset the administrator's password, on create and
 * on edit, for clients who phone DEKA to have it done.
 *
 * Contributed through CompanySchemaRegistry rather than by overriding the
 * company form: `support` is the base plugin and must not reference `security`.
 * CompanyAdministratorInviter's docblock deferred the dedicated field because
 * "the company form is inherited and monolithic" - the registry is what removed
 * that obstacle.
 */
class CompanyAdminContributions
{
    /**
     * Guarded because schema-registry contributions accumulate and
     * packageBooted() can run more than once (the install flow and the test
     * bootstrapper both re-boot plugin providers), which would render the
     * section twice.
     */
    protected static bool $registered = false;

    public static function register(): void
    {
        if (static::$registered) {
            return;
        }

        static::$registered = true;

        CompanySchemaRegistry::form('main.after', fn (): array => [static::administratorSection()]);
        CompanySchemaRegistry::form('main.after', fn (): array => [static::accountTypeSection()]);
        CompanySchemaRegistry::form('main.after', fn (): array => [static::currenciesSection()]);

        // The companies list (user-approved design, 2026-12-10): account
        // before the plan (billing, 20), users after it, modules last
        // (plugin manager, 40).
        CompanySchemaRegistry::table('columns', fn (): array => [static::accountColumn()], 10);
        CompanySchemaRegistry::table('columns', fn (): array => [static::usersColumn()], 30);

        // The staff company page (user-approved design, 2026-12-10): the
        // users and setup cards on Overview, after plan (10) and modules (20),
        // and the Money tab.
        CompanySchemaRegistry::infolist('page.overview', fn (): array => [static::usersCard(), static::setupCard()], 30);
        CompanySchemaRegistry::infolist('page.money', fn (): array => [static::moneySection()], 10);
    }

    protected static function usersCard(): Section
    {
        $lang = 'security::filament/resources/company-page.cards.users';

        return CompanyOverviewCard::make(
            'users',
            __($lang.'.heading'),
            fn (SecurityCompany $record): string => __($lang.'.title', [
                'users'  => $record->users()->where('is_active', true)->count(),
                'admins' => app(CompanyAdministratorAccount::class)->administrators($record)->count(),
            ]),
            fn (SecurityCompany $record): ?string => ($names = app(CompanyAdministratorAccount::class)->administrators($record)->pluck('name')->take(3)->implode(', ')) !== ''
                ? __($lang.'.body', ['names' => $names])
                : __($lang.'.body-none'),
            __($lang.'.cta'),
            fn (SecurityCompany $record): string => ViewCompany::tabUrl($record, 'people'),
        );
    }

    /**
     * What still stops the company working well: nobody who can sign in
     * first (CompanyProvisioningStatus, the list's rule), then a missing
     * logo, which every printed document shows.
     */
    protected static function setupCard(): Section
    {
        $lang = 'security::filament/resources/company-page.cards.setup';
        $state = function (SecurityCompany $record): string {
            if (app(CompanyProvisioningStatus::class)->status($record) !== CompanyProvisioningStatus::ACTIVE) {
                return 'administrator';
            }

            return blank($record->partner?->avatar) ? 'logo' : 'ready';
        };

        return CompanyOverviewCard::make(
            'setup',
            __($lang.'.heading'),
            fn (SecurityCompany $record): string => __($lang.'.'.$state($record).'.title'),
            fn (SecurityCompany $record): string => __($lang.'.'.$state($record).'.body'),
            __($lang.'.cta'),
            fn (SecurityCompany $record): ?string => match ($state($record)) {
                'administrator' => ViewCompany::tabUrl($record, 'people'),
                'logo'          => CompanyResource::getUrl('edit', ['record' => $record]),
                default         => null,
            },
        );
    }

    /**
     * The company's currencies, read only; they are changed on the edit
     * page's Currencies section, which stays the one place that writes them.
     */
    protected static function moneySection(): Section
    {
        $lang = 'security::filament/resources/company-page.money';

        return Section::make(__($lang.'.title'))
            ->icon('heroicon-o-currency-dollar')
            ->schema([
                TextEntry::make('currency.full_name')
                    ->label(__($lang.'.default'))
                    ->placeholder('—'),
                TextEntry::make('permitted_currency_list')
                    ->label(__($lang.'.permitted'))
                    ->state(fn (Company $record): string => Currency::query()->active()->permittedFor($record->getKey())->orderBy('name')->pluck('name')->implode(', '))
                    ->placeholder('—'),
            ])
            ->columns(2);
    }

    /**
     * Commercial, or the test end date. Installation staff only, like the
     * account type section: a tenant has no use for it.
     */
    protected static function accountColumn(): TextColumn
    {
        $lang = 'security::filament/resources/company-list';

        return TextColumn::make('account_type')
            ->label(__($lang.'.columns.account'))
            ->visible(fn (): bool => static::administersInstallation())
            ->state(function (Company $record) use ($lang): string {
                if ($record->account_type !== 'test') {
                    return __($lang.'.account.commercial');
                }

                if (! $record->test_ends_at) {
                    return __($lang.'.account.test');
                }

                return __($record->test_ends_at->isPast() ? $lang.'.account.test-ended' : $lang.'.account.test-until', [
                    'date' => $record->test_ends_at->translatedFormat('j M Y'),
                ]);
            })
            ->badge()
            ->color(fn (Company $record): string => match (true) {
                $record->account_type !== 'test'        => 'gray',
                (bool) $record->test_ends_at?->isPast() => 'danger',
                default                                 => 'info',
            });
    }

    /**
     * Seats in use, and the limit when there is one. Counted by
     * SeatCapacityService, the same rule as the company form's billing
     * section, so the two never disagree.
     */
    protected static function usersColumn(): TextColumn
    {
        $lang = 'security::filament/resources/company-list';

        return TextColumn::make('seats_used')
            ->label(__($lang.'.columns.users'))
            ->visible(fn (): bool => static::administersInstallation())
            ->alignEnd()
            ->state(function (Company $record) use ($lang): string {
                $seats = app(SeatCapacityService::class);
                $used = $seats->usedSeats($record);
                $limit = $seats->limitFor($record);

                return $limit === null
                    ? (string) $used
                    : __($lang.'.users-of-limit', ['used' => $used, 'limit' => $limit]);
            });
    }

    public static function administratorSection(): Section
    {
        return Section::make(__('security::filament/contributions/company.administrator.title'))
            ->description(__('security::filament/contributions/company.administrator.description'))
            ->icon('heroicon-o-shield-check')
            ->visible(fn (): bool => static::administersInstallation())
            ->key('companyAdministratorSection', isInheritable: false)
            // Edit and view (user, 2026-11-22, A + B + C): a row per
            // administrator with its own actions, "Add administrator" here,
            // and pending invitations with Resend and Copy link. Supersedes
            // the 2026-11-03 email and password fields on edit, whose action
            // depended on which of them was filled.
            ->afterHeader([AdministratorPanel::addAction()])
            ->schema([
                Group::make(fn (?Company $record): array => AdministratorPanel::rows($record))
                    ->visibleOn(['edit', 'view']),

                // Create only. None of these is a company column: the create
                // page reads them from the form state.
                TextInput::make('administrator_email')
                    ->label(__('security::filament/contributions/company.administrator.fields.email'))
                    ->helperText(__('security::filament/contributions/company.administrator.fields.email-helper'))
                    ->email()
                    ->maxLength(255)
                    ->visibleOn('create')
                    ->dehydrated(false)
                    // Create falls back to the company's address.
                    ->placeholder(fn (Get $get): string => (string) $get('email'))
                    ->requiredWith('administrator_password'),

                // Clients phone DEKA to have their administrator's password set
                // or reset (user, 2026-11-03). Supersedes "passwords only on the
                // Users page"; the password is set by CompanyAdministratorAccount
                // and never emailed. Same rule as the Users page's change action.
                TextInput::make('administrator_password')
                    ->label(__('security::filament/contributions/company.administrator.fields.password'))
                    ->helperText(__('security::filament/contributions/company.administrator.fields.password-helper'))
                    ->password()
                    ->revealable()
                    ->rule(Password::default())
                    ->maxLength(255)
                    ->visibleOn('create')
                    ->dehydrated(false)
                    ->live(onBlur: true),

                // U145: the invitation email's language, chosen by the person
                // inviting (the invitee has no account yet). Invitation only.
                InvitationLanguage::field(fn (): ?int => null, 'administrator_language')
                    ->visible(fn (Get $get, string $operation): bool => $operation === 'create' && blank($get('administrator_password')))
                    ->dehydrated(false),

                // CR-4: only with a password. An invited administrator types
                // their own name when accepting; without this field a password
                // account was named after its mailbox. Create only: on edit the
                // person already exists and keeps the name they chose.
                TextInput::make('administrator_name')
                    ->label(__('security::filament/contributions/company.administrator.fields.name'))
                    ->maxLength(255)
                    ->visible(fn (Get $get, string $operation): bool => $operation === 'create' && filled($get('administrator_password')))
                    ->dehydrated(false),

                // On by default: a password someone else chose should be
                // replaced by its owner, and the RequirePasswordChange middleware
                // enforces it at their next sign-in.
                Toggle::make('administrator_must_change_password')
                    ->label(__('security::filament/contributions/company.administrator.fields.must-change-password'))
                    ->default(true)
                    ->visible(fn (Get $get, string $operation): bool => $operation === 'create'
                        && filled($get('administrator_password')))
                    ->dehydrated(false),
            ])
            ->columns(1);
    }

    /**
     * Extra transaction currencies (CR-6, 2026-11-13). Installation staff
     * choose them, not the company's own administrator (plan decision): a
     * hidden field is not saved by Filament, so a Company Admin's save cannot
     * change the list. Empty keeps every active currency available.
     */
    protected static function currenciesSection(): Section
    {
        return Section::make(__('security::filament/contributions/company.currencies.title'))
            ->description(__('security::filament/contributions/company.currencies.description'))
            ->icon('heroicon-o-currency-dollar')
            ->visible(fn (): bool => static::administersInstallation())
            ->schema([
                Select::make('permittedCurrencies')
                    ->label(__('security::filament/contributions/company.currencies.fields.permitted'))
                    ->relationship(
                        name: 'permittedCurrencies',
                        titleAttribute: 'full_name',
                        modifyQueryUsing: fn ($query) => $query->where('active', true),
                    )
                    // U142: staff type the ISO code ("USD"); `name` holds it,
                    // and searching the full name alone found nothing.
                    ->getOptionLabelFromRecordUsing(fn (Currency $record): string => $record->name.', '.$record->full_name)
                    ->multiple()
                    ->searchable(['name', 'full_name'])
                    ->preload()
                    // What the company sees right now (plan #10 MC-1, D-MC-1):
                    // an empty list allows every active currency, which was
                    // not visible anywhere and surprised TRACE365.
                    ->helperText(fn (?Company $record): ?string => $record?->exists
                        ? __('security::filament/contributions/company.currencies.fields.available', [
                            'list' => Currency::query()->active()->permittedFor($record->getKey())->orderBy('name')->pluck('name')->implode(', '),
                        ])
                        : null),
            ])
            ->collapsible()
            ->columns(1);
    }

    /**
     * Chosen once, at creation, by installation staff (D-SAAS-11). A tenant
     * Company Admin never sees it. The day count is only for a test account.
     */
    protected static function accountTypeSection(): Section
    {
        return Section::make(__('security::filament/contributions/company.account.title'))
            ->description(__('security::filament/contributions/company.account.description'))
            ->icon('heroicon-o-beaker')
            ->visible(fn (string $operation): bool => $operation === 'create' && static::administersInstallation())
            ->schema([
                Select::make('account_type')
                    ->label(__('security::filament/contributions/company.account.fields.type'))
                    ->options([
                        'commercial' => __('security::filament/contributions/company.account.fields.commercial'),
                        'test'       => __('security::filament/contributions/company.account.fields.test'),
                    ])
                    ->default('commercial')
                    ->required()
                    ->native(false)
                    ->live(),

                TextInput::make('test_days')
                    ->label(__('security::filament/contributions/company.account.fields.days'))
                    ->helperText(__('security::filament/contributions/company.account.fields.days-helper'))
                    ->integer()
                    ->minValue(1)
                    // U123: empty, the browser's own "fill out this field" bubble
                    // was the only sign why Create did nothing.
                    ->default(14)
                    ->required(fn (Get $get): bool => $get('account_type') === 'test')
                    ->visible(fn (Get $get): bool => $get('account_type') === 'test'),
            ])
            ->columns(1);
    }

    /**
     * Only an actor who administers the whole installation may see this.
     *
     * A company's own administrator has no business reading or reaching the
     * other administrators of their company through this section.
     */
    public static function administersInstallation(): bool
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return false;
        }

        return $user->isSuperAdmin() || $user->isMultiCompanyAdmin();
    }
}
