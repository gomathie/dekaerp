<?php

namespace Systems365\Fleet\Filament\Clusters\Configurations\Pages;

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
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Enums\TelematicsProvider;
use Systems365\Fleet\Filament\Clusters\Configurations;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Services\CompanyProvisioner;
use Systems365\Fleet\Services\PilotClient;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Throwable;

/**
 * Fleet settings of the current company: the per-company switch and the GPS
 * platform (moved from Logistics settings in F0).
 *
 * Reachable while Fleet is off (that is where it is switched on), but only
 * with the company's Fleet grant and the page permission
 * page_fleet_manage_settings. canAccess() written here replaces
 * HasPageShield's, so the permission is checked explicitly.
 */
class ManageSettings extends Page
{
    use ChecksPagePermission;
    use HasPageShield;

    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent(FleetAccess::PLUGIN) && static::hasPagePermission();
    }

    protected static ?string $cluster = Configurations::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'settings';

    protected static string $lang = 'fleet::filament/clusters/configurations/pages/manage-settings';

    public ?array $data = [];

    protected static function getPagePermission(): ?string
    {
        return 'page_fleet_manage_settings';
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
        return $schema
            ->statePath('data')
            ->disabled(! $this->company())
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
                    ]),

                // Booking rules of this company (plan 03 B2/B5: VB2, VB6, VB7).
                Section::make(__(static::$lang.'.sections.bookings'))
                    ->icon('heroicon-o-calendar-days')
                    ->compact()
                    ->columns(2)
                    ->schema([
                        TextInput::make('booking_auto_approve_hours')
                            ->label(__(static::$lang.'.fields.booking-auto-approve-hours'))
                            ->helperText(__(static::$lang.'.fields.booking-auto-approve-hours-helper'))
                            ->integer()
                            ->minValue(1)
                            ->maxValue(72),
                        TextInput::make('booking_max_hours')
                            ->label(__(static::$lang.'.fields.booking-max-hours'))
                            ->helperText(__(static::$lang.'.fields.booking-max-hours-helper'))
                            ->integer()
                            ->minValue(1)
                            ->maxValue(720),
                        TextInput::make('booking_no_show_minutes')
                            ->label(__(static::$lang.'.fields.booking-no-show-minutes'))
                            ->helperText(__(static::$lang.'.fields.booking-no-show-minutes-helper'))
                            ->integer()
                            ->required()
                            ->minValue(15)
                            ->maxValue(480)
                            ->default(60),
                        Toggle::make('booking_sms')
                            ->label(__(static::$lang.'.fields.booking-sms'))
                            ->helperText(__(static::$lang.'.fields.booking-sms-helper'))
                            ->inline(false),
                    ]),

                // Documents (Logistics plan WP-14): the expiring window of
                // DocumentChecker. Its own section, apart from GPS.
                Section::make(__('fleet::records.settings.section'))
                    ->icon('heroicon-o-document-check')
                    ->compact()
                    ->columns(2)
                    ->schema([
                        TextInput::make('document_alert_days')
                            ->label(__('fleet::records.settings.alert-days'))
                            ->helperText(__('fleet::records.settings.alert-days-helper'))
                            ->integer()
                            ->required()
                            ->minValue(1)
                            ->maxValue(365)
                            ->default(30),
                    ]),

                Section::make(__(static::$lang.'.sections.integrations'))
                    ->description(__(static::$lang.'.sections.integrations-description'))
                    ->icon('heroicon-o-signal')
                    ->compact()
                    ->columns(2)
                    ->schema([
                        Select::make('telematics_provider')
                            ->label(__(static::$lang.'.fields.telematics-provider'))
                            ->helperText(__(static::$lang.'.fields.telematics-provider-helper'))
                            ->options(TelematicsProvider::options())
                            ->native(false)
                            ->live()
                            ->columnSpanFull(),
                        TextInput::make('telematics_server')
                            ->label(__(static::$lang.'.fields.telematics-server'))
                            ->helperText(__(static::$lang.'.fields.telematics-server-helper'))
                            ->placeholder(fn ($get): ?string => $get('telematics_provider') === TelematicsProvider::PILOT->value
                                ? 'https://africa.pilot-gps.com'
                                : null)
                            ->url()
                            ->maxLength(500)
                            ->visible(fn ($get): bool => filled($get('telematics_provider'))),
                        TextInput::make('telematics_options.node')
                            ->label(__(static::$lang.'.fields.telematics-node'))
                            ->helperText(__(static::$lang.'.fields.telematics-node-helper'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->default(1)
                            ->visible(fn ($get): bool => $get('telematics_provider') === TelematicsProvider::PILOT->value),
                        TextInput::make('telematics_username')
                            ->label(__(static::$lang.'.fields.telematics-username'))
                            ->autocomplete('off')
                            ->maxLength(255)
                            ->visible(fn ($get): bool => filled($get('telematics_provider'))),
                        TextInput::make('telematics_password')
                            ->label(__(static::$lang.'.fields.telematics-password'))
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->maxLength(255)
                            ->visible(fn ($get): bool => filled($get('telematics_provider'))),
                    ]),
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
        // A Livewire call can be sent without the page; check again.
        abort_unless(static::canAccess(), 403);

        $company = $this->company();

        if (! $company) {
            return;
        }

        $data = $this->form->getState();

        $setting = CompanySetting::forCompany($company->id);

        // Credentials are never sent back to the browser; a blank field keeps
        // the stored value.
        if (blank($data['telematics_username'] ?? null) && $setting->exists) {
            unset($data['telematics_username']);
        }

        if (blank($data['telematics_password'] ?? null) && $setting->exists) {
            unset($data['telematics_password']);
        }

        $setting->fill(collect($data)->only(static::editableFields())->all());
        $setting->save();

        Notification::make()
            ->success()
            ->title(__(static::$lang.'.notifications.saved'))
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('telematics_sync')
                ->label(__(static::$lang.'.actions.telematics-sync.label'))
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                // Only PILOT has a driver today (T1 adds the contract).
                ->visible(fn (): bool => $this->setting()?->hasTelematics()
                    && $this->setting()?->telematics_provider === TelematicsProvider::PILOT)
                ->requiresConfirmation()
                ->modalHeading(__(static::$lang.'.actions.telematics-sync.heading'))
                ->modalDescription(__(static::$lang.'.actions.telematics-sync.description'))
                ->action(function (): void {
                    abort_unless(static::canAccess(), 403);

                    $company = $this->company();

                    if (! $company) {
                        return;
                    }

                    try {
                        $result = app(PilotClient::class)->syncFleet($company, CompanySetting::forCompany($company->id));

                        Notification::make()
                            ->success()
                            ->title(__(static::$lang.'.actions.telematics-sync.notification', $result))
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()
                            ->danger()
                            ->title(__(static::$lang.'.actions.telematics-sync.error'))
                            ->body($e->getMessage())
                            ->send();
                    }
                }),

            Action::make('enable')
                ->label(__(static::$lang.'.actions.enable.label'))
                ->icon('heroicon-o-power')
                ->color('success')
                ->visible(fn (): bool => $this->company() !== null && ! $this->setting()?->is_enabled)
                ->requiresConfirmation()
                ->modalHeading(__(static::$lang.'.actions.enable.heading'))
                ->modalDescription(__(static::$lang.'.actions.enable.description'))
                ->action(function (): void {
                    abort_unless(static::canAccess(), 403);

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
                    abort_unless(static::canAccess(), 403);

                    try {
                        app(CompanyProvisioner::class)->disable($this->company());
                    } catch (ValidationException $exception) {
                        Notification::make()
                            ->danger()
                            ->title(collect($exception->errors())->flatten()->first())
                            ->send();

                        return;
                    }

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
            'telematics_provider',
            'telematics_server',
            'telematics_username',
            'telematics_password',
            'telematics_options',
            'booking_auto_approve_hours',
            'booking_max_hours',
            'booking_no_show_minutes',
            'booking_sms',
            'document_alert_days',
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

    /**
     * Credentials are left out: they are never sent to the browser.
     */
    protected function currentValues(): array
    {
        $setting = $this->setting();

        if (! $setting?->exists) {
            return ['booking_no_show_minutes' => 60, 'booking_sms' => false, 'document_alert_days' => 30];
        }

        return collect($setting->only(['telematics_provider', 'telematics_server', 'telematics_options', 'booking_auto_approve_hours', 'booking_max_hours', 'booking_no_show_minutes', 'booking_sms', 'document_alert_days']))
            ->map(fn ($value) => $value instanceof BackedEnum ? $value->value : $value)
            ->all();
    }
}
