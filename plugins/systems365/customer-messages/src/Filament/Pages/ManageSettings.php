<?php

namespace Systems365\CustomerMessage\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Systems365\CustomerMessage\Models\CompanySetting;
use Systems365\CustomerMessage\Services\CompanyProvisioner;
use Systems365\CustomerMessage\Support\CustomerMessageAccess;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Enums\NavigationGroup;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Services\CompanySms;
use UnitEnum;

/**
 * Customer messages for the current company: the on/off switch and the SMS
 * footer. Reachable while messaging is off - that is where it is switched
 * on (user, 2026-12-05: "an option to turn on for company").
 *
 * No HasPageShield: a canAccess() here would replace its check anyway (see
 * AGENTS.md), so the permission is checked explicitly, through the one rule.
 */
class ManageSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 21;

    protected static ?string $slug = 'customer-messages/settings';

    protected static string $lang = 'customer-messages::messages.settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $companyId = CustomerMessageAccess::currentCompanyId();

        return $companyId !== null
            && PluginEntitlement::enabledForCompany('customer-messages', $companyId)
            && CustomerMessageAccess::mayManageSettings(auth()->user(), $companyId);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return NavigationGroup::Contact;
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation');
    }

    public function getTitle(): string
    {
        return __(static::$lang.'.title');
    }

    public function getSubheading(): ?string
    {
        return $this->company()
            ? __(static::$lang.'.subheading', ['company' => $this->company()->name])
            : null;
    }

    public function mount(): void
    {
        $this->form->fill([
            'sms_footer' => $this->setting()?->sms_footer,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__(static::$lang.'.status'))
                    ->compact()
                    ->description(fn (): ?string => $this->setting()?->is_enabled ? null : __(static::$lang.'.off-explanation'))
                    ->schema([
                        TextEntry::make('state')
                            ->hiddenLabel()
                            ->badge()
                            ->state(fn (): string => $this->setting()?->is_enabled
                                ? __(static::$lang.'.on')
                                : __(static::$lang.'.off'))
                            ->color(fn (): string => $this->setting()?->is_enabled ? 'success' : 'gray'),
                        TextEntry::make('sms_provider')
                            ->label(__(static::$lang.'.sms-provider'))
                            ->state(fn (): string => ($provider = CompanySms::provider($this->company()?->getKey()))
                                ? __(static::$lang.'.sms-provider-ready', ['provider' => $provider->provider])
                                : __(static::$lang.'.sms-provider-missing'))
                            ->color(fn (): string => CompanySms::provider($this->company()?->getKey()) ? 'success' : 'warning'),
                    ]),

                Section::make(__(static::$lang.'.sms'))
                    ->schema([
                        TextInput::make('sms_footer')
                            ->label(__(static::$lang.'.sms-footer'))
                            ->helperText(__(static::$lang.'.sms-footer-help'))
                            ->maxLength(120),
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
                            ->label(__(static::$lang.'.save'))
                            ->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $values = $this->form->getState();

        $setting = app(CompanyProvisioner::class)->provision($this->company());
        $setting->forceFill(['sms_footer' => filled($values['sms_footer'] ?? null) ? trim($values['sms_footer']) : null])->save();

        Notification::make()->success()->title(__(static::$lang.'.saved'))->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('enable')
                ->label(__(static::$lang.'.enable'))
                ->icon('heroicon-o-power')
                ->color('success')
                ->visible(fn (): bool => ! $this->setting()?->is_enabled)
                ->requiresConfirmation()
                ->modalDescription(__(static::$lang.'.enable-description'))
                ->action(function (): void {
                    abort_unless(static::canAccess(), 403);

                    app(CompanyProvisioner::class)->enable($this->company());

                    Notification::make()->success()->title(__(static::$lang.'.enabled'))->send();

                    // Reload so the menu shows Messages at once.
                    $this->redirect(static::getUrl());
                }),

            Action::make('disable')
                ->label(__(static::$lang.'.disable'))
                ->icon('heroicon-o-no-symbol')
                ->color('danger')
                ->visible(fn (): bool => (bool) $this->setting()?->is_enabled)
                ->requiresConfirmation()
                ->modalDescription(__(static::$lang.'.disable-description'))
                ->action(function (): void {
                    abort_unless(static::canAccess(), 403);

                    app(CompanyProvisioner::class)->disable($this->company());

                    Notification::make()->success()->title(__(static::$lang.'.disabled'))->send();

                    $this->redirect(static::getUrl());
                }),
        ];
    }

    protected function company(): ?Company
    {
        return app(CompanyContext::class)->currentCompany();
    }

    protected function setting(): ?CompanySetting
    {
        $company = $this->company();

        return $company ? CompanySetting::forCompany((int) $company->getKey()) : null;
    }
}
