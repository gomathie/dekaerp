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
use Systems365\Support\Enums\NavigationGroup;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Services\CompanySms;
use UnitEnum;

/**
 * Message settings for the current company: its SMS account's state and the
 * line added to every SMS.
 *
 * Superseded 2026-12-07 (user: merged into Contacts, every company): this
 * page also held an on/off switch per company (user, 2026-12-05: "an option
 * to turn on for company"). Every company has messages now, so the switch
 * and its buttons are gone.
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
                    ->schema([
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
