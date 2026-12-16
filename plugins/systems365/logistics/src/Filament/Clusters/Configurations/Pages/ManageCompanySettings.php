<?php

namespace Systems365\Logistics\Filament\Clusters\Configurations\Pages;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Journal;
use Systems365\Logistics\Enums\CapacityCheck;
use Systems365\Logistics\Enums\DocumentCheck;
use Systems365\Logistics\Enums\OffRoadCheck;
use Systems365\Logistics\Enums\RoutingSource;
use Systems365\Logistics\Exceptions\RoutingRefused;
use Systems365\Logistics\Filament\Clusters\Configurations;
use Systems365\Logistics\Models\CompanySetting;
use Systems365\Logistics\Models\ServiceType;
use Systems365\Logistics\Routing\GeoapifyRoutingProvider;
use Systems365\Logistics\Routing\RoutingSettings;
use Systems365\Logistics\Services\CompanyProvisioner;
use Systems365\Logistics\Services\StopLinkService;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;

/**
 * Logistics settings of the current company, including the per-company switch.
 *
 * Reachable while Logistics is off (that's where it is switched on); guarded by
 * the page permission page_logistics_manage_company_settings and, since U136
 * (2026-12-10), by the company's Logistics grant: a plan without Logistics
 * must not reach the switch.
 */
class ManageCompanySettings extends Page
{
    use ChecksPagePermission;
    use HasPageShield;

    /**
     * Replaces HasPageShield's canAccess(), so the permission is checked here
     * as well (see ChecksPagePermission).
     */
    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('logistics') && static::hasPagePermission();
    }

    protected static ?string $cluster = Configurations::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'settings';

    protected static string $lang = 'logistics::filament/clusters/configurations/pages/manage-company-settings';

    public ?array $data = [];

    protected static function getPagePermission(): ?string
    {
        return 'page_logistics_manage_company_settings';
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public function getTitle(): string
    {
        return __(static::$lang.'.title');
    }

    public function getSubheading(): ?string
    {
        $company = $this->company();

        return $company
            ? __(static::$lang.'.subheading', ['company' => $company->name])
            : __(static::$lang.'.no-company');
    }

    public function mount(): void
    {
        $this->form->fill($this->currentValues());
    }

    public function form(Schema $schema): Schema
    {
        $companyId = $this->company()?->id;

        return $schema
            ->statePath('data')
            ->disabled(! $companyId)
            ->components([
                Section::make(__(static::$lang.'.sections.status'))
                    ->compact()
                    ->schema([
                        TextEntry::make('status')
                            ->hiddenLabel()
                            ->state(fn (): string => $this->setting()?->is_enabled
                                ? __(static::$lang.'.status.enabled')
                                : __(static::$lang.'.status.disabled'))
                            ->badge()
                            ->color(fn (): string => $this->setting()?->is_enabled ? 'success' : 'gray'),
                        TextEntry::make('readiness')
                            ->label(__(static::$lang.'.readiness.label'))
                            ->state(fn (): array => $this->readinessMessages() ?: [__(static::$lang.'.readiness.ok')])
                            ->listWithLineBreaks()
                            ->bulleted()
                            ->color(fn (): string => $this->readinessMessages() ? 'warning' : 'success'),
                    ]),

                Section::make(__(static::$lang.'.sections.delivery'))
                    ->compact()
                    ->columns(2)
                    ->schema([
                        Toggle::make('require_pod_for_delivery')
                            ->label(__(static::$lang.'.fields.require-pod-for-delivery')),
                        Toggle::make('require_pod_photo')
                            ->label(__(static::$lang.'.fields.require-pod-photo')),
                        Toggle::make('capture_driver_on_pod')
                            ->label(__(static::$lang.'.fields.capture-driver-on-pod'))
                            ->helperText(__(static::$lang.'.fields.capture-driver-on-pod-help')),
                        Toggle::make('capture_recipient_id')
                            ->label(__(static::$lang.'.fields.capture-recipient-id'))
                            ->helperText(__(static::$lang.'.fields.capture-recipient-id-help')),
                        // A fixed set rather than free text: the value is how
                        // long a credential that travels in a URL stays usable,
                        // so it is a deliberate choice from sensible options,
                        // not a number to mistype.
                        Select::make('stop_link_ttl_hours')
                            ->label(__(static::$lang.'.fields.stop-link-ttl-hours'))
                            ->helperText(__(static::$lang.'.fields.stop-link-ttl-hours-help'))
                            ->options(StopLinkService::ttlOptions())
                            ->default(24)
                            ->selectablePlaceholder(false)
                            ->required(),
                        TextInput::make('stop_link_rate_limit')
                            ->label(__(static::$lang.'.fields.stop-link-rate-limit'))
                            ->helperText(__(static::$lang.'.fields.stop-link-rate-limit-help'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(600)
                            ->placeholder((string) config('logistics.stop_link.per_token_per_minute')),
                    ]),

                Section::make(__(static::$lang.'.sections.operations'))
                    ->compact()
                    ->columns(2)
                    ->schema([
                        Select::make('default_service_type_id')
                            ->label(__(static::$lang.'.fields.default-service-type'))
                            ->options(fn (): array => ServiceType::query()->active()->orderBy('sort')->pluck('name', 'id')->all()),
                        Select::make('capacity_check')
                            ->label(__(static::$lang.'.fields.capacity-check'))
                            ->options(CapacityCheck::class)
                            ->required()
                            ->native(false),
                        TextInput::make('overdue_grace_minutes')
                            ->label(__(static::$lang.'.fields.overdue-grace-minutes'))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->required(),
                        TextInput::make('free_waiting_minutes')
                            ->label(__(static::$lang.'.fields.free-waiting-minutes'))
                            ->helperText(__(static::$lang.'.fields.free-waiting-minutes-helper'))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->required(),
                    ]),

                // WP-25: the off-the-road dispatch check (K3) and the working
                // time productive time is measured against (K4).
                Section::make(__(static::$lang.'.fleet.section'))
                    ->description(__(static::$lang.'.fleet.description'))
                    ->compact()
                    ->columns(3)
                    ->schema([
                        Select::make('off_road_check')
                            ->label(__(static::$lang.'.fleet.off-road-check'))
                            ->helperText(__(static::$lang.'.fleet.off-road-check-help'))
                            ->options(OffRoadCheck::class)
                            ->required()
                            ->native(false),
                        // WP-14 (D17): expired vehicle or driver papers.
                        Select::make('document_check')
                            ->label(__(static::$lang.'.fleet.document-check'))
                            ->helperText(__(static::$lang.'.fleet.document-check-help'))
                            ->options(DocumentCheck::class)
                            ->required()
                            ->native(false),
                        TextInput::make('working_days_per_week')
                            ->label(__(static::$lang.'.fleet.working-days-per-week'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(7)
                            ->required(),
                        TextInput::make('working_hours_per_day')
                            ->label(__(static::$lang.'.fleet.working-hours-per-day'))
                            ->numeric()
                            ->minValue(0.5)
                            ->maxValue(24)
                            ->step(0.5)
                            ->required(),
                    ]),

                // WP-16: what the company's customers are told about their
                // shipments. SMS goes only through the company's own provider
                // (D16), never DEKA's.
                Section::make(__(static::$lang.'.notifications-section.section'))
                    ->description(__(static::$lang.'.notifications-section.description'))
                    ->compact()
                    ->columns(2)
                    ->schema([
                        Toggle::make('notify_customer_email')
                            ->label(__(static::$lang.'.notifications-section.email')),
                        Toggle::make('notify_customer_sms')
                            ->label(__(static::$lang.'.notifications-section.sms'))
                            ->helperText(__(static::$lang.'.notifications-section.sms-help')),
                    ]),

                // WP-18 (D18): where planned distance and ETAs come from.
                Section::make(__('logistics::routing.settings.section'))
                    ->description(__('logistics::routing.settings.description'))
                    ->compact()
                    ->columns(2)
                    ->schema([
                        Select::make('routing_provider')
                            ->label(__('logistics::routing.settings.provider'))
                            ->options(RoutingSource::class)
                            ->required()
                            ->live()
                            ->native(false),
                        TextInput::make('routing_options.base_url')
                            ->label(__('logistics::routing.settings.osrm-url'))
                            ->helperText(__('logistics::routing.settings.osrm-url-help'))
                            ->placeholder(fn (): ?string => filled(config('logistics.routing.osrm_url'))
                                ? __('logistics::routing.settings.platform-server')
                                : 'https://')
                            ->url()
                            ->maxLength(255)
                            ->visible(fn ($get): bool => static::routingProviderIs($get, RoutingSource::OSRM)),
                        // The key is never sent back to the browser: the field
                        // always starts empty, and empty keeps the saved key.
                        TextInput::make('routing_options.api_key')
                            ->label(__('logistics::routing.settings.geoapify-key'))
                            ->helperText(fn (): string => __('logistics::routing.settings.geoapify-key-help'))
                            ->placeholder(fn (): ?string => $this->hasOwnGeoapifyKey()
                                ? __('logistics::routing.settings.geoapify-key-saved')
                                : (filled(config('logistics.routing.geoapify_key')) ? __('logistics::routing.settings.geoapify-platform-key') : null))
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->maxLength(128)
                            ->visible(fn ($get): bool => static::routingProviderIs($get, RoutingSource::GEOAPIFY)),
                        Select::make('routing_options.mode')
                            ->label(__('logistics::routing.settings.geoapify-mode'))
                            ->options(collect(GeoapifyRoutingProvider::MODES)
                                ->mapWithKeys(fn (string $mode): array => [$mode => __('logistics::routing.settings.geoapify-modes.'.$mode)])
                                ->all())
                            ->default('drive')
                            ->selectablePlaceholder(false)
                            ->native(false)
                            ->visible(fn ($get): bool => static::routingProviderIs($get, RoutingSource::GEOAPIFY)),
                    ]),

                Section::make(__(static::$lang.'.sections.accounting'))
                    ->compact()
                    ->columns(2)
                    ->schema([
                        Select::make('invoice_journal_id')
                            ->label(__(static::$lang.'.fields.invoice-journal'))
                            ->options(fn (): array => $this->journalOptions($companyId, JournalType::SALE)),
                        Select::make('bill_journal_id')
                            ->label(__(static::$lang.'.fields.bill-journal'))
                            ->options(fn (): array => $this->journalOptions($companyId, JournalType::PURCHASE)),
                        Select::make('default_expense_account_id')
                            ->label(__(static::$lang.'.fields.default-expense-account'))
                            ->options(fn (): array => Account::query()->orderBy('code')->get()
                                ->mapWithKeys(fn (Account $account): array => [$account->id => trim($account->code.' '.$account->name)])
                                ->all())
                            ->searchable(),
                        Toggle::make('expense_approval_required')
                            ->label(__(static::$lang.'.fields.expense-approval-required')),
                    ]),
                // GPS tracking moved to Fleet › Configuration › Settings (F0).
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label(__(static::$lang.'.actions.save'))
                            ->submit('save')
                            ->visible(fn (): bool => $this->company() !== null),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $company = $this->company();

        if (! $company) {
            return;
        }

        $data = $this->form->getState();

        $setting = CompanySetting::forCompany($company->id);

        $data['routing_options'] = $this->routingOptions($data, $setting);

        $setting->fill(collect($data)->only(static::editableFields())->all());
        $setting->save();

        Notification::make()
            ->success()
            ->title(__(static::$lang.'.notifications.saved'))
            ->send();
    }

    /**
     * The OSRM address is checked before it is stored (SSRF): HTTPS, a
     * public host, never the public demo server in production. Choosing OSRM
     * with no address of its own needs the platform's server.
     *
     * Switching to another provider drops the stored options, a Geoapify key
     * included: no secret is kept for a service the company no longer uses.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, ?string>
     */
    protected function routingOptions(array $data, CompanySetting $setting): array
    {
        $url = trim((string) ($data['routing_options']['base_url'] ?? ''));
        $provider = $data['routing_provider'] ?? null;
        $provider = $provider instanceof RoutingSource ? $provider : RoutingSource::tryFrom((string) $provider);

        if ($provider === RoutingSource::GEOAPIFY) {
            return $this->geoapifyOptions($data, $setting);
        }

        if ($provider !== RoutingSource::OSRM) {
            return ['base_url' => null];
        }

        if ($url === '') {
            if (blank(config('logistics.routing.osrm_url'))) {
                throw ValidationException::withMessages([
                    'data.routing_options.base_url' => __('logistics::routing.refusals.osrm-needs-url'),
                ]);
            }

            return ['base_url' => null];
        }

        try {
            RoutingSettings::assertUsableUrl($url);
        } catch (RoutingRefused $e) {
            throw ValidationException::withMessages(['data.routing_options.base_url' => $e->getMessage()]);
        }

        return ['base_url' => rtrim($url, '/')];
    }

    /**
     * A Geoapify key is saved only after one test call passes with it (the
     * GPS rule, plan 03 §5): a key that fails saves nothing. The test runs
     * when the key, the vehicle type or the provider changes. The key is
     * stored encrypted; an empty field keeps the saved one, or uses the
     * platform's key when the company has none.
     *
     * @param  array<string, mixed>  $data
     * @return array{api_key: ?string, mode: string}
     */
    protected function geoapifyOptions(array $data, CompanySetting $setting): array
    {
        $typed = trim((string) ($data['routing_options']['api_key'] ?? ''));
        $mode = (string) ($data['routing_options']['mode'] ?? 'drive');
        $mode = in_array($mode, GeoapifyRoutingProvider::MODES, true) ? $mode : 'drive';

        $stored = $setting->exists ? (array) ($setting->routing_options ?? []) : [];
        $storedKey = $setting->routing_provider === RoutingSource::GEOAPIFY
            ? RoutingSettings::decryptKey($stored['api_key'] ?? null)
            : null;

        if ($typed !== '' && ! preg_match('/^[A-Za-z0-9_-]{8,128}$/', $typed)) {
            throw ValidationException::withMessages([
                'data.routing_options.api_key' => __('logistics::routing.refusals.geoapify-key-format'),
            ]);
        }

        $ownKey = $typed !== '' ? $typed : $storedKey;
        $keyToUse = $ownKey ?? (string) config('logistics.routing.geoapify_key', '');

        if ($keyToUse === '') {
            throw ValidationException::withMessages([
                'data.routing_options.api_key' => __('logistics::routing.refusals.geoapify-needs-key'),
            ]);
        }

        $changed = $typed !== ''
            || $setting->routing_provider !== RoutingSource::GEOAPIFY
            || ($stored['mode'] ?? 'drive') !== $mode;

        if ($changed) {
            try {
                (new GeoapifyRoutingProvider($keyToUse, $mode))->testConnection();
            } catch (RoutingRefused $e) {
                throw ValidationException::withMessages([
                    'data.routing_options.api_key' => __('logistics::routing.refusals.geoapify-test-failed', ['reason' => $e->getMessage()]),
                ]);
            }
        }

        return [
            'api_key' => $ownKey === null ? null : ($typed !== '' ? Crypt::encryptString($typed) : $stored['api_key']),
            'mode'    => $mode,
        ];
    }

    protected function hasOwnGeoapifyKey(): bool
    {
        $setting = $this->setting();

        return $setting?->exists
            && $setting->routing_provider === RoutingSource::GEOAPIFY
            && RoutingSettings::decryptKey($setting->routing_options['api_key'] ?? null) !== null;
    }

    protected static function routingProviderIs($get, RoutingSource $source): bool
    {
        $value = $get('routing_provider');

        return $value === $source || $value === $source->value;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('enable')
                ->label(__(static::$lang.'.actions.enable.label'))
                ->icon('heroicon-o-power')
                ->color('success')
                ->visible(fn (): bool => $this->company() !== null && ! $this->setting()?->is_enabled)
                ->requiresConfirmation()
                ->modalHeading(__(static::$lang.'.actions.enable.heading'))
                ->modalDescription(fn (): string => $this->readinessMessages()
                    ? __(static::$lang.'.actions.enable.description-with-problems', ['problems' => implode(' ', $this->readinessMessages())])
                    : __(static::$lang.'.actions.enable.description'))
                ->action(function (): void {
                    app(CompanyProvisioner::class)->enable($this->company());

                    $this->form->fill($this->currentValues());

                    Notification::make()
                        ->success()
                        ->title(__(static::$lang.'.actions.enable.notification'))
                        ->send();
                }),

            Action::make('disable')
                ->label(__(static::$lang.'.actions.disable.label'))
                ->icon('heroicon-o-no-symbol')
                ->color('danger')
                ->visible(fn (): bool => (bool) $this->setting()?->is_enabled)
                ->requiresConfirmation()
                ->modalHeading(__(static::$lang.'.actions.disable.heading'))
                ->modalDescription(__(static::$lang.'.actions.disable.description'))
                ->action(function (): void {
                    app(CompanyProvisioner::class)->disable($this->company());

                    Notification::make()
                        ->success()
                        ->title(__(static::$lang.'.actions.disable.notification'))
                        ->send();
                }),
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function editableFields(): array
    {
        return [
            'require_pod_for_delivery',
            'require_pod_photo',
            'stop_link_ttl_hours',
            'stop_link_rate_limit',
            'capture_driver_on_pod',
            'capture_recipient_id',
            'default_service_type_id',
            'capacity_check',
            'off_road_check',
            'document_check',
            'working_days_per_week',
            'working_hours_per_day',
            'notify_customer_email',
            'notify_customer_sms',
            'routing_provider',
            'routing_options',
            'overdue_grace_minutes',
            'free_waiting_minutes',
            'invoice_journal_id',
            'bill_journal_id',
            'default_expense_account_id',
            'expense_approval_required',
        ];
    }

    protected function company(): ?Company
    {
        return app(CompanyContext::class)->currentCompany();
    }

    protected function setting(): ?CompanySetting
    {
        $company = $this->company();

        return $company ? CompanySetting::forCompany($company->id) : null;
    }

    protected function currentValues(): array
    {
        $setting = $this->setting();

        $defaults = [
            'require_pod_for_delivery'  => true,
            'require_pod_photo'         => false,
            'stop_link_ttl_hours'       => 24,
            'capacity_check'            => CapacityCheck::WARN->value,
            'off_road_check'            => OffRoadCheck::WARN->value,
            'document_check'            => DocumentCheck::WARN->value,
            'working_days_per_week'     => 6,
            'working_hours_per_day'     => 10,
            'routing_provider'          => RoutingSource::MANUAL->value,
            'routing_options'           => ['base_url' => null, 'api_key' => null, 'mode' => 'drive'],
            'overdue_grace_minutes'     => 30,
            'free_waiting_minutes'      => 60,
            'expense_approval_required' => true,
            'notify_customer_email'     => false,
            'notify_customer_sms'       => false,
        ];

        if (! $setting?->exists) {
            return $defaults;
        }

        $values = array_merge($defaults, collect($setting->only(static::editableFields()))
            ->map(fn ($value) => $value instanceof BackedEnum ? $value->value : $value)
            ->all());

        // The encrypted Geoapify key never goes to the browser, not even as
        // ciphertext.
        $values['routing_options'] = array_merge(
            $defaults['routing_options'],
            (array) ($values['routing_options'] ?? []),
            ['api_key' => null],
        );

        return $values;
    }

    /**
     * @return array<int, string>
     */
    protected function readinessMessages(): array
    {
        $company = $this->company();

        if (! $company) {
            return [];
        }

        return collect(app(CompanyProvisioner::class)->readiness($company))
            ->map(fn (string $key): string => __('logistics::services/company-provisioner.readiness.'.$key))
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected function journalOptions(?int $companyId, JournalType $type): array
    {
        if (! $companyId) {
            return [];
        }

        return Journal::query()
            ->where('company_id', $companyId)
            ->where('type', $type)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
